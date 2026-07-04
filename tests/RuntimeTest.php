<?php

declare(strict_types=1);

use GuzzleHttp\Psr7\Response;
use Zeevx\BrimbleSandbox\Data\ExecResult;
use Zeevx\BrimbleSandbox\Enums\CodeLanguage;
use Zeevx\BrimbleSandbox\Requests\CodeInput;
use Zeevx\BrimbleSandbox\Requests\ExecInput;
use Zeevx\BrimbleSandbox\Exceptions\SandboxApiException;

it('runs a command and returns a typed result', function () {
    $history = [];
    $client = fakeClient([
        envelope([
            'stdout' => "v22.0.0\n",
            'stderr' => '',
            'exit_code' => 0,
            'duration_ms' => 142,
        ], 'Exec completed'),
    ], $history);

    $result = $client->sandbox('aaaaaaaaaaaaaaaaaaaaaaaa')
        ->exec(new ExecInput('node -v', env: ['NODE_ENV' => 'production']));

    expect($result)->toBeInstanceOf(ExecResult::class)
        ->and($result->stdout)->toBe("v22.0.0\n")
        ->and($result->exitCode)->toBe(0)
        ->and($result->succeeded())->toBeTrue();

    $body = json_decode((string) $history[0]['request']->getBody(), true);
    expect($body)->toBe(['cmd' => 'node -v', 'env' => ['NODE_ENV' => 'production']]);
});

it('runs a code snippet', function () {
    $history = [];
    $client = fakeClient([
        envelope(['stdout' => "hi\n", 'stderr' => '', 'exit_code' => 0, 'duration_ms' => 5], 'ok'),
    ], $history);

    $client->sandbox('aaaaaaaaaaaaaaaaaaaaaaaa')
        ->code(new CodeInput(CodeLanguage::Python, "print('hi')"));

    $body = json_decode((string) $history[0]['request']->getBody(), true);
    expect($body)->toBe(['language' => 'python', 'code' => "print('hi')"]);
});

it('parses an SSE exec stream into frames and a final result', function () {
    $sse = ": open\n\n"
        ."data: {\"type\":\"stdout\",\"data\":\"hello\\n\"}\n\n"
        ."data: {\"type\":\"stderr\",\"data\":\"warn\\n\"}\n\n"
        ."data: {\"type\":\"done\",\"exit_code\":0,\"duration_ms\":142}\n\n";

    $client = fakeClient([
        new Response(200, ['Content-Type' => 'text/event-stream'], $sse),
    ]);

    $stream = $client->sandbox('aaaaaaaaaaaaaaaaaaaaaaaa')
        ->execStream(new ExecInput('echo hello'));

    $types = [];
    foreach ($stream as $frame) {
        $types[] = $frame->type;
    }

    expect($types)->toBe(['stdout', 'stderr', 'done']);

    $result = $stream->result();
    expect($result->stdout)->toBe("hello\n")
        ->and($result->stderr)->toBe("warn\n")
        ->and($result->exitCode)->toBe(0)
        ->and($result->durationMs)->toBe(142);
});

it('parses CRLF-delimited SSE exec streams', function () {
    $sse = ": open\r\n\r\n"
        ."data: {\"type\":\"stdout\",\"data\":\"hello\\n\"}\r\n\r\n"
        ."data: {\"type\":\"done\",\"exit_code\":0,\"duration_ms\":142}\r\n\r\n";

    $client = fakeClient([
        new Response(200, ['Content-Type' => 'text/event-stream'], $sse),
    ]);

    $stream = $client->sandbox('aaaaaaaaaaaaaaaaaaaaaaaa')
        ->execStream(new ExecInput('echo hello'));

    $types = [];
    foreach ($stream as $frame) {
        $types[] = $frame->type;
    }

    expect($types)->toBe(['stdout', 'done'])
        ->and($stream->result()->stdout)->toBe("hello\n");
});

it('can finish the stream from result after partial iteration', function () {
    $sse = "data: {\"type\":\"stdout\",\"data\":\"hello\\n\"}\n\n"
        ."data: {\"type\":\"stderr\",\"data\":\"warn\\n\"}\n\n"
        ."data: {\"type\":\"done\",\"exit_code\":0,\"duration_ms\":142}\n\n";

    $client = fakeClient([
        new Response(200, ['Content-Type' => 'text/event-stream'], $sse),
    ]);

    $stream = $client->sandbox('aaaaaaaaaaaaaaaaaaaaaaaa')
        ->execStream(new ExecInput('echo hello'));

    foreach ($stream as $frame) {
        expect($frame->type)->toBe('stdout');

        break;
    }

    $result = $stream->result();

    expect($result->stdout)->toBe("hello\n")
        ->and($result->stderr)->toBe("warn\n")
        ->and($result->exitCode)->toBe(0)
        ->and($result->durationMs)->toBe(142);
});

it('requests the stream opt-in and event-stream accept header', function () {
    $history = [];
    $client = fakeClient([
        new Response(200, ['Content-Type' => 'text/event-stream'], "data: {\"type\":\"done\",\"exit_code\":0,\"duration_ms\":1}\n\n"),
    ], $history);

    $stream = $client->sandbox('aaaaaaaaaaaaaaaaaaaaaaaa')->execStream(new ExecInput('true'));
    $stream->result();

    $request = $history[0]['request'];
    $body = json_decode((string) $request->getBody(), true);
    expect($body['stream'])->toBeTrue()
        ->and($request->getHeaderLine('Accept'))->toBe('text/event-stream');
});

it('raises when the stream reports an error frame', function () {
    $client = fakeClient([
        new Response(200, ['Content-Type' => 'text/event-stream'], "data: {\"type\":\"error\",\"message\":\"boom\"}\n\n"),
    ]);

    $stream = $client->sandbox('aaaaaaaaaaaaaaaaaaaaaaaa')->execStream(new ExecInput('bad'));

    expect(function () use ($stream) {
        foreach ($stream as $frame) {
        }
    })->toThrow(SandboxApiException::class, 'boom');
});

it('raises when the stream contains malformed JSON', function () {
    $client = fakeClient([
        new Response(200, ['Content-Type' => 'text/event-stream'], "data: {bad json}\n\n"),
    ]);

    $stream = $client->sandbox('aaaaaaaaaaaaaaaaaaaaaaaa')->execStream(new ExecInput('bad'));

    expect(fn () => $stream->result())
        ->toThrow(SandboxApiException::class, 'malformed JSON frame');
});

it('raises when the stream ends without a done frame', function () {
    $client = fakeClient([
        new Response(200, ['Content-Type' => 'text/event-stream'], "data: {\"type\":\"stdout\",\"data\":\"hello\\n\"}\n\n"),
    ]);

    $stream = $client->sandbox('aaaaaaaaaaaaaaaaaaaaaaaa')->execStream(new ExecInput('echo hello'));

    expect(fn () => $stream->result())
        ->toThrow(SandboxApiException::class, 'done frame');
});
