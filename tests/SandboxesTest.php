<?php

declare(strict_types=1);

use GuzzleHttp\Psr7\Response;
use Zeevx\BrimbleSandbox\Data\Paginated;
use Zeevx\BrimbleSandbox\Data\SandboxData;
use Zeevx\BrimbleSandbox\Data\EgressConfig;
use Zeevx\BrimbleSandbox\Enums\SnapshotMode;
use Zeevx\BrimbleSandbox\Enums\SandboxStatus;
use Zeevx\BrimbleSandbox\Enums\DestroyTimeout;
use Zeevx\BrimbleSandbox\Requests\UpdateEgress;
use Zeevx\BrimbleSandbox\Requests\CreateSandbox;
use Zeevx\BrimbleSandbox\Enums\SandboxEgressMode;
use Zeevx\BrimbleSandbox\Resources\SandboxHandle;
use Zeevx\BrimbleSandbox\Exceptions\ValidationException;

function fullSandbox(array $overrides = []): array
{
    return array_merge([
        'id' => 'aaaaaaaaaaaaaaaaaaaaaaaa',
        'name' => 'brave-otter',
        'template' => 'node-22',
        'status' => 'ready',
        'region' => [
            'id' => 'r1', 'name' => 'eu-west', 'country' => 'France',
            'continent' => 'Europe', 'enabled' => true, 'type' => 'sandbox',
        ],
        'specs' => ['cpu' => 1000, 'memory' => 512, 'disk' => 2],
        'auto_destroy' => false,
        'one_shot' => false,
        'block_outbound' => false,
        'egress' => ['mode' => 'open'],
        'persistent' => false,
        'created_at' => '2026-07-04T10:00:00Z',
        'last_activity_at' => '2026-07-04T10:01:00Z',
        'expires_at' => '2026-07-04T12:00:00Z',
    ], $overrides);
}

it('creates a sandbox and returns a usable handle', function () {
    $history = [];
    $client = fakeClient([
        envelope([
            'id' => 'aaaaaaaaaaaaaaaaaaaaaaaa',
            'name' => 'brave-otter',
            'template' => 'node-22',
            'status' => 'ready',
            'created_at' => '2026-07-04T10:00:00Z',
            'expires_at' => '2026-07-04T12:00:00Z',
        ], 'Sandbox created', 201),
    ], $history);

    $handle = $client->sandboxes()->create(new CreateSandbox(template: 'node-22'));

    expect($handle)->toBeInstanceOf(SandboxHandle::class)
        ->and($handle->id)->toBe('aaaaaaaaaaaaaaaaaaaaaaaa')
        ->and($handle->created?->status)->toBe(SandboxStatus::Ready);

    $body = json_decode((string) $history[0]['request']->getBody(), true);
    expect($body)->toBe(['template' => 'node-22']);
});

it('serializes egress config on create', function () {
    $history = [];
    $client = fakeClient([
        envelope(fullSandbox(), 'Sandbox created', 201),
    ], $history);

    $client->sandboxes()->create(new CreateSandbox(
        template: 'node-22',
        egress: new EgressConfig(SandboxEgressMode::Restricted, ['1.1.1.1']),
    ));

    $body = json_decode((string) $history[0]['request']->getBody(), true);
    expect($body['egress'])->toBe(['mode' => 'restricted', 'allow' => ['1.1.1.1']]);
});

it('requires destroyTimeout when autoDestroy is enabled', function () {
    expect(fn () => (new CreateSandbox(autoDestroy: true))->toArray())
        ->toThrow(ValidationException::class, 'destroyTimeout');
});

it('requires persistentDiskGb when persistent storage is enabled', function () {
    expect(fn () => (new CreateSandbox(persistent: true))->toArray())
        ->toThrow(ValidationException::class, 'persistentDiskGb');
});

it('rejects mixing volumeId with persistent disk options', function () {
    expect(fn () => (new CreateSandbox(
        persistent: true,
        persistentDiskGb: 10,
        volumeId: 'bbbbbbbbbbbbbbbbbbbbbbbb',
    ))->toArray())->toThrow(ValidationException::class, 'volumeId');
});

it('requires snapshotFrequency when automatic snapshots are enabled', function () {
    expect(fn () => (new CreateSandbox(snapshotMode: SnapshotMode::Automatic))->toArray())
        ->toThrow(ValidationException::class, 'snapshotFrequency');
});

it('rejects snapshotFrequency without automatic snapshot mode', function () {
    expect(fn () => (new CreateSandbox(
        snapshotMode: SnapshotMode::Manual,
        snapshotFrequency: '0 */2 * * *',
    ))->toArray())->toThrow(ValidationException::class, 'snapshotFrequency');
});

it('serializes validated create options', function () {
    $payload = (new CreateSandbox(
        template: 'node-22',
        autoDestroy: true,
        destroyTimeout: DestroyTimeout::OneHour,
        persistent: true,
        persistentDiskGb: 10,
        snapshotMode: SnapshotMode::Automatic,
        snapshotFrequency: '0 */2 * * *',
    ))->toArray();

    expect($payload)->toMatchArray([
        'template' => 'node-22',
        'autoDestroy' => true,
        'destroyTimeout' => '1h',
        'persistent' => true,
        'persistentDiskGB' => 10,
        'snapshotMode' => 'automatic',
        'snapshotFrequency' => '0 */2 * * *',
    ]);
});

it('gets a sandbox as a typed DTO', function () {
    $client = fakeClient([envelope(fullSandbox(['status' => 'paused']))]);

    $sandbox = $client->sandboxes()->get('aaaaaaaaaaaaaaaaaaaaaaaa');

    expect($sandbox)->toBeInstanceOf(SandboxData::class)
        ->and($sandbox->status)->toBe(SandboxStatus::Paused)
        ->and($sandbox->region->name)->toBe('eu-west')
        ->and($sandbox->specs->memory)->toBe(512)
        ->and($sandbox->egress->mode)->toBe(SandboxEgressMode::Open);
});

it('lists sandboxes with nested pagination', function () {
    $client = fakeClient([
        envelope([
            'data' => [fullSandbox(), fullSandbox(['id' => 'bbbbbbbbbbbbbbbbbbbbbbbb'])],
            'totalCount' => 2,
            'currentPage' => 1,
            'totalPages' => 1,
            'limit' => 15,
        ], 'Sandboxes fetched'),
    ]);

    $page = $client->sandboxes()->list();

    expect($page)->toBeInstanceOf(Paginated::class)
        ->and($page->totalCount)->toBe(2)
        ->and($page->hasMorePages())->toBeFalse()
        ->and($page->data[0])->toBeInstanceOf(SandboxData::class)
        ->and(iterator_to_array($page))->toHaveCount(2);
});

it('destroys a sandbox', function () {
    $history = [];
    $client = fakeClient([new Response(204)], $history);

    $client->sandbox('aaaaaaaaaaaaaaaaaaaaaaaa')->destroy();

    expect($history[0]['request']->getMethod())->toBe('DELETE');
});

it('returns ack messages for pause and resume', function () {
    $client = fakeClient([
        envelope([], 'Sandbox pause requested'),
        envelope([], 'Sandbox resume requested'),
    ]);

    $handle = $client->sandbox('aaaaaaaaaaaaaaaaaaaaaaaa');

    expect($handle->pause())->toBe('Sandbox pause requested')
        ->and($handle->resume())->toBe('Sandbox resume requested');
});

it('updates egress and reads network_updated', function () {
    $history = [];
    $client = fakeClient([
        envelope(fullSandbox([
            'egress' => ['mode' => 'restricted', 'allow' => ['1.1.1.1']],
            'network_updated' => true,
        ]), 'Sandbox egress updated'),
    ], $history);

    $sandbox = $client->sandbox('aaaaaaaaaaaaaaaaaaaaaaaa')
        ->updateEgress(new UpdateEgress(SandboxEgressMode::Restricted, ['1.1.1.1']));

    expect($sandbox->egress->mode)->toBe(SandboxEgressMode::Restricted)
        ->and($sandbox->networkUpdated)->toBeTrue()
        ->and($history[0]['request']->getMethod())->toBe('PUT');
});
