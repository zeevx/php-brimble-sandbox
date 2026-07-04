<?php

declare(strict_types=1);

namespace Zeevx\BrimbleSandbox\Data;

use Zeevx\BrimbleSandbox\Enums\SandboxStatus;

final readonly class CreateSandboxResult
{
    public function __construct(
        public string $id,
        public string $name,
        public string $template,
        public SandboxStatus $status,
        public string $createdAt,
        public string $expiresAt,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            id: (string) $data['id'],
            name: (string) $data['name'],
            template: (string) $data['template'],
            status: SandboxStatus::from((string) $data['status']),
            createdAt: (string) $data['created_at'],
            expiresAt: (string) $data['expires_at'],
        );
    }
}
