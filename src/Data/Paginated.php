<?php

declare(strict_types=1);

namespace Zeevx\BrimbleSandbox\Data;

use Countable;
use Traversable;
use ArrayIterator;
use IteratorAggregate;

/**
 * @template T
 *
 * @implements IteratorAggregate<int, T>
 */
final readonly class Paginated implements Countable, IteratorAggregate
{
    /**
     * @param  list<T>  $data
     */
    public function __construct(
        public array $data,
        public int $totalCount,
        public int $currentPage,
        public int $totalPages,
        public int $limit,
    ) {}

    /**
     * @template U
     *
     * @param  array<string, mixed>  $envelope
     * @param  callable(array<string, mixed>): U  $map
     * @return self<U>
     */
    public static function fromArray(array $envelope, callable $map): self
    {
        /** @var list<array<string, mixed>> $rows */
        $rows = array_values((array) ($envelope['data'] ?? []));

        return new self(
            data: array_map($map, $rows),
            totalCount: (int) ($envelope['totalCount'] ?? count($rows)),
            currentPage: (int) ($envelope['currentPage'] ?? 1),
            totalPages: (int) ($envelope['totalPages'] ?? 1),
            limit: (int) ($envelope['limit'] ?? count($rows)),
        );
    }

    public function hasMorePages(): bool
    {
        return $this->currentPage < $this->totalPages;
    }

    public function count(): int
    {
        return count($this->data);
    }

    /**
     * @return Traversable<int, T>
     */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->data);
    }
}
