<?php

declare(strict_types=1);

namespace Zeevx\BrimbleSandbox\Requests;

final readonly class CreateSnapshot
{
    public function __construct(
        public string $name,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return ['name' => $this->name];
    }
}
