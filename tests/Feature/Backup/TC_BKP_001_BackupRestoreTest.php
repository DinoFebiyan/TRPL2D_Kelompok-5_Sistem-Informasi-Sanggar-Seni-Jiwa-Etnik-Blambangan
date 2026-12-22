<?php

namespace Tests\Feature\Backup;

use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;
use ZipArchive;

class TC_BKP_001_BackupRestoreTest extends TestCase
{
    private ?string $temporaryPath = null;

    private string $databaseFile = '';

    private string $connection = '';

    private mixed $originalDefaultConnection = null;

    private mixed $originalSqliteDatabase = null;

    private ?string $originalDatabasePath = null;

    private ?string $originalStoragePath = null;

    private mixed $originalPublicRoot = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->originalDefaultConnection = config('database.default');
        $this->originalSqliteDatabase = config('database.connections.sqlite.database');
        $this->originalDatabasePath = $this->app->databasePath();
        $this->originalStoragePath = $this->app->storagePath();
        $this->originalPublicRoot = config('filesystems.disks.public.root');

        $this->temporaryPath = sys_get_temp_dir().DIRECTORY_SEPARATOR.'jeb-backup-'.Str::uuid()->toString();
        $databaseDir = $this->temporaryPath.DIRECTORY_SEPARATOR.'database';
        $storageDir = $this->temporaryPath.DIRECTORY_SEPARATOR.'storage';
        $publicDir = $storageDir.DIRECTORY_SEPARATOR.'app'.DIRECTORY_SEPARATOR.'public';

        File::makeDirectory($databaseDir, 0755, true);
        File::makeDirectory(
            $storageDir.DIRECTORY_SEPARATOR.'app'.DIRECTORY_SEPARATOR.'backups',
            0755,
            true
        );
        File::makeDirectory($publicDir, 0755, true);

        // BUG-12: isolasi seluruh storage dan disk public agar backup/restore
        // tidak menyentuh file media milik aplikasi yang asli.
        $this->app->useStoragePath($storageDir);
        config()->set('filesystems.disks.public.root', $publicDir);
        Storage::forgetDisk('public');

        $this->connection = (string) config('database.default', 'sqlite');

        if ($this->connection === 'sqlite') {
            if (! extension_loaded('pdo_sqlite')) {
                $this->lewatiTestDenganPembersihan('Ekstensi pdo_sqlite tidak tersedia di lingkungan pengujian ini.');
            }

            // Arahkan database_path() ke folder sementara agar perintah
            // backup/restore tidak menyentuh database aplikasi yang asli.
            $this->app->useDatabasePath($databaseDir);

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

        $driver = config("database.connections.{$this->connection}.driver", $this->connection);

        if (in_array($driver, ['mysql', 'mariadb'], true) && ! extension_loaded('pdo_mysql')) {
            $this->lewatiTestDenganPembersihan('Ekstensi pdo_mysql tidak tersedia di lingkungan pengujian ini.');
        }

        try {
            // Untuk MySQL/MariaDB gunakan koneksi uji yang aktif dari konfigurasi.
            DB::purge($this->connection);
            DB::reconnect($this->connection);
            DB::connection($this->connection)->getPdo();
        } catch (\Throwable $e) {
            $this->lewatiTestDenganPembersihan('Koneksi database uji ['.$this->connection.'] tidak tersedia: '.$e->getMessage());
        }

        $this->artisan('migrate:fresh', [
            '--database' => $this->connection,
            '--force' => true,
        ])->assertExitCode(0);
    }

    protected function tearDown(): void
    {
        try {
            // BUG-12: bersihkan data hasil restore pada database uji non-SQLite
            // meskipun assertion gagal. Database SQLite memakai file sementara
            // yang dihapus bersama folder temporary.
            if ($this->app && $this->connection !== '' && ! in_array($this->connection, ['sqlite'], true)) {
                $this->bersihkanDatabaseUji();
            }
        } finally {
            $this->pulihkanLingkungan();

            // BUG-25: reset state statis agar test berikutnya tidak mewarisi
            // database/transaksi dari test backup/restore ini.
            RefreshDatabaseState::$migrated = false;
            RefreshDatabaseState::$inMemoryConnections = [];

            parent::tearDown();
        }
    }

    private function lewatiTestDenganPembersihan(string $pesan): void
    {
        $this->pulihkanLingkungan();
        $this->connection = '';
        $this->temporaryPath = null;
        $this->markTestSkipped($pesan);
    }

    private function bersihkanDatabaseUji(): void
    {
        DB::purge($this->connection);
        DB::reconnect($this->connection);

        $this->artisan('migrate:fresh', [
            '--database' => $this->connection,
            '--force' => true,
        ])->assertExitCode(0);
    }

    private function pulihkanLingkungan(): void
    {
        if ($this->app) {
            if ($this->connection !== '') {
                DB::disconnect($this->connection);
                DB::purge($this->connection);
            }

            if ($this->originalDefaultConnection !== null) {
                config()->set('database.default', $this->originalDefaultConnection);
            }

            if ($this->originalSqliteDatabase !== null) {
                config()->set('database.connections.sqlite.database', $this->originalSqliteDatabase);
            }

            if ($this->originalDatabasePath !== null) {
                $this->app->useDatabasePath($this->originalDatabasePath);
            }

            if ($this->originalStoragePath !== null) {
                $this->app->useStoragePath($this->originalStoragePath);
            }

            if ($this->originalPublicRoot !== null) {
                config()->set('filesystems.disks.public.root', $this->originalPublicRoot);
            }

            Storage::forgetDisk('public');
        }

        if ($this->temporaryPath !== null && File::isDirectory($this->temporaryPath)) {
            File::deleteDirectory($this->temporaryPath);
        }
    }

    public function test_bkp_001_backup_dan_restore_database(): void
    {
        $user = User::factory()->create();
        Event::factory()->count(2)->create(['user_id' => $user->id]);

        // Siapkan satu file media agar restore media juga teruji.
        $publicDir = (string) config('filesystems.disks.public.root');
        $this->assertNotSame('', $publicDir);
        $this->assertStringStartsWith($this->temporaryPath.DIRECTORY_SEPARATOR, $publicDir);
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

        $zip = new ZipArchive;
        $this->assertTrue($zip->open($latestBackup->getPathname()) === true);
        $databaseEntry = in_array($this->connection, ['mysql', 'mariadb'], true) ? 'database.sql' : 'database.sqlite';
        $this->assertNotFalse($zip->locateName($databaseEntry));
        $this->assertNotFalse($zip->locateName('storage/media-uji.txt'));
        $zip->close();

        $initialCount = Event::count();

        Event::query()->delete();

        $afterDeleteCount = Event::count();

        $this->assertLessThan(
            $initialCount,
            $afterDeleteCount,
            'Jumlah record tidak berkurang setelah penghapusan.'
        );

        // Ubah media setelah backup agar restore benar-benar diuji memulihkan
        // isi arsip dan mengganti media yang ada saat ini.
        File::delete($publicDir.'/media-uji.txt');
        File::put($publicDir.'/penanda-sementara.txt', 'harus hilang setelah restore');

        // Tutup koneksi aktif (SQLite maupun MySQL) sebelum perintah restore.
        $connection = $this->connection !== '' ? $this->connection : config('database.default');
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

        $this->assertTrue(User::whereKey($user->id)->exists());
        $this->assertFileExists($publicDir.'/media-uji.txt');
        $this->assertSame('konten-media-uji', File::get($publicDir.'/media-uji.txt'));
        $this->assertFileDoesNotExist($publicDir.'/penanda-sementara.txt');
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
