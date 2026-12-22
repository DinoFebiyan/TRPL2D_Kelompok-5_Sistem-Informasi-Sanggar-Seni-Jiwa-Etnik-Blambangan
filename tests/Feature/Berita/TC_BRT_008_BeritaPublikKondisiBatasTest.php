<?php

namespace Tests\Feature\Berita;

use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use Tests\BeritaTestCase;

/**
 * TC-BRT-008 (Feature, Sedang) - Halaman berita publik pada kondisi batas:
 * data kosong, filter tanpa hasil, dan kegagalan koneksi database.
 */
class TC_BRT_008_BeritaPublikKondisiBatasTest extends BeritaTestCase
{
    private string $defaultConnection = '';

    protected function tearDown(): void
    {
        // Jaga-jaga bila finally tidak tercapai: selalu kembalikan koneksi.
        if (config('database.default') === 'mati') {
            $this->hidupkanDatabase();
        }

        parent::tearDown();
    }

    private function matikanDatabase(): void
    {
        $this->defaultConnection = (string) config('database.default');
        $config = config("database.connections.{$this->defaultConnection}", []);
        $driver = $config['driver'] ?? $this->defaultConnection;

        $broken = array_merge($config, [
            'driver' => $driver,
        ]);

        if ($driver === 'sqlite') {
            $broken['database'] = '/tidak/ada/mati.sqlite';
            $broken['foreign_key_constraints'] = false;
        } elseif (in_array($driver, ['mysql', 'mariadb'], true)) {
            $broken['host'] = '127.0.0.1';
            $broken['port'] = 65530;
            $broken['database'] = 'database_tidak_ada';
            $broken['username'] = 'user_tidak_ada';
            $broken['password'] = 'password_tidak_valid';
        } else {
            $broken['host'] = '127.0.0.1';
            $broken['port'] = 65530;
            $broken['database'] = 'database_tidak_ada';
        }

        config(['database.connections.mati' => $broken]);
        config(['database.default' => 'mati']);
        DB::setDefaultConnection('mati');
        DB::purge('mati');
    }

    private function hidupkanDatabase(): void
    {
        $default = $this->defaultConnection !== '' ? $this->defaultConnection : (string) config('database.default', 'sqlite');
        config(['database.default' => $default]);
        DB::setDefaultConnection($default);
        DB::disconnect('mati');
        DB::purge('mati');
    }

    // --- Kondisi 1: tabel berita kosong -----------------------------------

    public function test_brt_008_langkah1_tabel_kosong_halaman_tetap_tampil(): void
    {
        $res = $this->get(route('umum.berita'))->assertOk();

        $this->assertSame(0, $res->viewData('beritas')->total());
        $res->assertSee('Menampilkan 0 berita');
    }

    // --- Kondisi 2: filter jenis tanpa hasil -------------------------------

    public function test_brt_008_langkah2_filter_tanpa_berita_daftar_kosong(): void
    {
        $this->buatBerita(['judul' => 'Hanya Prestasi', 'jenis_berita' => 'Prestasi', 'status' => 'tayang']);

        $res = $this->get(route('umum.berita', ['kategori' => ['Kolaborasi']]))->assertOk();

        $this->assertSame(0, $res->viewData('beritas')->total());
        $res->assertDontSee('Hanya Prestasi');
    }

    #[Group('selisih-spesifikasi')]
    public function test_brt_008_pesan_kosong_sesuai_test_case(): void
    {
        // View saat ini: "Belum ada data berita atau artikel yang sesuai dengan kriteria pencarian Anda."
        $this->get(route('umum.berita'))->assertSee('Belum ada berita tersedia');

        $this->buatBerita(['jenis_berita' => 'Prestasi', 'status' => 'tayang']);
        $this->get(route('umum.berita', ['kategori' => ['Kolaborasi']]))->assertSee('Belum ada berita tersedia');
    }

    // --- Kondisi 3: database tidak dapat diakses --------------------------

    // BUG-26: dijalankan di proses terpisah agar perubahan koneksi database
    // global tidak membocorkan state ke test lain dalam suite yang sama.
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    #[Group('selisih-spesifikasi')]
    public function test_brt_008_langkah3_database_mati_pesan_ramah(): void
    {
        $this->matikanDatabase();

        try {
            $res = $this->get(route('umum.berita'));
        } finally {
            $this->hidupkanDatabase();
        }

        $res->assertSee('Terjadi kesalahan sistem, silakan coba lagi nanti');
        $res->assertDontSee('QueryException');
        $res->assertDontSee('Stack trace');
        $this->assertNotSame(500, $res->getStatusCode(), 'TC: tanpa error 500 mentah.');
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function test_brt_008_langkah4_halaman_kembali_normal(): void
    {
        $this->buatBerita(['judul' => 'Berita Pulih', 'status' => 'tayang']);

        $this->matikanDatabase();
        try {
            $this->get(route('umum.berita'));
        } finally {
            $this->hidupkanDatabase();
        }

        $res = $this->get(route('umum.berita'))->assertOk();
        $this->assertSame(['Berita Pulih'], $res->viewData('beritas')->pluck('judul')->all());
    }
}
