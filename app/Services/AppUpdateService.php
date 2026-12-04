<?php

namespace App\Services;

use Exception;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use ZipArchive;

use function Laravel\Prompts\info;
use function Laravel\Prompts\progress;

class AppUpdateService
{
    private ?string $url;

    private ?array $artisanAfterUpdate;

    private ?array $artisanAfterRestore;

    private ?array $commandsAfterUpdate;

    /** @var callable|null */
    private $logger = null;

    public function __construct(?callable $logger = null)
    {
        $this->url = config('updater.url');

        $this->artisanAfterUpdate = config('updater.artisan_after_update') ?? [];

        $this->artisanAfterRestore = config('updater.artisan_after_restore') ?? [];

        $this->commandsAfterUpdate = config('updater.commands_after_update') ?? [];

        $this->logger = $logger;
    }

    public function update()
    {
        $logger = $this->logger;
        $log = fn ($text) => $logger ? $logger($text) : info($text);

        $log(__('🔍 Checking for updates...'));
        $currentVersion = app(UpdateChecker::class)->getCurrentVersion();

        $response = Http::connectTimeout(5)->timeout(15)->get($this->url);

        if (! $response->ok()) {
            throw new Exception(__('Failed to fetch update log.'));
        }

        $latest = $response->json();
        $latestVersion = ltrim($latest['tag_name'], 'v');

        $log(__('📦 Current version: :version', ['version' => $currentVersion]));
        $log(__('📦 Latest version: :version', ['version' => $latestVersion]));

        if (version_compare($latestVersion, $currentVersion, '<=')) {
            $log(__('✅ You are already on the latest version.'));

            return;
        }
        $log(__('🚀 Updating from v:current to v:latest...', [
            'current' => $currentVersion,
            'latest' => $latestVersion,
        ]));

        $zipUrl = $latest['assets'][0]['browser_download_url'];
        $zipSize = $latest['assets'][0]['size'];
        $zipPath = storage_path('app/update.zip');
        $options = [
            'http' => [
                'header' => "User-Agent: LakasirAutoUpdater\r\n",
            ],
        ];

        $context = stream_context_create($options);

        $readStream = fopen($zipUrl, 'r', false, $context);
        if (! $readStream) {
            throw new Exception(__('Failed to open update ZIP stream.'));
        }

        $writeStream = fopen($zipPath, 'w');
        if (! $writeStream) {
            throw new Exception(__('Failed to create ZIP file.'));
        }

        $chunkSize = 1024 * 512; // 512 KB

        $progress = progress(
            label: __('📥 Downloading update...'),
            steps: $zipSize,
        );
        $progress->start();

        while (! feof($readStream)) {
            $buffer = fread($readStream, $chunkSize); // 512 KB chunks
            fwrite($writeStream, $buffer);
            $progress->advance(strlen($buffer));
        }
        fclose($readStream);
        fclose($writeStream);

        $progress->finish();

        $log(__('✅ Download completed.'));

        // The archive replaces every PHP file in the install, so it must be the
        // one we published. A digest from the release API is not enough on its
        // own (both travel the same channel), but it does stop a corrupted or
        // swapped asset served from the same endpoint.
        $expectedDigest = $latest['assets'][0]['digest'] ?? '';

        if (! $this->digestMatches($zipPath, (string) $expectedDigest)) {
            unlink($zipPath);

            throw new Exception(__('❌ The update archive does not match the published digest.'));
        }

        $zip = new ZipArchive;
        if ($zip->open($zipPath) === true) {
            $log(__('☕ Extracting downloaded files...'));
            $extractPath = storage_path('app/update/lakasir/');
            $zip->extractTo($extractPath);
            $zip->close();
        } else {
            throw new Exception(__('❌ Failed to extract zip.'));
        }

        $folders = glob(storage_path('app/update/*'), GLOB_ONLYDIR);
        $updateFolder = $folders[0] ?? null;

        if (! $updateFolder) {
            throw new Exception(__('❌ Update folder not found.'));
        }

        $exclude = ['.env', 'storage'];

        $this->copyFolder($updateFolder, base_path(), $exclude, $log);

        unlink($zipPath);
        $log(__('🗑️ Cleaning up...'));
        File::deleteDirectory(storage_path('app/update'));

        foreach ($this->artisanAfterUpdate as $key => $command) {
            $this->runArtisanCommands($key, $command);
        }

        foreach ($this->commandsAfterUpdate as $command) {
            $log(__('💻 Running command: :command', ['command' => $command]));
            exec($command);
        }

        file_put_contents(base_path('version.txt'), $latestVersion);

        $log(__('✅ Update to v:version completed.', ['version' => $latestVersion]));
        Cache::forget('update:progress');
    }

    private function digestMatches(string $path, string $digest): bool
    {
        if (preg_match('/^sha256:([a-f0-9]{64})$/i', $digest, $matches) !== 1) {
            return false;
        }

        return hash_equals(strtolower($matches[1]), hash_file('sha256', $path));
    }

    protected function copyFolder($from, $to, $exclude, $log)
    {
        $log(__('📦 Copying files...'));
        foreach (File::allFiles($from) as $file) {
            $relativePath = str_replace($from.'/', '', $file->getPathname());
            foreach ($exclude as $skip) {
                if (str_starts_with($relativePath, $skip)) {
                    continue 2;
                }
            }
            $destPath = $to.'/'.$relativePath;
            File::ensureDirectoryExists(dirname($destPath));
            File::copy($file->getPathname(), $destPath);
        }
    }

    public function backupApp()
    {
        $logger = $this->logger;
        $log = fn ($text) => $logger ? $logger($text) : info($text);
        $log(__('📦 Backing up app...'));
        $currentVersion = app(UpdateChecker::class)->getCurrentVersion();
        $path = storage_path('app/backups/app-backup-'.$currentVersion.'.zip');
        $backupDir = dirname($path);
        if (! file_exists($backupDir)) {
            mkdir($backupDir, 0777, true);
        }

        if (! file_exists($path)) {
            touch($path);
        }

        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new Exception(__('Could not create backup zip file.'));
        }

        $base = base_path();
        $exclude = ['vendor', 'node_modules', 'storage', '.git'];

        $files = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($base, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::SELF_FIRST
        );

        foreach ($files as $file) {
            $filePath = $file->getRealPath();
            $relativePath = str_replace($base.DIRECTORY_SEPARATOR, '', $filePath);

            if (collect($exclude)->contains(fn ($dir) => str_starts_with($relativePath, $dir))) {
                continue;
            }

            if ($file->isDir()) {
                $zip->addEmptyDir($relativePath);
            } else {
                $zip->addFile($filePath, $relativePath);
            }
        }

        $zip->close();
        $log(__('✅ App backed up successfully'));
    }

    public function restoreApp()
    {
        $backupDir = storage_path('app/backups');
        $files = File::files($backupDir);

        $latestBackup = collect($files)
            ->filter(fn ($file) => str_ends_with($file->getFilename(), '.zip'))
            ->sortByDesc(fn ($file) => $file->getMTime())
            ->first();

        if ($latestBackup) {
            $path = $latestBackup->getRealPath();
        } else {
            throw new Exception(__('No backup files found.'));
        }

        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            throw new Exception(__('Could not open backup zip file.'));
        }

        $zip->extractTo(base_path());
        $zip->close();

        foreach ($this->artisanAfterRestore as $key => $command) {
            $this->runArtisanCommands($key, $command);
        }

        File::delete($path);
    }

    private function runArtisanCommands(mixed $key, mixed $command)
    {
        $logger = $this->logger;
        $log = fn ($text) => $logger ? $logger($text) : info($text);
        if (is_int($key)) {
            $log(__('💻 Running artisan command: :command', ['command' => $command]));
            Artisan::call($command);
        }
        if (is_string($key)) {
            $log(__('💻 Running artisan command: :command', ['command' => $key]));
            Artisan::call($key, $command);
        }
    }
}
