<?php

declare(strict_types=1);

namespace Zeevx\BrimbleSandbox\Resources;

use Zeevx\BrimbleSandbox\Data\Snapshot;
use Zeevx\BrimbleSandbox\Data\Paginated;
use Zeevx\BrimbleSandbox\Http\Transport;

final readonly class Snapshots
{
    public function __construct(
        private Transport $transport,
    ) {}

    /**
     * @return Paginated<Snapshot>
     */
    public function list(int $page = 1, int $limit = 15): Paginated
    {
        /** @var array<string, mixed> $data */
        $data = $this->transport->data('GET', 'sandboxes/snapshots', [
            'query' => ['page' => $page, 'limit' => $limit],
        ]);

        return Paginated::fromArray($data, Snapshot::fromArray(...));
    }

    public function delete(string $snapshotId): void
    {
        $this->transport->data('DELETE', "sandboxes/snapshots/{$snapshotId}");
    }
}
