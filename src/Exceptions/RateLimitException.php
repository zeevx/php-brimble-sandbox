<?php

declare(strict_types=1);

namespace Zeevx\BrimbleSandbox\Exceptions;

class RateLimitException extends SandboxApiException
{
    public function __construct(
        string $message,
        int $status,
        string $method,
        string $endpoint,
        ?string $responseBody = null,
        ?string $requestId = null,
        public readonly ?int $retryAfter = null,
    ) {
        parent::__construct($message, $status, $method, $endpoint, $responseBody, $requestId);
    }
}
