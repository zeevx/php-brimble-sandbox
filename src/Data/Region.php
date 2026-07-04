<?php

declare(strict_types=1);

namespace Zeevx\BrimbleSandbox\Data;

final readonly class Region
{
    public function __construct(
        public string $id,
        public string $name,
        public string $country,
        public string $continent,
        public bool $enabled,
        public string $type,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            id: (string) $data['id'],
            name: (string) $data['name'],
            country: (string) $data['country'],
            continent: (string) $data['continent'],
            enabled: (bool) $data['enabled'],
            type: (string) $data['type'],
        );
    }
}
