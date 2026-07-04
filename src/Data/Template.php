<?php

declare(strict_types=1);

namespace Zeevx\BrimbleSandbox\Data;

final readonly class Template
{
    public function __construct(
        public string $name,
        public string $displayName,
        public string $description,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            name: (string) $data['name'],
            displayName: (string) ($data['display_name'] ?? ''),
            description: (string) ($data['description'] ?? ''),
        );
    }
}
