<?php

declare(strict_types=1);

use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use GuzzleHttp\Exception\ConnectException;
use Zeevx\BrimbleSandbox\Exceptions\AuthException;
use Zeevx\BrimbleSandbox\Exceptions\NotFoundException;
use Zeevx\BrimbleSandbox\Exceptions\RateLimitException;
use Zeevx\BrimbleSandbox\Exceptions\TransportException;
use Zeevx\BrimbleSandbox\Exceptions\SandboxApiException;
use Zeevx\BrimbleSandbox\Exceptions\ValidationException;

it('sends the auth and source headers', function () {
    $history = [];
    $transport = fakeTransport([envelope(['id' => 'x'])], $history);

    $transport->data('GET', 'sandboxes/x');

    $request = $history[0]['request'];
    expect($request->getHeaderLine('x-brimble-key'))->toBe('test-key')
        ->and($request->getHeaderLine('source'))->toBe('sdk-php')
        ->and($request->getHeaderLine('source-version'))->not->toBe('');
});

it('unwraps the data envelope', function () {
    $transport = fakeTransport([envelope(['id' => 'abc', 'name' => 'test'])]);

    $data = $transport->data('GET', 'sandboxes/abc');

    expect($data)->toBe(['id' => 'abc', 'name' => 'test']);
});

it('returns null for a 204 response', function () {
    $transport = fakeTransport([new Response(204)]);

    expect($transport->data('DELETE', 'sandboxes/abc'))->toBeNull();
});

it('returns the envelope message for ack responses', function () {
    $transport = fakeTransport([envelope([], 'Sandbox pause requested')]);

    expect($transport->message('POST', 'sandboxes/x/pause'))->toBe('Sandbox pause requested');
});

it('maps status codes to typed exceptions', function (int $status, string $expected) {
    $transport = fakeTransport(array_fill(
        0,
        3,
        new Response($status, ['Content-Type' => 'application/json'], json_encode(['message' => 'nope'])),
    ));

    expect(fn () => $transport->data('GET', 'sandboxes/x'))->toThrow($expected);
})->with([
    'auth 401' => [401, AuthException::class],
    'auth 403' => [403, AuthException::class],
    'validation 400' => [400, ValidationException::class],
    'validation 422' => [422, ValidationException::class],
    'not found 404' => [404, NotFoundException::class],
    'rate limit 429' => [429, RateLimitException::class],
    'server 500' => [500, SandboxApiException::class],
]);

it('carries context on the exception', function () {
    $transport = fakeTransport([
        new Response(404, ['x-request-id' => 'req-123'], json_encode(['message' => 'Sandbox not found'])),
    ]);

    try {
        $transport->data('GET', 'sandboxes/missing');
        expect()->fail('expected exception');
    } catch (NotFoundException $e) {
        expect($e->getMessage())->toBe('Sandbox not found')
            ->and($e->status)->toBe(404)
            ->and($e->method)->toBe('GET')
            ->and($e->endpoint)->toBe('/sandboxes/missing')
            ->and($e->requestId)->toBe('req-123');
    }
});

it('reads retry-after on rate limit errors when retries are exhausted', function () {
    $transport = fakeTransport(array_fill(0, 3, new Response(429, ['retry-after' => '7'], json_encode(['message' => 'slow down']))));

    try {
        $transport->data('GET', 'sandboxes/x');
        expect()->fail('expected exception');
    } catch (RateLimitException $e) {
        expect($e->retryAfter)->toBe(7);
    }
});

it('retries retryable statuses on idempotent methods', function () {
    $history = [];
    $transport = fakeTransport([
        new Response(503, [], json_encode(['message' => 'unavailable'])),
        envelope(['id' => 'ok']),
    ], $history);

    $data = $transport->data('GET', 'sandboxes/x');

    expect($data)->toBe(['id' => 'ok'])
        ->and($history)->toHaveCount(2);
});

it('does not retry a POST without an idempotency key', function () {
    $history = [];
    $transport = fakeTransport([
        new Response(503, [], json_encode(['message' => 'unavailable'])),
        envelope(['id' => 'ok']),
    ], $history);

    expect(fn () => $transport->data('POST', 'sandboxes', ['json' => []]))
        ->toThrow(SandboxApiException::class);

    expect($history)->toHaveCount(1);
});

it('retries a POST when an idempotency key is supplied', function () {
    $history = [];
    $transport = fakeTransport([
        new Response(503, [], json_encode(['message' => 'unavailable'])),
        envelope(['id' => 'ok'], 'created', 201),
    ], $history);

    $data = $transport->data('POST', 'sandboxes', ['json' => [], 'idempotencyKey' => 'key-1']);

    expect($data)->toBe(['id' => 'ok'])
        ->and($history)->toHaveCount(2);
});

it('wraps connection failures in a TransportException', function () {
    $transport = fakeTransport(array_fill(0, 3, new ConnectException('boom', new Request('GET', 'sandboxes/x'))));

    expect(fn () => $transport->data('GET', 'sandboxes/x'))->toThrow(TransportException::class);
});
