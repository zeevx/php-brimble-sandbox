<?php

declare(strict_types=1);

namespace Zeevx\BrimbleSandbox\Data;

use Zeevx\BrimbleSandbox\Enums\VolumeType;

final readonly class Volume
{
    public function __construct(
        public string $id,
        public string $name,
        public VolumeType $type,
        public int $size,
        public ?string $team = null,
        public ?string $volumeHandle = null,
        public ?Region $region = null,
        public ?string $mountPath = null,
        public ?string $attachedSandboxId = null,
        public ?string $attachedProjectId = null,
        public ?string $lastAttachedAt = null,
        public ?string $createdAt = null,
        public ?string $updatedAt = null,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        /** @var array<string, mixed>|null $region */
        $region = $data['region'] ?? null;

        return new self(
            id: (string) $data['id'],
            name: (string) $data['name'],
            type: VolumeType::from((string) $data['type']),
            size: (int) ($data['size'] ?? 0),
            team: isset($data['team']) ? (string) $data['team'] : null,
            volumeHandle: isset($data['volume_handle']) ? (string) $data['volume_handle'] : null,
            region: is_array($region) ? Region::fromArray($region) : null,
            mountPath: isset($data['mount_path']) ? (string) $data['mount_path'] : null,
            attachedSandboxId: isset($data['attached_sandbox_id']) ? (string) $data['attached_sandbox_id'] : null,
            attachedProjectId: isset($data['attached_project_id']) ? (string) $data['attached_project_id'] : null,
            lastAttachedAt: isset($data['last_attached_at']) ? (string) $data['last_attached_at'] : null,
            createdAt: isset($data['created_at']) ? (string) $data['created_at'] : null,
            updatedAt: isset($data['updated_at']) ? (string) $data['updated_at'] : null,
        );
    }

    public function isAttached(): bool
    {
        return $this->attachedSandboxId !== null || $this->attachedProjectId !== null;
    }
}
