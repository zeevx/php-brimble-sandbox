<?php

declare(strict_types=1);

use Zeevx\BrimbleSandbox\Data\Region;
use Zeevx\BrimbleSandbox\Data\Template;

it('lists regions from the nested regions key', function () {
    $client = fakeClient([
        envelope([
            'regions' => [
                ['id' => 'r1', 'name' => 'eu-west', 'country' => 'France', 'continent' => 'Europe', 'enabled' => true, 'type' => 'sandbox'],
            ],
        ], 'Regions fetched'),
    ]);

    $regions = $client->regions();

    expect($regions)->toHaveCount(1)
        ->and($regions[0])->toBeInstanceOf(Region::class)
        ->and($regions[0]->name)->toBe('eu-west');
});

it('lists templates from a plain data array', function () {
    $history = [];
    $client = fakeClient([
        envelope([
            ['name' => 'node-22', 'display_name' => 'Node 22', 'description' => 'Node.js 22'],
            ['name' => 'python-3.12', 'display_name' => 'Python 3.12', 'description' => 'CPython 3.12'],
        ], 'Templates fetched'),
    ], $history);

    $templates = $client->templates();

    expect($templates)->toHaveCount(2)
        ->and($templates[0])->toBeInstanceOf(Template::class)
        ->and($templates[0]->name)->toBe('node-22')
        ->and($history[0]['request']->getUri()->getPath())->toBe('/sandbox/templates');
});
