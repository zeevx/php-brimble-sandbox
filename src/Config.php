<?php

declare(strict_types=1);

namespace Zeevx\BrimbleSandbox;

use Zeevx\BrimbleSandbox\Exceptions\ConfigurationException;

final readonly class Config
{
    public const string DEFAULT_BASE_URL = 'https://sandbox.brimble.io';

    public const string ENV_KEY = 'BRIMBLE_SANDBOX_KEY';

    public string $apiKey;

    public string $baseUrl;

    public function __construct(
        ?string $apiKey = null,
        ?string $baseUrl = null,
        public float $timeout = 90.0,
        public float $connectTimeout = 10.0,
        public int $maxRetries = 2,
        public float $retryBaseDelay = 0.5,
        public string $source = 'sdk-php',
    ) {
        $resolvedKey = $apiKey ?? self::keyFromEnv();

        if ($resolvedKey === null || $resolvedKey === '') {
            throw new ConfigurationException(
                sprintf(
                    'No Brimble API key provided. Pass one to the client or set the %s environment variable.',
                    self::ENV_KEY,
                ),
            );
        }

        $this->apiKey = $resolvedKey;
        $this->baseUrl = rtrim($baseUrl ?? self::DEFAULT_BASE_URL, '/');
    }

    private static function keyFromEnv(): ?string
    {
        $value = getenv(self::ENV_KEY);

        if ($value === false) {
            $value = $_SERVER[self::ENV_KEY] ?? $_ENV[self::ENV_KEY] ?? null;
        }

        return is_string($value) && $value !== '' ? $value : null;
    }
}
