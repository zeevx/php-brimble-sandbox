<?php

declare(strict_types=1);

namespace Zeevx\BrimbleSandbox\Http;

final readonly class Retry
{
    /** @var list<int> */
    public const RETRYABLE_STATUSES = [408, 429, 500, 502, 503, 504];

    /**
     * @var list<string>
     */
    public const IDEMPOTENT_METHODS = ['GET', 'HEAD', 'PUT', 'DELETE', 'OPTIONS'];

    public function __construct(
        private int $maxRetries,
        private float $baseDelay,
    ) {}

    public function isRetryableStatus(int $status): bool
    {
        return in_array($status, self::RETRYABLE_STATUSES, true);
    }

    public function isRetryableMethod(string $method, bool $hasIdempotencyKey): bool
    {
        if (in_array(strtoupper($method), self::IDEMPOTENT_METHODS, true)) {
            return true;
        }

        return $hasIdempotencyKey;
    }

    public function shouldRetry(int $attempt): bool
    {
        return $attempt < $this->maxRetries;
    }

    public function delaySeconds(int $attempt, ?int $retryAfter = null): float
    {
        if ($retryAfter !== null && $retryAfter >= 0) {
            return (float) $retryAfter;
        }

        return $this->baseDelay * (2 ** $attempt);
    }
}
