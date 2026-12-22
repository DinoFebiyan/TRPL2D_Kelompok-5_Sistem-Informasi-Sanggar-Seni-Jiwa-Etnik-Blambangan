<?php

namespace Tests\Feature\Backup;

use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Tests\TestCase;
use ZipArchive;

class TC_BKP_001_BackupRestoreTest extends TestCase
{
    private string $temporaryPath;

    private string $databaseFile = '';

    protected function setUp(): void
    {
        parent::setUp();

        $this->temporaryPath = sys_get_temp_dir().DIRECTORY_SEPARATOR.'jeb-backup-'.Str::uuid()->toString();

        File::makeDirectory($this->temporaryPath.DIRECTORY_SEPARATOR.'database', 0755, true);
        File::makeDirectory(
            $this->temporaryPath.DIRECTORY_SEPARATOR.'storage'.DIRECTORY_SEPARATOR.'app'.DIRECTORY_SEPARATOR.'backups',
            0755,
            true
        );

        // Arahkan storage_path() ke folder sementara agar file cadangan tidak
        // tercampur dengan file aplikasi yang asli.
        $this->app->useStoragePath($this->temporaryPath.DIRECTORY_SEPARATOR.'storage');

        $connection = config('database.default', 'sqlite');

        if (in_array($connection, ['sqlite'], true)) {
            if (! extension_loaded('pdo_sqlite')) {
                $this->markTestSkipped('Ekstensi pdo_sqlite tidak tersedia di lingkungan pengujian ini.');
            }

            // Arahkan database_path() ke folder sementara agar perintah
            // backup/restore tidak menyentuh database aplikasi yang asli.
            $this->app->useDatabasePath($this->temporaryPath.DIRECTORY_SEPARATOR.'database');

            $this->databaseFile = database_path('database.sqlite');
            File::put($this->databaseFile, '');

            config()->set('database.connections.sqlite.database', $this->databaseFile);

            DB::purge('sqlite');
            DB::reconnect('sqlite');

            $this->artisan('migrate:fresh', [
                '--database' => 'sqlite',
                '--force' => true,
                '--path' => 'database/migrations',
            ])->assertExitCode(0);

            return;
        }

        $driver = config("database.connections.{$connection}.driver", $connection);

        if (in_array($driver, ['mysql', 'mariadb'], true) && ! extension_loaded('pdo_mysql')) {
            $this->markTestSkipped('Ekstensi pdo_mysql tidak tersedia di lingkungan pengujian ini.');
        }

        try {
            // Untuk MySQL/MariaDB gunakan koneksi uji yang aktif dari konfigurasi.
            DB::purge($connection);
            DB::reconnect($connection);
            DB::connection($connection)->getPdo();
        } catch (\Throwable $e) {
            $this->markTestSkipped('Koneksi database uji ['.$connection.'] tidak tersedia: '.$e->getMessage());
        }

        $this->artisan('migrate:fresh', [
            '--database' => $connection,
            '--force' => true,
        ])->assertExitCode(0);
    }

    protected function tearDown(): void
    {
        // BUG-25: test ini menjalankan migrate:fresh + restore di luar
        // transaksi RefreshDatabase. Reset state statis agar test berikutnya
        // tidak mewarisi data hasil restore.
        RefreshDatabaseState::$migrated = false;

        $connection = config('database.default', 'sqlite');

        if (in_array($connection, ['sqlite'], true) && extension_loaded('pdo_sqlite')) {
            DB::disconnect('sqlite');
            DB::purge('sqlite');
        }

        if (isset($this->temporaryPath) && File::isDirectory($this->temporaryPath)) {
            File::deleteDirectory($this->temporaryPath);
        }

        parent::tearDown();
    }

    public function test_bkp_001_backup_dan_restore_database(): void
    {
        $user = User::factory()->create();
        Event::factory()->count(2)->create(['user_id' => $user->id]);

        // Siapkan satu file media agar restore media juga teruji.
        $publicDir = storage_path('app/public');
        File::ensureDirectoryExists($publicDir);
        File::put($publicDir.'/media-uji.txt', 'konten-media-uji');

        $this->artisan('db:backup')
            ->assertExitCode(0);

        $backupDir = storage_path('app/backups');

        $backupFiles = collect(File::files($backupDir))
            ->filter(fn ($file) => $file->getExtension() === 'zip')
            ->sortBy(fn ($file) => $file->getFilename())
            ->values();

        $this->assertCount(
            1,
            $backupFiles,
            'Berkas cadangan gagal dibuat.'
        );

        $latestBackup = $backupFiles->last();

        $this->assertGreaterThan(
            0,
            File::size($latestBackup->getPathname()),
            'Ukuran berkas backup harus lebih dari 0.'
        );

        $initialCount = Event::count();

        Event::query()->delete();

        $afterDeleteCount = Event::count();

        $this->assertLessThan(
            $initialCount,
            $afterDeleteCount,
            'Jumlah record tidak berkurang setelah penghapusan.'
        );

        // Tutup koneksi agar berkas SQLite bisa ditimpa oleh perintah restore.
        $connection = config('database.default', 'sqlite');
        DB::disconnect($connection);
        DB::purge($connection);

        $this->artisan('db:restore', [
            '--file' => $latestBackup->getFilename(),
            '--force' => true,
        ])->assertExitCode(0);

        DB::reconnect($connection);

        $restoredCount = Event::count();
        $this->assertSame(
            $initialCount,
            $restoredCount,
            'Jumlah record setelah restore tidak sesuai.'
        );

        $this->assertFileExists($publicDir.'/media-uji.txt');
        $this->assertSame('konten-media-uji', File::get($publicDir.'/media-uji.txt'));
    }

    public function test_bkp_002_restore_menolak_zip_tanpa_database_dan_tidak_menghapus_media(): void
    {
        $publicDir = storage_path('app/public');
        File::ensureDirectoryExists($publicDir);
        File::put($publicDir.'/penanda.txt', 'jangan-dihapus');

        $zipPath = storage_path('app/backups/backup-tanpa-database.zip');
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true);
        $zip->addFromString('catatan.txt', 'tidak ada file database');
        $zip->close();

        $this->artisan('db:restore', [
            '--file' => 'backup-tanpa-database.zip',
            '--force' => true,
        ])
            ->expectsOutputToContain('tidak berisi file database')
            ->assertExitCode(1);

        $this->assertFileExists($publicDir.'/penanda.txt');
    }

    public function test_bkp_003_restore_menolak_file_zip_rusak(): void
    {
        $zipPath = storage_path('app/backups/backup-rusak.zip');
        File::put($zipPath, 'ini bukan file zip');

        $this->artisan('db:restore', [
            '--file' => 'backup-rusak.zip',
            '--force' => true,
        ])
            ->expectsOutputToContain('Gagal membuka zip')
            ->assertExitCode(1);
    }
}
