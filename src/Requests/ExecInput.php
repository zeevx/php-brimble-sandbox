<?php

declare(strict_types=1);

namespace Zeevx\BrimbleSandbox\Requests;

final readonly class ExecInput
{
    /**
     * @param  array<string, string>  $env
     */
    public function __construct(
        public string $cmd,
        public ?int $timeoutSeconds = null,
        public ?string $cwd = null,
        public array $env = [],
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(bool $stream = false): array
    {
        $payload = ['cmd' => $this->cmd];

        if ($this->timeoutSeconds !== null) {
            $payload['timeout_seconds'] = $this->timeoutSeconds;
        }

        if ($this->cwd !== null) {
            $payload['cwd'] = $this->cwd;
        }

        if ($this->env !== []) {
            $payload['env'] = $this->env;
        }

        if ($stream) {
            $payload['stream'] = true;
        }

        return $payload;
    }
}
