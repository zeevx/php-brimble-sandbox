<?php

declare(strict_types=1);

use GuzzleHttp\Psr7\Response;
use Zeevx\BrimbleSandbox\Data\Snapshot;
use Zeevx\BrimbleSandbox\Data\Paginated;
use Zeevx\BrimbleSandbox\Enums\SnapshotStatus;

function snapshotRow(array $overrides = []): array
{
    return array_merge([
        'id' => 'ssssssssssssssssssssssss',
        'sandbox_id' => 'aaaaaaaaaaaaaaaaaaaaaaaa',
        'name' => 'nightly',
        'image_tag' => 'snap:nightly',
        'source_template' => 'node-22',
        'status' => 'creating',
        'created_at' => '2026-07-04T10:00:00Z',
    ], $overrides);
}

it('creates a snapshot from a name string', function () {
    $history = [];
    $client = fakeClient([
        envelope(snapshotRow(), 'Snapshot creation started', 202),
    ], $history);

    $snapshot = $client->sandbox('aaaaaaaaaaaaaaaaaaaaaaaa')->createSnapshot('nightly');

    expect($snapshot)->toBeInstanceOf(Snapshot::class)
        ->and($snapshot->status)->toBe(SnapshotStatus::Creating)
        ->and(json_decode((string) $history[0]['request']->getBody(), true))->toBe(['name' => 'nightly']);
});

it('lists snapshots for a sandbox', function () {
    $client = fakeClient([
        envelope([
            'data' => [snapshotRow(), snapshotRow(['id' => 'tttttttttttttttttttttttt', 'status' => 'ready'])],
            'totalCount' => 2, 'currentPage' => 1, 'totalPages' => 1, 'limit' => 15,
        ], 'Snapshots fetched'),
    ]);

    $page = $client->sandbox('aaaaaaaaaaaaaaaaaaaaaaaa')->snapshots();

    expect($page)->toBeInstanceOf(Paginated::class)
        ->and($page->data)->toHaveCount(2)
        ->and($page->data[1]->status)->toBe(SnapshotStatus::Ready);
});

it('lists all snapshots for the caller', function () {
    $history = [];
    $client = fakeClient([
        envelope(['data' => [snapshotRow()], 'totalCount' => 1, 'currentPage' => 1, 'totalPages' => 1, 'limit' => 15]),
    ], $history);

    $page = $client->snapshots()->list();

    expect($page->data)->toHaveCount(1)
        ->and($history[0]['request']->getUri()->getPath())->toBe('/sandboxes/snapshots');
});

it('deletes a snapshot', function () {
    $history = [];
    $client = fakeClient([new Response(204)], $history);

    $client->snapshots()->delete('ssssssssssssssssssssssss');

    expect($history[0]['request']->getMethod())->toBe('DELETE')
        ->and($history[0]['request']->getUri()->getPath())->toBe('/sandboxes/snapshots/ssssssssssssssssssssssss');
});
