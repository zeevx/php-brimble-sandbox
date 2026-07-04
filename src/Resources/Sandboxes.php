<?php

declare(strict_types=1);

namespace Zeevx\BrimbleSandbox\Resources;

use Zeevx\BrimbleSandbox\Data\Paginated;
use Zeevx\BrimbleSandbox\Http\Transport;
use Zeevx\BrimbleSandbox\Data\SandboxData;
use Zeevx\BrimbleSandbox\Requests\CreateSandbox;
use Zeevx\BrimbleSandbox\Data\CreateSandboxResult;

final readonly class Sandboxes
{
    public function __construct(
        private Transport $transport,
    ) {}

    public function create(CreateSandbox $input, ?string $idempotencyKey = null): SandboxHandle
    {
        $options = ['json' => $input->toArray()];

        if ($idempotencyKey !== null) {
            $options['idempotencyKey'] = $idempotencyKey;
        }

        /** @var array<string, mixed> $data */
        $data = $this->transport->data('POST', 'sandboxes', $options);
        $result = CreateSandboxResult::fromArray($data);

        return new SandboxHandle($this->transport, $result->id, $result);
    }

    public function get(string $id): SandboxData
    {
        /** @var array<string, mixed> $data */
        $data = $this->transport->data('GET', "sandboxes/{$id}");

        return SandboxData::fromArray($data);
    }

    public function handle(string $id): SandboxHandle
    {
        return new SandboxHandle($this->transport, $id);
    }

    /**
     * @return Paginated<SandboxData>
     */
    public function list(int $page = 1, int $limit = 15): Paginated
    {
        /** @var array<string, mixed> $data */
        $data = $this->transport->data('GET', 'sandboxes', [
            'query' => ['page' => $page, 'limit' => $limit],
        ]);

        return Paginated::fromArray($data, SandboxData::fromArray(...));
    }

    public function destroy(string $id): void
    {
        $this->transport->data('DELETE', "sandboxes/{$id}");
    }
}
