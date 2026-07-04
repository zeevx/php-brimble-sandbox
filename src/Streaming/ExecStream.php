<?php

declare(strict_types=1);

namespace Zeevx\BrimbleSandbox\Streaming;

use Generator;
use LogicException;
use IteratorAggregate;
use Psr\Http\Message\StreamInterface;
use Zeevx\BrimbleSandbox\Data\ExecResult;
use Zeevx\BrimbleSandbox\Exceptions\SandboxApiException;

/**
 * @implements IteratorAggregate<int, ExecFrame>
 */
final class ExecStream implements IteratorAggregate
{
    private string $stdout = '';

    private string $stderr = '';

    private string $buffer = '';

    private ?ExecFrame $done = null;

    private bool $iterationStarted = false;

    private bool $streamEnded = false;

    private ?SandboxApiException $failure = null;

    public function __construct(
        private readonly StreamInterface $body,
        private readonly string $endpoint,
    ) {}

    /**
     * @return Generator<int, ExecFrame>
     */
    public function getIterator(): Generator
    {
        if ($this->failure instanceof SandboxApiException) {
            throw $this->failure;
        }

        if ($this->iterationStarted || $this->streamEnded) {
            throw new SandboxApiException(
                'This exec stream has already been consumed; streams are single-pass.',
                0,
                'POST',
                $this->endpoint,
            );
        }

        $this->iterationStarted = true;

        while (($frame = $this->nextFrame()) !== null) {
            yield $frame;
        }
    }

    public function result(): ExecResult
    {
        if ($this->failure instanceof SandboxApiException) {
            throw $this->failure;
        }

        while (! $this->streamEnded) {
            $frame = $this->nextFrame();

            if ($frame === null) {
                break;
            }
        }

        $done = $this->doneFrame();

        return new ExecResult(
            stdout: $this->stdout,
            stderr: $this->stderr,
            exitCode: (int) $done->exitCode,
            durationMs: (int) $done->durationMs,
        );
    }

    private function nextFrame(): ?ExecFrame
    {
        if ($this->failure instanceof SandboxApiException) {
            throw $this->failure;
        }

        if ($this->streamEnded) {
            return null;
        }

        while (true) {
            $rawEvent = $this->extractEvent();

            if ($rawEvent !== null) {
                $frame = $this->parseEvent($rawEvent);

                if ($frame !== null) {
                    return $this->track($frame);
                }

                continue;
            }

            if ($this->body->eof()) {
                $rawEvent = $this->flushBuffer();

                if ($rawEvent !== null) {
                    $frame = $this->parseEvent($rawEvent);

                    if ($frame !== null) {
                        return $this->track($frame);
                    }
                }

                $this->streamEnded = true;

                if (! $this->done instanceof ExecFrame) {
                    $this->fail('Exec stream ended before a done frame was received.');
                }

                return null;
            }

            $chunk = $this->body->read(8192);

            if ($chunk === '') {
                continue;
            }

            $this->buffer .= $chunk;
        }
    }

    private function track(ExecFrame $frame): ExecFrame
    {
        if ($frame->isStdout()) {
            $this->stdout .= $frame->data ?? '';
        } elseif ($frame->isStderr()) {
            $this->stderr .= $frame->data ?? '';
        } elseif ($frame->isDone()) {
            $this->done = $frame;
        } elseif ($frame->isError()) {
            $this->fail($frame->message ?? 'The exec stream reported an error.');
        }

        return $frame;
    }

    private function extractEvent(): ?string
    {
        if (preg_match('/\r\n\r\n|\n\n|\r\r/', $this->buffer, $matches, PREG_OFFSET_CAPTURE) !== 1) {
            return null;
        }

        $separator = $matches[0];
        $separatorValue = $separator[0];
        $separatorOffset = (int) $separator[1];
        $rawEvent = substr($this->buffer, 0, $separatorOffset);
        $this->buffer = substr($this->buffer, $separatorOffset + strlen($separatorValue));

        return $rawEvent;
    }

    private function flushBuffer(): ?string
    {
        $buffer = $this->buffer;
        $this->buffer = '';

        return trim($buffer) === '' ? null : $buffer;
    }

    private function doneFrame(): ExecFrame
    {
        if (! $this->done instanceof ExecFrame) {
            throw new LogicException('Exec stream missing done frame.');
        }

        return $this->done;
    }

    private function parseEvent(string $rawEvent): ?ExecFrame
    {
        $dataLines = [];

        foreach (preg_split('/\r\n|\r|\n/', $rawEvent) ?: [] as $line) {
            if (str_starts_with($line, 'data:')) {
                $dataLines[] = ltrim(substr($line, 5), ' ');
            }
        }

        if ($dataLines === []) {
            return null;
        }

        $data = implode("\n", $dataLines);

        /** @var array<string, mixed>|null $decoded */
        $decoded = json_decode($data, true);

        if (! is_array($decoded)) {
            $this->fail('The exec stream returned a malformed JSON frame.');
        }

        return ExecFrame::fromArray($decoded);
    }

    private function fail(string $message): never
    {
        $this->streamEnded = true;
        $this->failure ??= new SandboxApiException($message, 0, 'POST', $this->endpoint);

        throw $this->failure;
    }
}
