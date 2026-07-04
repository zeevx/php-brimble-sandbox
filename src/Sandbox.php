<?php

declare(strict_types=1);

namespace Zeevx\BrimbleSandbox;

use GuzzleHttp\ClientInterface;
use Zeevx\BrimbleSandbox\Data\Region;
use Zeevx\BrimbleSandbox\Data\Template;
use Zeevx\BrimbleSandbox\Http\Transport;
use Zeevx\BrimbleSandbox\Resources\Catalog;
use Zeevx\BrimbleSandbox\Resources\Volumes;
use Zeevx\BrimbleSandbox\Resources\Sandboxes;
use Zeevx\BrimbleSandbox\Resources\Snapshots;
use Zeevx\BrimbleSandbox\Resources\SandboxHandle;

final class Sandbox
{
    public const string VERSION = '0.1.0';

    private readonly Transport $transport;

    private ?Sandboxes $sandboxes = null;

    private ?Volumes $volumes = null;

    private ?Snapshots $snapshots = null;

    private ?Catalog $catalog = null;

    public function __construct(
        ?string $apiKey = null,
        ?string $baseUrl = null,
        float $timeout = 90.0,
        int $maxRetries = 2,
        ?ClientInterface $httpClient = null,
        ?Config $config = null,
    ) {
        $config ??= new Config(
            apiKey: $apiKey,
            baseUrl: $baseUrl,
            timeout: $timeout,
            maxRetries: $maxRetries,
        );

        $this->transport = new Transport($config, $httpClient);
    }

    public static function fromConfig(Config $config, ?ClientInterface $httpClient = null): self
    {
        return new self(httpClient: $httpClient, config: $config);
    }

    public function sandboxes(): Sandboxes
    {
        return $this->sandboxes ??= new Sandboxes($this->transport);
    }

    public function volumes(): Volumes
    {
        return $this->volumes ??= new Volumes($this->transport);
    }

    public function snapshots(): Snapshots
    {
        return $this->snapshots ??= new Snapshots($this->transport);
    }

    public function catalog(): Catalog
    {
        return $this->catalog ??= new Catalog($this->transport);
    }

    public function sandbox(string $id): SandboxHandle
    {
        return $this->sandboxes()->handle($id);
    }

    /**
     * @return list<Region>
     */
    public function regions(): array
    {
        return $this->catalog()->regions();
    }

    /**
     * @return list<Template>
     */
    public function templates(): array
    {
        return $this->catalog()->templates();
    }
}
