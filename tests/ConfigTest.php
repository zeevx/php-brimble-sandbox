<?php

declare(strict_types=1);

use Zeevx\BrimbleSandbox\Config;
use Zeevx\BrimbleSandbox\Exceptions\ConfigurationException;

it('resolves the api key from the constructor argument', function () {
    $config = new Config(apiKey: 'abc');

    expect($config->apiKey)->toBe('abc')
        ->and($config->baseUrl)->toBe('https://sandbox.brimble.io');
});

it('falls back to the BRIMBLE_SANDBOX_KEY environment variable', function () {
    putenv('BRIMBLE_SANDBOX_KEY=from-env');

    $config = new Config;

    expect($config->apiKey)->toBe('from-env');

    putenv('BRIMBLE_SANDBOX_KEY');
});

it('throws when no api key can be resolved', function () {
    putenv('BRIMBLE_SANDBOX_KEY');
    unset($_SERVER['BRIMBLE_SANDBOX_KEY'], $_ENV['BRIMBLE_SANDBOX_KEY']);

    expect(fn () => new Config)->toThrow(ConfigurationException::class);
});

it('trims a trailing slash from the base url', function () {
    $config = new Config(apiKey: 'abc', baseUrl: 'https://example.test/');

    expect($config->baseUrl)->toBe('https://example.test');
});
