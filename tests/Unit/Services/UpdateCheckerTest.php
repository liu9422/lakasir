<?php

use App\Services\UpdateChecker;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    Cache::forget('api_response');
    Cache::forget('api_response_unavailable');

    $this->versionPath = base_path('version.txt');
    $this->hasOriginalVersionFile = File::exists($this->versionPath);
    $this->originalVersionContent = $this->hasOriginalVersionFile ? File::get($this->versionPath) : null;
});

afterEach(function () {
    if ($this->hasOriginalVersionFile) {
        File::put($this->versionPath, (string) $this->originalVersionContent);

        return;
    }

    if (File::exists($this->versionPath)) {
        File::delete($this->versionPath);
    }
});

test('it returns Development when version file does not exist', function () {
    if (File::exists($this->versionPath)) {
        File::delete($this->versionPath);
    }

    $checker = new UpdateChecker;

    expect($checker->getCurrentVersion())->toBe('Development');
});

test('it returns Development when version file is empty', function () {
    File::put($this->versionPath, '   ');

    $checker = new UpdateChecker;

    expect($checker->getCurrentVersion())->toBe('Development');
});

test('it returns trimmed version from version file', function () {
    File::put($this->versionPath, " 1.2.3 \n");

    $checker = new UpdateChecker;

    expect($checker->getCurrentVersion())->toBe('1.2.3');
});

test('a successful version lookup is cached instead of requested on every page', function () {
    Http::fake([
        'api.github.com/*' => Http::response(['tag_name' => 'v1.2.3', 'body' => 'notes']),
    ]);

    $checker = new UpdateChecker;

    expect($checker->getLatestVersion())->toBe('1.2.3')
        ->and($checker->getLatestVersion())->toBe('1.2.3');

    Http::assertSentCount(1);
});

test('a failed version lookup is cached so pages do not wait on it again', function () {
    Http::fake(['api.github.com/*' => Http::response([], 503)]);

    $checker = new UpdateChecker;

    expect($checker->getLatestVersion())->toBeNull()
        ->and($checker->getLatestVersion())->toBeNull();

    Http::assertSentCount(1);
});
