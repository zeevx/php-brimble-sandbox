<?php

declare(strict_types=1);

use GuzzleHttp\Psr7\Response;

it('uploads a file with a raw octet-stream body', function () {
    $history = [];
    $client = fakeClient([new Response(204)], $history);

    $client->sandbox('aaaaaaaaaaaaaaaaaaaaaaaa')->putFile('tmp/notes.txt', 'hello world');

    $request = $history[0]['request'];
    expect($request->getMethod())->toBe('PUT')
        ->and((string) $request->getUri())->toContain('/sandboxes/aaaaaaaaaaaaaaaaaaaaaaaa/files/tmp/notes.txt')
        ->and($request->getHeaderLine('Content-Type'))->toBe('application/octet-stream')
        ->and((string) $request->getBody())->toBe('hello world');
});

it('preserves literal forward slashes but encodes other special characters', function () {
    $history = [];
    $client = fakeClient([new Response(204)], $history);

    $client->sandbox('aaaaaaaaaaaaaaaaaaaaaaaa')->putFile('/tmp/my notes/file.txt', 'x');

    $path = $history[0]['request']->getUri()->getPath();
    expect($path)->toBe('/sandboxes/aaaaaaaaaaaaaaaaaaaaaaaa/files/tmp/my%20notes/file.txt')
        ->and($path)->not->toContain('%2F');
});

it('downloads a file as a string', function () {
    $client = fakeClient([new Response(200, ['Content-Type' => 'application/octet-stream'], 'file bytes')]);

    $contents = $client->sandbox('aaaaaaaaaaaaaaaaaaaaaaaa')->getFile('tmp/notes.txt');

    expect($contents)->toBe('file bytes');
});
