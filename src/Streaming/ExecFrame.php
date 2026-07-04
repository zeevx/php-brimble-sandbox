<?php

declare(strict_types=1);

namespace Zeevx\BrimbleSandbox\Streaming;

final readonly class ExecFrame
{
    public function __construct(
        public string $type,
        public ?string $data = null,
        public ?int $exitCode = null,
        public ?int $durationMs = null,
        public ?string $message = null,
    ) {}

    /**
     * @param  array<string, mixed>  $frame
     */
    public static function fromArray(array $frame): self
    {
        return new self(
            type: (string) ($frame['type'] ?? ''),
            data: isset($frame['data']) ? (string) $frame['data'] : null,
            exitCode: isset($frame['exit_code']) ? (int) $frame['exit_code'] : null,
            durationMs: isset($frame['duration_ms']) ? (int) $frame['duration_ms'] : null,
            message: isset($frame['message']) ? (string) $frame['message'] : null,
        );
    }

    public function isStdout(): bool
    {
        return $this->type === 'stdout';
    }

    public function isStderr(): bool
    {
        return $this->type === 'stderr';
    }

    public function isDone(): bool
    {
        return $this->type === 'done';
    }

    public function isError(): bool
    {
        return $this->type === 'error';
    }
}
