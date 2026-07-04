<?php

declare(strict_types=1);

namespace Zeevx\BrimbleSandbox\Resources;

use Zeevx\BrimbleSandbox\Data\Stats;
use Psr\Http\Message\StreamInterface;
use Zeevx\BrimbleSandbox\Data\Snapshot;
use Zeevx\BrimbleSandbox\Data\Paginated;
use Zeevx\BrimbleSandbox\Http\Transport;
use Zeevx\BrimbleSandbox\Data\ExecResult;
use Zeevx\BrimbleSandbox\Data\SandboxData;
use Zeevx\BrimbleSandbox\Requests\CodeInput;
use Zeevx\BrimbleSandbox\Requests\ExecInput;
use Zeevx\BrimbleSandbox\Enums\SandboxStatus;
use Zeevx\BrimbleSandbox\Streaming\ExecStream;
use Zeevx\BrimbleSandbox\Requests\UpdateEgress;
use Zeevx\BrimbleSandbox\Requests\CreateSnapshot;
use Zeevx\BrimbleSandbox\Data\CreateSandboxResult;
use Zeevx\BrimbleSandbox\Exceptions\SandboxApiException;

final class SandboxHandle
{
    public function __construct(
        private readonly Transport $transport,
        public readonly string $id,
        public readonly ?CreateSandboxResult $created = null,
    ) {}

    public function get(): SandboxData
    {
        /** @var array<string, mixed> $data */
        $data = $this->transport->data('GET', "sandboxes/{$this->id}");

        return SandboxData::fromArray($data);
    }

    public function destroy(): void
    {
        $this->transport->data('DELETE', "sandboxes/{$this->id}");
    }

    public function pause(): string
    {
        return $this->transport->message('POST', "sandboxes/{$this->id}/pause");
    }

    public function resume(): string
    {
        return $this->transport->message('POST', "sandboxes/{$this->id}/resume");
    }

    public function updateEgress(UpdateEgress $egress): SandboxData
    {
        /** @var array<string, mixed> $data */
        $data = $this->transport->data('PUT', "sandboxes/{$this->id}/egress", [
            'json' => $egress->toArray(),
        ]);

        return SandboxData::fromArray($data);
    }

    public function exec(ExecInput $input): ExecResult
    {
        /** @var array<string, mixed> $data */
        $data = $this->transport->data('POST', "sandboxes/{$this->id}/exec", [
            'json' => $input->toArray(),
        ]);

        return ExecResult::fromArray($data);
    }

    public function execStream(ExecInput $input): ExecStream
    {
        $endpoint = "sandboxes/{$this->id}/exec";

        $response = $this->transport->stream('POST', $endpoint, [
            'json' => $input->toArray(stream: true),
            'headers' => ['Accept' => 'text/event-stream'],
        ]);

        return new ExecStream($response->getBody(), '/'.$endpoint);
    }

    public function code(CodeInput $input): ExecResult
    {
        /** @var array<string, mixed> $data */
        $data = $this->transport->data('POST', "sandboxes/{$this->id}/code", [
            'json' => $input->toArray(),
        ]);

        return ExecResult::fromArray($data);
    }

    public function codeStream(CodeInput $input): ExecStream
    {
        $endpoint = "sandboxes/{$this->id}/code";

        $response = $this->transport->stream('POST', $endpoint, [
            'json' => $input->toArray(stream: true),
            'headers' => ['Accept' => 'text/event-stream'],
        ]);

        return new ExecStream($response->getBody(), '/'.$endpoint);
    }

    public function putFile(string $path, string $contents): void
    {
        $this->transport->data('PUT', $this->filePath($path), [
            'body' => $contents,
            'headers' => ['Content-Type' => 'application/octet-stream'],
        ]);
    }

    public function getFile(string $path): string
    {
        return $this->transport->raw('GET', $this->filePath($path));
    }

    public function downloadStream(string $path): StreamInterface
    {
        return $this->transport->stream('GET', $this->filePath($path))->getBody();
    }

    public function stats(int $hoursAgo = 1): Stats
    {
        /** @var array<string, mixed> $data */
        $data = $this->transport->data('GET', "sandboxes/{$this->id}/stats", [
            'query' => ['hoursAgo' => $hoursAgo],
        ]);

        return Stats::fromArray($data);
    }

    public function createSnapshot(CreateSnapshot|string $snapshot): Snapshot
    {
        $input = $snapshot instanceof CreateSnapshot ? $snapshot : new CreateSnapshot($snapshot);

        /** @var array<string, mixed> $data */
        $data = $this->transport->data('POST', "sandboxes/{$this->id}/snapshots", [
            'json' => $input->toArray(),
        ]);

        return Snapshot::fromArray($data);
    }

    /**
     * @return Paginated<Snapshot>
     */
    public function snapshots(int $page = 1, int $limit = 15): Paginated
    {
        /** @var array<string, mixed> $data */
        $data = $this->transport->data('GET', "sandboxes/{$this->id}/snapshots", [
            'query' => ['page' => $page, 'limit' => $limit],
        ]);

        return Paginated::fromArray($data, Snapshot::fromArray(...));
    }

    /**
     * @param  SandboxStatus|list<SandboxStatus>  $status
     */
    public function wait(
        SandboxStatus|array $status = SandboxStatus::Ready,
        float $timeout = 60.0,
        float $interval = 1.0,
    ): SandboxData {
        $targets = is_array($status) ? $status : [$status];
        $deadline = microtime(true) + $timeout;

        while (true) {
            $sandbox = $this->get();

            if (in_array($sandbox->status, $targets, true)) {
                return $sandbox;
            }

            if ($sandbox->status->isTerminal()) {
                throw new SandboxApiException(
                    sprintf(
                        'Sandbox %s reached terminal status "%s" while waiting for %s.',
                        $this->id,
                        $sandbox->status->value,
                        implode(', ', array_map(static fn (SandboxStatus $s): string => $s->value, $targets)),
                    ),
                    0,
                    'GET',
                    "/sandboxes/{$this->id}",
                );
            }

            if (microtime(true) >= $deadline) {
                throw new SandboxApiException(
                    sprintf(
                        'Timed out after %.1fs waiting for sandbox %s to reach %s (last status: %s).',
                        $timeout,
                        $this->id,
                        implode(', ', array_map(static fn (SandboxStatus $s): string => $s->value, $targets)),
                        $sandbox->status->value,
                    ),
                    0,
                    'GET',
                    "/sandboxes/{$this->id}",
                );
            }

            usleep((int) ($interval * 1_000_000));
        }
    }

    private function filePath(string $path): string
    {
        $segments = explode('/', ltrim($path, '/'));
        $encoded = implode('/', array_map(rawurlencode(...), $segments));

        return "sandboxes/{$this->id}/files/{$encoded}";
    }
}
