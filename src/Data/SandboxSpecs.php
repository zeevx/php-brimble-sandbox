<?php

declare(strict_types=1);

namespace Zeevx\BrimbleSandbox\Data;

final readonly class SandboxSpecs
{
    public function __construct(
        public ?int $cpu = null,
        public ?int $memory = null,
        public ?int $disk = null,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            cpu: isset($data['cpu']) ? (int) $data['cpu'] : null,
            memory: isset($data['memory']) ? (int) $data['memory'] : null,
            disk: isset($data['disk']) ? (int) $data['disk'] : null,
        );
    }

    /**
     * @return array<string, int>
     */
    public function toArray(): array
    {
        return array_filter(
            [
                'cpu' => $this->cpu,
                'memory' => $this->memory,
                'disk' => $this->disk,
            ],
            static fn (?int $value): bool => $value !== null,
        );
    }
}
