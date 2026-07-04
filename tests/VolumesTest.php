<?php

declare(strict_types=1);

use GuzzleHttp\Psr7\Response;
use Zeevx\BrimbleSandbox\Data\Volume;
use Zeevx\BrimbleSandbox\Enums\VolumeType;
use Zeevx\BrimbleSandbox\Requests\CreateVolume;

function volumeRow(array $overrides = []): array
{
    return array_merge([
        'id' => 'vvvvvvvvvvvvvvvvvvvvvvvv',
        'name' => 'node-cache',
        'type' => 'sandbox',
        'size' => 10,
        'attached_sandbox_id' => null,
        'attached_project_id' => null,
    ], $overrides);
}

it('creates a volume', function () {
    $history = [];
    $client = fakeClient([envelope(volumeRow(), 'Volume created', 201)], $history);

    $volume = $client->volumes()->create(new CreateVolume(
        name: 'node-cache',
        sizeGB: 10,
        region: 'aaaaaaaaaaaaaaaaaaaaaaaa',
        type: VolumeType::Sandbox,
    ));

    expect($volume)->toBeInstanceOf(Volume::class)
        ->and($volume->type)->toBe(VolumeType::Sandbox)
        ->and($volume->isAttached())->toBeFalse();

    $body = json_decode((string) $history[0]['request']->getBody(), true);
    expect($body)->toBe([
        'name' => 'node-cache',
        'sizeGB' => 10,
        'region' => 'aaaaaaaaaaaaaaaaaaaaaaaa',
        'type' => 'sandbox',
    ]);
});

it('reports a volume as attached when it has a sandbox id', function () {
    $client = fakeClient([envelope(volumeRow(['attached_sandbox_id' => 'aaaaaaaaaaaaaaaaaaaaaaaa']))]);

    $volume = $client->volumes()->get('vvvvvvvvvvvvvvvvvvvvvvvv');

    expect($volume->isAttached())->toBeTrue();
});

it('deletes a volume', function () {
    $history = [];
    $client = fakeClient([new Response(204)], $history);

    $client->volumes()->delete('vvvvvvvvvvvvvvvvvvvvvvvv');

    expect($history[0]['request']->getMethod())->toBe('DELETE');
});
