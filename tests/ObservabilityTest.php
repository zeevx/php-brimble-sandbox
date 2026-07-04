<?php

declare(strict_types=1);

use Zeevx\BrimbleSandbox\Data\Stats;

it('fetches stats with the hoursAgo query param', function () {
    $history = [];
    $client = fakeClient([
        envelope([
            'average' => [
                'memory' => ['totalInPercentage' => 42.5, 'size' => 512],
                'cpu' => ['totalInPercentage' => 12.0, 'size' => 1000],
                'network' => ['bytesPerSecond' => 100.0],
            ],
            'replicaCount' => 1,
            'results' => [
                ['date' => '2026-07-04T10:00:00Z', 'memory' => 40.0, 'cpu' => 10.0, 'network' => ['bytesPerSecond' => 90.0]],
            ],
            'responseTime' => null,
        ], 'Sandbox stats fetched'),
    ], $history);

    $stats = $client->sandbox('aaaaaaaaaaaaaaaaaaaaaaaa')->stats(hoursAgo: 6);

    expect($stats)->toBeInstanceOf(Stats::class)
        ->and($stats->replicaCount)->toBe(1)
        ->and($stats->results)->toHaveCount(1)
        ->and($stats->average['memory']['totalInPercentage'])->toBe(42.5)
        ->and($history[0]['request']->getUri()->getQuery())->toContain('hoursAgo=6');
});
