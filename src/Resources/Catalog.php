<?php

declare(strict_types=1);

namespace Zeevx\BrimbleSandbox\Resources;

use Zeevx\BrimbleSandbox\Data\Region;
use Zeevx\BrimbleSandbox\Data\Template;
use Zeevx\BrimbleSandbox\Http\Transport;

final readonly class Catalog
{
    public function __construct(
        private Transport $transport,
    ) {}

    /**
     * @return list<Region>
     */
    public function regions(): array
    {
        /** @var array<string, mixed> $data */
        $data = $this->transport->data('GET', 'sandboxes/regions');

        /** @var list<array<string, mixed>> $regions */
        $regions = array_values((array) ($data['regions'] ?? []));

        return array_map(Region::fromArray(...), $regions);
    }

    /**
     * @return list<Template>
     */
    public function templates(): array
    {
        /** @var array<array-key, array<string, mixed>> $data */
        $data = $this->transport->data('GET', 'sandbox/templates') ?? [];

        return array_map(Template::fromArray(...), array_values($data));
    }
}
