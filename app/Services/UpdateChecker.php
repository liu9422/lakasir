<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;

class UpdateChecker
{
    private string $url;

    public function __construct()
    {
        $this->url = config('updater.url');
    }

    public function getCurrentVersion(): string
    {
        $versionPath = base_path('version.txt');

        if (! File::exists($versionPath)) {
            return 'Development';
        }

        $version = trim((string) File::get($versionPath));

        return $version !== '' ? $version : 'Development';
    }

    private function fetchAndCacheApiResponse(): ?array
    {
        $cached = cache()->get('api_response');

        if (is_array($cached)) {
            return $cached;
        }

        // A failed lookup used to throw out of cache()->remember(), so every
        // panel page retried the request and waited for the default timeout.
        // Remember the failure for a short while instead.
        if (cache()->get('api_response_unavailable')) {
            return null;
        }

        try {
            $response = Http::connectTimeout(3)->timeout(5)->get($this->url);
        } catch (ConnectionException) {
            cache()->put('api_response_unavailable', true, now()->addMinutes(10));

            return null;
        }

        if (! $response->ok()) {
            cache()->put('api_response_unavailable', true, now()->addMinutes(10));

            return null;
        }

        $payload = $response->json();

        cache()->put('api_response', $payload, now()->addMinutes(60 * 8));

        return $payload;
    }

    public function getLatestVersion(): ?string
    {
        $response = $this->fetchAndCacheApiResponse();

        return $response ? ltrim($response['tag_name'], 'v') : null;
    }

    public function isUpdateAvailable(): bool
    {
        $current = $this->getCurrentVersion();
        $latest = $this->getLatestVersion();

        return $latest && version_compare($latest, $current, '>');
    }

    public function getChangelog(): ?string
    {
        $response = $this->fetchAndCacheApiResponse();

        return $response ? $response['body'] : null;
    }

    public function getChangelogLines(): array
    {
        $response = $this->fetchAndCacheApiResponse();

        if (! $response) {
            return [];
        }

        $body = $response['body'];

        return array_filter(preg_split('/\r\n|\r|\n/', $body));
    }
}
