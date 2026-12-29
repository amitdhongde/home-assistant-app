<?php

namespace Modules\HomeAssistantConnect\Services;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use LogicException;

final class HomeAssistantClient
{
    private readonly string $baseUrl;

    private readonly string $accessToken;

    private readonly int $timeout;

    private readonly bool $verifySsl;

    public function __construct()
    {
        $this->baseUrl = rtrim((string) config('homeassistantconnect.rest.base_url'), '/');
        $this->accessToken = (string) config('homeassistantconnect.rest.access_token');
        $this->timeout = max(1, (int) config('homeassistantconnect.rest.timeout', 15));
        $this->verifySsl = (bool) config('homeassistantconnect.rest.verify_ssl', true);
    }

    /**
     * Send an authenticated GET request to the configured Home Assistant instance.
     */
    public function get(string $path): Response
    {
        if ($this->baseUrl === '' || $this->accessToken === '') {
            throw new LogicException('Home Assistant REST base URL and access token must be configured.');
        }

        $path = '/' . ltrim($path, '/');

        return Http::acceptJson()
            ->withToken($this->accessToken)
            ->timeout($this->timeout)
            ->withOptions(['verify' => $this->verifySsl])
            ->get($this->baseUrl . $path);
    }
}
