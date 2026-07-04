<?php

declare(strict_types=1);

namespace Zeevx\BrimbleSandbox\Data;

final readonly class Stats
{
    /**
     * @param  array{memory: array<string, mixed>, cpu: array<string, mixed>, network: array<string, mixed>}  $average
     * @param  list<array<string, mixed>>  $results
     * @param  array<string, mixed>|null  $responseTime
     */
    public function __construct(
        public array $average,
        public int $replicaCount,
        public array $results,
        public ?array $responseTime = null,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        /** @var array{memory: array<string, mixed>, cpu: array<string, mixed>, network: array<string, mixed>} $average */
        $average = $data['average'] ?? ['memory' => [], 'cpu' => [], 'network' => []];
        /** @var list<array<string, mixed>> $results */
        $results = array_values((array) ($data['results'] ?? []));
        /** @var array<string, mixed>|null $responseTime */
        $responseTime = $data['responseTime'] ?? null;

        return new self(
            average: $average,
            replicaCount: (int) ($data['replicaCount'] ?? 1),
            results: $results,
            responseTime: $responseTime,
        );
    }
}
