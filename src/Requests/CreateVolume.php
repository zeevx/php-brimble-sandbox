<?php

declare(strict_types=1);

namespace Zeevx\BrimbleSandbox\Requests;

use Zeevx\BrimbleSandbox\Enums\VolumeType;

final readonly class CreateVolume
{
    public function __construct(
        public string $name,
        public int $sizeGB,
        public string $region,
        public ?VolumeType $type = null,
        public ?string $teamId = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $payload = [
            'name' => $this->name,
            'sizeGB' => $this->sizeGB,
            'region' => $this->region,
            'type' => $this->type?->value,
            'teamId' => $this->teamId,
        ];

        return array_filter($payload, static fn (mixed $value): bool => $value !== null);
    }
}
