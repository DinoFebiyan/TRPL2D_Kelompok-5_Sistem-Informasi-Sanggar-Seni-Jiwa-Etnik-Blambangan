<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use ZipArchive;

class DatabaseRestore extends Command
{
    protected $signature = 'db:restore {--file= : Nama file zip backup} {--force : Paksa tanpa konfirmasi}';

    protected $description = 'Restore database + media dari file .zip';

    public function handle()
    {
        $requestedFile = $this->option('file');
        if (! $requestedFile) {
            $this->error('File harus ditentukan.');

            return self::FAILURE;
        }

        $safeFilename = basename($requestedFile);
        $zipPath = storage_path("app/backups/{$safeFilename}");
        if (! File::exists($zipPath) || strtolower(pathinfo($zipPath, PATHINFO_EXTENSION)) !== 'zip') {
            $this->error('File zip tidak ditemukan.');

            return self::FAILURE;
        }

        if (! $this->option('force') && ! $this->confirm('Restore akan menimpa data saat ini. Lanjutkan?')) {
            return self::SUCCESS;
        }

        $connection = config('database.default');
        $isMysql = in_array($connection, ['mysql', 'mariadb'], true);
        $dbFile = $isMysql ? 'database.sql' : 'database.sqlite';

        $zip = new ZipArchive;
        if ($zip->open($zipPath) !== true) {
            $this->error('Gagal membuka zip.');

            return self::FAILURE;
        }
        $zipMasihTerbuka = true;

        if (! $this->zipBerisiDatabaseValid($zip, $dbFile)) {
            $zip->close();

            return self::FAILURE;
        }

        $tempDir = storage_path('app/restore-temp-'.uniqid());
        if (! File::makeDirectory($tempDir, 0755, true) && ! File::isDirectory($tempDir)) {
            $zip->close();
            $this->error('Gagal membuat folder sementara untuk restore.');

            return self::FAILURE;
        }

        try {
            if (! $zip->extractTo($tempDir)) {
                $this->error('Gagal mengekstrak file zip.');

                return self::FAILURE;
            }
            $zip->close();
            $zipMasihTerbuka = false;

            $dbSource = "{$tempDir}/{$dbFile}";
            if (! File::exists($dbSource)) {
                $this->error("File database ({$dbFile}) tidak ditemukan di dalam zip.");

                return self::FAILURE;
            }

            // 1. Restore DB. Media hanya disentuh setelah database berhasil dipulihkan.
            if (! $this->restoreDatabase($connection, $isMysql, $dbSource)) {
                return self::FAILURE;
            }

            // 2. Restore Media
            if (File::isDirectory("{$tempDir}/storage") && ! $this->restoreMedia("{$tempDir}/storage")) {
                return self::FAILURE;
            }

            $this->info('Restore berhasil.');

            return self::SUCCESS;
        } catch (\Throwable $e) {
            $this->error('Restore gagal: '.$e->getMessage());

            return self::FAILURE;
        } finally {
            if ($zipMasihTerbuka) {
                $zip->close();
            }
            if (File::isDirectory($tempDir)) {
                File::deleteDirectory($tempDir);
            }
        }
    }

    /**
     * Validasi isi zip sebelum menyentuh database atau media:
     * harus berisi file database yang sesuai dan tidak boleh ada path traversal.
     */
    private function zipBerisiDatabaseValid(ZipArchive $zip, string $dbFile): bool
    {
        $adaDatabase = false;

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if ($name === false) {
                continue;
            }

            $normalized = str_replace('\\', '/', $name);
            if (str_starts_with($normalized, '/') || preg_match('#(^|/)\.\.(/|$)#', $normalized)) {
                $this->error('Zip berisi path yang tidak valid.');

                return false;
            }

            if ($normalized === $dbFile) {
                $adaDatabase = true;
            }
        }

        if (! $adaDatabase) {
            $this->error("Zip tidak berisi file database ({$dbFile}).");

            return false;
        }

        return true;
    }

    private function restoreDatabase(string $connection, bool $isMysql, string $dbSource): bool
    {
        if ($isMysql) {
            $dbConfig = config("database.connections.{$connection}");
            $result = Process::env(['MYSQL_PWD' => $dbConfig['password'] ?? ''])
                ->input(File::get($dbSource))
                ->run([
                    'mysql', '-h', $dbConfig['host'] ?? '127.0.0.1', '-P', (string) ($dbConfig['port'] ?? 3306),
                    '-u', $dbConfig['username'], $dbConfig['database'],
                ]);

            if ($result->failed()) {
                $pesan = trim($result->errorOutput() ?: $result->output());
                $this->error('Restore database gagal.'.($pesan !== '' ? ' '.$pesan : ''));

                return false;
            }

            return true;
        }

        $target = config('database.connections.sqlite.database') ?: database_path('database.sqlite');
        $dir = dirname($target);
        if (! File::isDirectory($dir) && ! File::makeDirectory($dir, 0755, true) && ! File::isDirectory($dir)) {
            $this->error('Folder database SQLite tidak dapat dibuat.');

            return false;
        }

        $tmpTarget = $target.'.restore-'.uniqid();
        if (! @copy($dbSource, $tmpTarget)) {
            $this->error('Gagal menyalin file database SQLite.');

            return false;
        }

        if (! @rename($tmpTarget, $target)) {
            // Di sebagian sistem (mis. Windows) rename tidak boleh menimpa file yang ada.
            if (! (File::exists($target) && @unlink($target) && @rename($tmpTarget, $target))) {
                @unlink($tmpTarget);
                $this->error('Gagal mengganti file database SQLite.');

                return false;
            }
        }

        return true;
    }

    private function restoreMedia(string $sourceDir): bool
    {
        $publicPath = config('filesystems.disks.public.root') ?: storage_path('app/public');
        $induk = dirname($publicPath);
        if (! File::isDirectory($induk)) {
            File::makeDirectory($induk, 0755, true);
        }
        $staging = storage_path('app/restore-media-'.uniqid());
        $backup = storage_path('app/restore-media-backup-'.uniqid());

        if (! File::copyDirectory($sourceDir, $staging)) {
            $this->error('Gagal menyiapkan file media untuk restore.');
            if (File::isDirectory($staging)) {
                File::deleteDirectory($staging);
            }

            return false;
        }

        $hasBackup = false;
        if (File::isDirectory($publicPath)) {
            if (! File::moveDirectory($publicPath, $backup)) {
                if (File::isDirectory($staging)) {
                    File::deleteDirectory($staging);
                }
                $this->error('Gagal mencadangkan media lama.');

                return false;
            }
            $hasBackup = true;
        }

        if (! File::moveDirectory($staging, $publicPath)) {
            // Rollback media lama agar tidak hilang ketika restore media gagal.
            if ($hasBackup && File::isDirectory($backup)) {
                File::moveDirectory($backup, $publicPath);
            }
            if (File::isDirectory($staging)) {
                File::deleteDirectory($staging);
            }
            $this->error('Gagal memulihkan media.');

            return false;
        }

        if ($hasBackup && File::isDirectory($backup)) {
            File::deleteDirectory($backup);
        }

        return true;
    }
}
