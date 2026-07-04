<?php

declare(strict_types=1);

namespace Zeevx\BrimbleSandbox\Resources;

use Zeevx\BrimbleSandbox\Data\Volume;
use Zeevx\BrimbleSandbox\Data\Paginated;
use Zeevx\BrimbleSandbox\Http\Transport;
use Zeevx\BrimbleSandbox\Requests\CreateVolume;

final readonly class Volumes
{
    public function __construct(
        private Transport $transport,
    ) {}

    public function create(CreateVolume $input): Volume
    {
        /** @var array<string, mixed> $data */
        $data = $this->transport->data('POST', 'volumes', [
            'json' => $input->toArray(),
        ]);

        return Volume::fromArray($data);
    }

    public function get(string $volumeId): Volume
    {
        /** @var array<string, mixed> $data */
        $data = $this->transport->data('GET', "volumes/{$volumeId}");

        return Volume::fromArray($data);
    }

    /**
     * @return Paginated<Volume>
     */
    public function list(int $page = 1, int $limit = 15): Paginated
    {
        /** @var array<string, mixed> $data */
        $data = $this->transport->data('GET', 'volumes', [
            'query' => ['page' => $page, 'limit' => $limit],
        ]);

        return Paginated::fromArray($data, Volume::fromArray(...));
    }

    public function delete(string $volumeId): void
    {
        $this->transport->data('DELETE', "volumes/{$volumeId}");
    }
}
