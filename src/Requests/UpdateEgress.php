<?php

declare(strict_types=1);

namespace Zeevx\BrimbleSandbox\Requests;

use Zeevx\BrimbleSandbox\Enums\SandboxEgressMode;
use Zeevx\BrimbleSandbox\Exceptions\ValidationException;

final readonly class UpdateEgress
{
    /**
     * @param  list<string>  $allow
     */
    public function __construct(
        public SandboxEgressMode $mode,
        public array $allow = [],
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        if ($this->mode === SandboxEgressMode::Restricted && $this->allow === []) {
            throw new ValidationException(
                'The `restricted` egress mode requires a non-empty allow list.',
                400,
                'PUT',
                '/sandboxes/{id}/egress',
            );
        }

        if ($this->mode !== SandboxEgressMode::Restricted && $this->allow !== []) {
            throw new ValidationException(
                'The allow list is only valid with the `restricted` egress mode.',
                400,
                'PUT',
                '/sandboxes/{id}/egress',
            );
        }

        $payload = ['mode' => $this->mode->value];

        if ($this->allow !== []) {
            $payload['allow'] = $this->allow;
        }

        return $payload;
    }
}
