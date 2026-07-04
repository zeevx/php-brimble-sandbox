<?php

declare(strict_types=1);

namespace Zeevx\BrimbleSandbox\Data;

final readonly class ExecResult
{
    public function __construct(
        public string $stdout,
        public string $stderr,
        public int $exitCode,
        public int $durationMs,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            stdout: (string) ($data['stdout'] ?? ''),
            stderr: (string) ($data['stderr'] ?? ''),
            exitCode: (int) ($data['exit_code'] ?? 0),
            durationMs: (int) ($data['duration_ms'] ?? 0),
        );
    }

    public function succeeded(): bool
    {
        return $this->exitCode === 0;
    }
}
