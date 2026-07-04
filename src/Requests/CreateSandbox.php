<?php

declare(strict_types=1);

namespace Zeevx\BrimbleSandbox\Requests;

use Zeevx\BrimbleSandbox\Data\EgressConfig;
use Zeevx\BrimbleSandbox\Data\SandboxSpecs;
use Zeevx\BrimbleSandbox\Enums\SnapshotMode;
use Zeevx\BrimbleSandbox\Enums\DestroyTimeout;
use Zeevx\BrimbleSandbox\Exceptions\ValidationException;

final readonly class CreateSandbox
{
    public function __construct(
        public ?string $name = null,
        public ?string $template = null,
        public ?string $teamId = null,
        public ?string $environmentId = null,
        public ?string $region = null,
        public ?SandboxSpecs $specs = null,
        public ?bool $autoDestroy = null,
        public ?DestroyTimeout $destroyTimeout = null,
        public ?bool $oneShot = null,
        public ?bool $blockOutbound = null,
        public ?EgressConfig $egress = null,
        public ?bool $persistent = null,
        public ?int $persistentDiskGb = null,
        public ?string $volumeId = null,
        public ?string $fromSnapshot = null,
        public ?SnapshotMode $snapshotMode = null,
        public ?string $snapshotFrequency = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        if ($this->blockOutbound !== null && $this->egress !== null) {
            throw new ValidationException(
                'Set either `egress` or the legacy `blockOutbound`, not both.',
                400,
                'POST',
                '/sandboxes',
            );
        }

        if ($this->autoDestroy === true && $this->destroyTimeout === null) {
            throw new ValidationException(
                'Set `destroyTimeout` when `autoDestroy` is true.',
                400,
                'POST',
                '/sandboxes',
            );
        }

        if ($this->persistent === true && $this->persistentDiskGb === null) {
            throw new ValidationException(
                'Set `persistentDiskGb` when `persistent` is true.',
                400,
                'POST',
                '/sandboxes',
            );
        }

        if ($this->volumeId !== null && ($this->persistent === true || $this->persistentDiskGb !== null)) {
            throw new ValidationException(
                'Set either `volumeId` or the persistent disk options, not both.',
                400,
                'POST',
                '/sandboxes',
            );
        }

        if ($this->snapshotMode === SnapshotMode::Automatic && ($this->snapshotFrequency === null || trim($this->snapshotFrequency) === '')) {
            throw new ValidationException(
                'Set `snapshotFrequency` when `snapshotMode` is `automatic`.',
                400,
                'POST',
                '/sandboxes',
            );
        }

        if ($this->snapshotMode !== SnapshotMode::Automatic && $this->snapshotFrequency !== null) {
            throw new ValidationException(
                'The `snapshotFrequency` field is only valid when `snapshotMode` is `automatic`.',
                400,
                'POST',
                '/sandboxes',
            );
        }

        $payload = [
            'name' => $this->name,
            'template' => $this->template,
            'teamId' => $this->teamId,
            'environmentId' => $this->environmentId,
            'region' => $this->region,
            'specs' => $this->specs?->toArray(),
            'autoDestroy' => $this->autoDestroy,
            'destroyTimeout' => $this->destroyTimeout?->value,
            'oneShot' => $this->oneShot,
            'blockOutbound' => $this->blockOutbound,
            'egress' => $this->egress?->toArray(),
            'persistent' => $this->persistent,
            'persistentDiskGB' => $this->persistentDiskGb,
            'volumeId' => $this->volumeId,
            'fromSnapshot' => $this->fromSnapshot,
            'snapshotMode' => $this->snapshotMode?->value,
            'snapshotFrequency' => $this->snapshotFrequency,
        ];

        return array_filter($payload, static fn (mixed $value): bool => $value !== null);
    }
}
