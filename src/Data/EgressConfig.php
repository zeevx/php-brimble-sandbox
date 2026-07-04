<?php

declare(strict_types=1);

namespace Zeevx\BrimbleSandbox\Data;

use Zeevx\BrimbleSandbox\Enums\SandboxEgressMode;

final readonly class EgressConfig
{
    /**
     * @param  list<string>  $allow
     */
    public function __construct(
        public SandboxEgressMode $mode,
        public array $allow = [],
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        /** @var list<string> $allow */
        $allow = array_values(array_map(strval(...), (array) ($data['allow'] ?? [])));

        return new self(
            mode: SandboxEgressMode::from((string) $data['mode']),
            allow: $allow,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $payload = ['mode' => $this->mode->value];

        if ($this->allow !== []) {
            $payload['allow'] = $this->allow;
        }

        return $payload;
    }
}
