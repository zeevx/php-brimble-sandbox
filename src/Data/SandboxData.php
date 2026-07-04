<?php

declare(strict_types=1);

namespace Zeevx\BrimbleSandbox\Data;

use Zeevx\BrimbleSandbox\Enums\DestroyReason;
use Zeevx\BrimbleSandbox\Enums\SandboxStatus;

final readonly class SandboxData
{
    public function __construct(
        public string $id,
        public string $name,
        public string $template,
        public SandboxStatus $status,
        public Region $region,
        public SandboxSpecs $specs,
        public bool $autoDestroy,
        public bool $oneShot,
        public bool $blockOutbound,
        public EgressConfig $egress,
        public bool $persistent,
        public string $createdAt,
        public string $lastActivityAt,
        public string $expiresAt,
        public ?string $team = null,
        public ?string $projectEnvironment = null,
        public ?string $destroyTimeout = null,
        public ?int $persistentDiskGb = null,
        public ?string $pausedAt = null,
        public ?string $fromSnapshot = null,
        public ?string $snapshotMode = null,
        public ?string $snapshotFrequency = null,
        public ?string $destroyedAt = null,
        public ?DestroyReason $destroyReason = null,
        public ?bool $networkUpdated = null,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        /** @var array<string, mixed> $region */
        $region = $data['region'];
        /** @var array<string, mixed> $specs */
        $specs = $data['specs'] ?? [];
        /** @var array<string, mixed> $egress */
        $egress = $data['egress'];

        return new self(
            id: (string) $data['id'],
            name: (string) $data['name'],
            template: (string) $data['template'],
            status: SandboxStatus::from((string) $data['status']),
            region: Region::fromArray($region),
            specs: SandboxSpecs::fromArray($specs),
            autoDestroy: (bool) ($data['auto_destroy'] ?? false),
            oneShot: (bool) ($data['one_shot'] ?? false),
            blockOutbound: (bool) ($data['block_outbound'] ?? false),
            egress: EgressConfig::fromArray($egress),
            persistent: (bool) ($data['persistent'] ?? false),
            createdAt: (string) $data['created_at'],
            lastActivityAt: (string) $data['last_activity_at'],
            expiresAt: (string) $data['expires_at'],
            team: isset($data['team']) ? (string) $data['team'] : null,
            projectEnvironment: isset($data['project_environment']) ? (string) $data['project_environment'] : null,
            destroyTimeout: isset($data['destroy_timeout']) ? (string) $data['destroy_timeout'] : null,
            persistentDiskGb: isset($data['persistent_disk_gb']) ? (int) $data['persistent_disk_gb'] : null,
            pausedAt: isset($data['paused_at']) ? (string) $data['paused_at'] : null,
            fromSnapshot: isset($data['from_snapshot']) ? (string) $data['from_snapshot'] : null,
            snapshotMode: isset($data['snapshot_mode']) ? (string) $data['snapshot_mode'] : null,
            snapshotFrequency: isset($data['snapshot_frequency']) ? (string) $data['snapshot_frequency'] : null,
            destroyedAt: isset($data['destroyed_at']) ? (string) $data['destroyed_at'] : null,
            destroyReason: isset($data['destroy_reason']) ? DestroyReason::from((string) $data['destroy_reason']) : null,
            networkUpdated: isset($data['network_updated']) ? (bool) $data['network_updated'] : null,
        );
    }
}
