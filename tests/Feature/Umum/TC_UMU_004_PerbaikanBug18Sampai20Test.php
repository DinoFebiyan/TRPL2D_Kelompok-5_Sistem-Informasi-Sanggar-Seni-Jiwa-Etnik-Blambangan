<?php

namespace Tests\Feature\Umum;

use App\Models\Katalog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * BUG-18, BUG-19, BUG-20: retesting & regression testing filter yang
 * dibatalkan, reset pilihan tanggal, dan pencarian literal % / _.
 */
class TC_UMU_004_PerbaikanBug18Sampai20Test extends TestCase
{
    use RefreshDatabase;

    private function buatKatalog(User $user, string $nama, string $kategori = 'Kostum', string $deskripsi = 'Deskripsi item uji.'): Katalog
    {
        return Katalog::create([
            'nama_katalog' => $nama,
            'kategori' => $kategori,
            'deskripsi' => $deskripsi,
            'stok' => 5,
            'status' => 'tersedia',
            'user_id' => $user->id,
        ]);
    }

    public function test_bug_18_snapshot_dan_pemulihan_pilihan_filter_di_semua_halaman_publik(): void
    {
        foreach (['katalog', 'event', 'berita', 'galeri', 'profil'] as $halaman) {
            $html = $this->get('/'.($halaman === 'profil' ? 'profil-sanggar' : $halaman))->assertOk()->getContent();

            $this->assertStringContainsString('filterSnapshot', $html, "Snapshot modal filter tidak ada di /{$halaman}");
            $this->assertStringContainsString('filterSnapshot = Array.from', $html, "Snapshot saat membuka modal tidak ada di /{$halaman}");
            $this->assertStringContainsString('c.checked = filterSnapshot[i]', $html, "Pemulihan saat Batal tidak ada di /{$halaman}");
            $this->assertStringContainsString('syncCardVisual(c)', $html, "Sinkronisasi tampilan kartu tidak ada di /{$halaman}");
        }
    }

    public function test_bug_19_reset_pilihan_tanggal_mempertahankan_pencarian_dan_status(): void
    {
        $html = $this->get('/event?search=Pentas&status%5B%5D=selesai')->assertOk()->getContent();

        $this->assertMatchesRegularExpression(
            '/<a href="([^"]*)"[^>]*>Reset Pilihan Tanggal<\/a>/',
            $html,
            'Tautan Reset Pilihan Tanggal tidak ditemukan'
        );
        preg_match('/<a href="([^"]*)"[^>]*>Reset Pilihan Tanggal<\/a>/', $html, $cocok);
        $urlReset = html_entity_decode($cocok[1], ENT_QUOTES, 'UTF-8');

        $this->assertStringContainsString('search=Pentas', $urlReset);
        $this->assertStringContainsString('status%5B0%5D=selesai', $urlReset);
        $this->assertStringNotContainsString('tanggal', $urlReset);

        $this->get($urlReset)->assertOk();
    }

    public function test_bug_20_pencarian_persen_dan_garis_bawah_bersifat_literal(): void
    {
        $user = User::factory()->create();
        $diskon = $this->buatKatalog($user, 'Diskon 25%');
        $tari = $this->buatKatalog($user, 'Tari Gandrung');
        $kostumSepuluh = $this->buatKatalog($user, 'Kostum Tari 10', 'Properti');

        $persen = $this->get('/katalog?search=%25')->assertOk();
        $this->assertSame(1, $persen->viewData('katalogs')->total());
        $this->assertTrue($persen->viewData('katalogs')->contains('id', $diskon->id));

        $garisBawah = $this->get('/katalog?search=_')->assertOk();
        $this->assertSame(0, $garisBawah->viewData('katalogs')->total());

        // Regression BUG-20:garis bawah tetap bisa dicari secara literal
        $tariA = $this->buatKatalog($user, 'Tari_A');
        $tariBA = $this->buatKatalog($user, 'TariBA');

        $garisBawahSetelah = $this->get('/katalog?search=_')->assertOk();
        $this->assertSame(1, $garisBawahSetelah->viewData('katalogs')->total());
        $this->assertTrue($garisBawahSetelah->viewData('katalogs')->contains('id', $tariA->id));

        // Regression BUG-17 & pencarian biasa/filter kategori tetap berfungsi
        $nol = $this->get('/katalog?search=0')->assertOk();
        $this->assertSame(1, $nol->viewData('katalogs')->total());
        $this->assertTrue($nol->viewData('katalogs')->contains('id', $kostumSepuluh->id));

        $teksBiasa = $this->get('/katalog?search=Gandrung')->assertOk();
        $this->assertSame(1, $teksBiasa->viewData('katalogs')->total());
        $this->assertTrue($teksBiasa->viewData('katalogs')->contains('id', $tari->id));

        $kategori = $this->get('/katalog?kategori%5B%5D=Properti')->assertOk();
        $this->assertSame(1, $kategori->viewData('katalogs')->total());
        $this->assertTrue($kategori->viewData('katalogs')->contains('id', $kostumSepuluh->id));
    }
}
