<?php

declare(strict_types=1);

namespace Zeevx\BrimbleSandbox\Http;

use Closure;
use GuzzleHttp\Client;
use GuzzleHttp\RequestOptions;
use GuzzleHttp\ClientInterface;
use Zeevx\BrimbleSandbox\Config;
use Zeevx\BrimbleSandbox\Sandbox;
use Psr\Http\Message\ResponseInterface;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\Exception\ConnectException;
use Zeevx\BrimbleSandbox\Exceptions\TransportException;
use Zeevx\BrimbleSandbox\Exceptions\SandboxApiException;

/**
 * @phpstan-type RequestOptionsArray array{
 *     json?: array<string, mixed>,
 *     query?: array<string, scalar|null>,
 *     body?: string,
 *     headers?: array<string, string>,
 *     idempotencyKey?: string,
 *     stream?: bool,
 * }
 */
final class Transport
{
    private readonly ClientInterface $client;

    private readonly Retry $retry;

    /** @var Closure(float): void */
    private readonly Closure $sleeper;

    /**
     * @param  Closure(float): void|null  $sleeper
     */
    public function __construct(
        private readonly Config $config,
        ?ClientInterface $client = null,
        ?Closure $sleeper = null,
    ) {
        $this->client = $client ?? new Client([
            'base_uri' => $config->baseUrl.'/',
            'timeout' => $config->timeout,
            'connect_timeout' => $config->connectTimeout,
            'http_errors' => false,
        ]);

        $this->retry = new Retry($config->maxRetries, $config->retryBaseDelay);
        $this->sleeper = $sleeper ?? static fn (float $seconds) => usleep((int) ($seconds * 1_000_000));
    }

    /**
     * @param  RequestOptionsArray  $options
     */
    public function data(string $method, string $path, array $options = []): mixed
    {
        $response = $this->send($method, $path, $options);

        if ($response->getStatusCode() === 204) {
            return null;
        }

        $decoded = $this->decode($response, $method, $path);

        return $decoded['data'] ?? null;
    }

    /**
     * @param  RequestOptionsArray  $options
     */
    public function message(string $method, string $path, array $options = []): string
    {
        $response = $this->send($method, $path, $options);
        $decoded = $this->decode($response, $method, $path);

        return (string) ($decoded['message'] ?? '');
    }

    /**
     * @param  RequestOptionsArray  $options
     */
    public function raw(string $method, string $path, array $options = []): string
    {
        return (string) $this->send($method, $path, $options)->getBody();
    }

    /**
     * @param  RequestOptionsArray  $options
     */
    public function stream(string $method, string $path, array $options = []): ResponseInterface
    {
        $options['stream'] = true;

        return $this->send($method, $path, $options);
    }

    /**
     * @param  RequestOptionsArray  $options
     */
    public function send(string $method, string $path, array $options = []): ResponseInterface
    {
        $method = strtoupper($method);
        $endpoint = '/'.ltrim($path, '/');
        $url = $this->config->baseUrl.$endpoint;
        $hasIdempotencyKey = isset($options['idempotencyKey']);
        $guzzleOptions = $this->buildOptions($options);

        $attempt = 0;

        while (true) {
            try {
                $response = $this->client->request($method, $url, $guzzleOptions);
            } catch (ConnectException $e) {
                if ($this->retry->isRetryableMethod($method, $hasIdempotencyKey) && $this->retry->shouldRetry($attempt)) {
                    ($this->sleeper)($this->retry->delaySeconds($attempt));
                    $attempt++;

                    continue;
                }

                throw new TransportException(
                    sprintf('Request to %s %s failed: %s', $method, $endpoint, $e->getMessage()),
                    0,
                    $e,
                );
            } catch (GuzzleException $e) {
                throw new TransportException(
                    sprintf('Request to %s %s failed: %s', $method, $endpoint, $e->getMessage()),
                    0,
                    $e,
                );
            }

            $status = $response->getStatusCode();

            if ($status < 400) {
                return $response;
            }

            $retryAfter = $this->retryAfter($response);

            if (
                $this->retry->isRetryableStatus($status)
                && $this->retry->isRetryableMethod($method, $hasIdempotencyKey)
                && $this->retry->shouldRetry($attempt)
            ) {
                ($this->sleeper)($this->retry->delaySeconds($attempt, $retryAfter));
                $attempt++;

                continue;
            }

            throw $this->error($response, $method, $endpoint, $retryAfter);
        }
    }

    /**
     * @param  RequestOptionsArray  $options
     * @return array<string, mixed>
     */
    private function buildOptions(array $options): array
    {
        $headers = [
            'x-brimble-key' => $this->config->apiKey,
            'Accept' => 'application/json',
            'source' => $this->config->source,
            'source-version' => Sandbox::VERSION,
            'User-Agent' => 'brimble-sandbox-php/'.Sandbox::VERSION,
        ];

        if (isset($options['idempotencyKey'])) {
            $headers['idempotency-key'] = $options['idempotencyKey'];
        }

        if (isset($options['headers'])) {
            $headers = [...$headers, ...$options['headers']];
        }

        $guzzleOptions = [RequestOptions::HEADERS => $headers];

        if (isset($options['json'])) {
            $guzzleOptions[RequestOptions::JSON] = $options['json'];
        }

        if (isset($options['body'])) {
            $guzzleOptions[RequestOptions::BODY] = $options['body'];
        }

        if (isset($options['query'])) {
            $guzzleOptions[RequestOptions::QUERY] = $options['query'];
        }

        if (! empty($options['stream'])) {
            $guzzleOptions[RequestOptions::STREAM] = true;
        }

        return $guzzleOptions;
    }

    /**
     * @return array<string, mixed>
     */
    private function decode(ResponseInterface $response, string $method, string $path): array
    {
        $body = (string) $response->getBody();

        if ($body === '') {
            return [];
        }

        /** @var array<string, mixed>|null $decoded */
        $decoded = json_decode($body, true);

        if (! is_array($decoded)) {
            throw new SandboxApiException(
                'The API returned a response that was not valid JSON.',
                $response->getStatusCode(),
                strtoupper($method),
                '/'.ltrim($path, '/'),
                $body,
                $this->requestId($response),
            );
        }

        return $decoded;
    }

    private function error(ResponseInterface $response, string $method, string $endpoint, ?int $retryAfter): SandboxApiException
    {
        $body = (string) $response->getBody();
        $message = 'Request failed';

        /** @var array<string, mixed>|null $decoded */
        $decoded = json_decode($body, true);

        if (is_array($decoded) && isset($decoded['message']) && is_string($decoded['message'])) {
            $message = $decoded['message'];
        }

        return SandboxApiException::fromStatus(
            status: $response->getStatusCode(),
            message: $message,
            method: $method,
            endpoint: $endpoint,
            responseBody: $body === '' ? null : $body,
            requestId: $this->requestId($response),
            retryAfter: $retryAfter,
        );
    }

    private function requestId(ResponseInterface $response): ?string
    {
        return $response->getHeaderLine('x-request-id')
            ?: ($response->getHeaderLine('x-correlation-id') ?: null);
    }

    private function retryAfter(ResponseInterface $response): ?int
    {
        $value = $response->getHeaderLine('retry-after');

        return is_numeric($value) ? (int) $value : null;
    }
}
