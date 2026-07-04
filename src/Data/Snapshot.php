<?php

declare(strict_types=1);

namespace Zeevx\BrimbleSandbox\Data;

use Zeevx\BrimbleSandbox\Enums\SnapshotStatus;

final readonly class Snapshot
{
    public function __construct(
        public string $id,
        public string $sandboxId,
        public string $name,
        public string $imageTag,
        public string $sourceTemplate,
        public SnapshotStatus $status,
        public string $createdAt,
        public ?string $failureReason = null,
        public ?int $sizeBytes = null,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            id: (string) $data['id'],
            sandboxId: (string) $data['sandbox_id'],
            name: (string) $data['name'],
            imageTag: (string) $data['image_tag'],
            sourceTemplate: (string) $data['source_template'],
            status: SnapshotStatus::from((string) $data['status']),
            createdAt: (string) $data['created_at'],
            failureReason: isset($data['failure_reason']) ? (string) $data['failure_reason'] : null,
            sizeBytes: isset($data['size_bytes']) ? (int) $data['size_bytes'] : null,
        );
    }
}
