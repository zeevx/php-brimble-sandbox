<?php

declare(strict_types=1);

use GuzzleHttp\Client;
use GuzzleHttp\Middleware;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use Zeevx\BrimbleSandbox\Config;
use Zeevx\BrimbleSandbox\Sandbox;
use GuzzleHttp\Handler\MockHandler;
use Zeevx\BrimbleSandbox\Http\Transport;

/**
 * @param  list<Response|Throwable>  $responses
 */
function fakeClient(array $responses, array &$history = []): Sandbox
{
    $stack = HandlerStack::create(new MockHandler($responses));
    $stack->push(Middleware::history($history));

    $config = new Config(apiKey: 'test-key', maxRetries: 2, retryBaseDelay: 0.0);

    return Sandbox::fromConfig($config, new Client(['handler' => $stack, 'http_errors' => false]));
}

/**
 * @param  list<Response|Throwable>  $responses
 */
function fakeTransport(array $responses, array &$history = []): Transport
{
    $mock = new MockHandler($responses);
    $stack = HandlerStack::create($mock);
    $stack->push(Middleware::history($history));

    return new Transport(
        new Config(apiKey: 'test-key', maxRetries: 2, retryBaseDelay: 0.0),
        new Client(['handler' => $stack, 'http_errors' => false]),
        sleeper: static fn (float $seconds) => null,
    );
}

/**
 * @param  array<string, mixed>  $data
 */
function envelope(array $data, string $message = 'ok', int $status = 200): Response
{
    return new Response($status, ['Content-Type' => 'application/json'], json_encode([
        'message' => $message,
        'data' => $data,
    ], JSON_THROW_ON_ERROR));
}
