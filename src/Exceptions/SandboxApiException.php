<?php

declare(strict_types=1);

namespace Zeevx\BrimbleSandbox\Exceptions;

use Throwable;

class SandboxApiException extends BrimbleException
{
    public function __construct(
        string $message,
        public readonly int $status,
        public readonly string $method,
        public readonly string $endpoint,
        public readonly ?string $responseBody = null,
        public readonly ?string $requestId = null,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, $status, $previous);
    }

    public static function fromStatus(
        int $status,
        string $message,
        string $method,
        string $endpoint,
        ?string $responseBody = null,
        ?string $requestId = null,
        ?int $retryAfter = null,
    ): self {
        return match (true) {
            $status === 401, $status === 403 => new AuthException($message, $status, $method, $endpoint, $responseBody, $requestId),
            $status === 400, $status === 422 => new ValidationException($message, $status, $method, $endpoint, $responseBody, $requestId),
            $status === 404 => new NotFoundException($message, $status, $method, $endpoint, $responseBody, $requestId),
            $status === 429 => new RateLimitException($message, $status, $method, $endpoint, $responseBody, $requestId, $retryAfter),
            default => new self($message, $status, $method, $endpoint, $responseBody, $requestId),
        };
    }
}
