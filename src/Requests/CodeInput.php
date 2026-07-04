<?php

declare(strict_types=1);

namespace Zeevx\BrimbleSandbox\Requests;

use Zeevx\BrimbleSandbox\Enums\CodeLanguage;

final readonly class CodeInput
{
    /**
     * @param  array<string, string>  $env
     */
    public function __construct(
        public CodeLanguage $language,
        public string $code,
        public ?int $timeoutSeconds = null,
        public ?string $cwd = null,
        public array $env = [],
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(bool $stream = false): array
    {
        $payload = [
            'language' => $this->language->value,
            'code' => $this->code,
        ];

        if ($this->timeoutSeconds !== null) {
            $payload['timeout_seconds'] = $this->timeoutSeconds;
        }

        if ($this->cwd !== null) {
            $payload['cwd'] = $this->cwd;
        }

        if ($this->env !== []) {
            $payload['env'] = $this->env;
        }

        if ($stream) {
            $payload['stream'] = true;
        }

        return $payload;
    }
}
