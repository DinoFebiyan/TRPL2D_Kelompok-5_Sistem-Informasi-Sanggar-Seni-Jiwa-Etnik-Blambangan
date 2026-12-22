<?php

namespace Tests\Feature\Umum;

use App\Models\Berita;
use App\Models\Event;
use App\Models\Katalog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * BUG-11: sitemap hanya memuat URL berita yang berstatus tayang.
 * Detail berita non-tayang tetap 404, sedangkan URL event & katalog tetap valid.
 */
class TC_UMU_002_SitemapHanyaBeritaTayangTest extends TestCase
{
    use RefreshDatabase;

    public function test_umu_002_sitemap_hanya_memuat_berita_tayang(): void
    {
        $user = User::factory()->create();

        $beritaTayang = Berita::create([
            'judul' => 'Berita Tayang Sitemap',
            'isi_berita' => 'Isi berita yang dipublikasikan.',
            'jenis_berita' => 'Pengumuman',
            'status' => 'tayang',
            'user_id' => $user->id,
        ]);

        $beritaDraf = Berita::create([
            'judul' => 'Berita Draf Sitemap',
            'isi_berita' => 'Isi berita yang belum dipublikasikan.',
            'jenis_berita' => 'Pengumuman',
            'status' => 'tidak ditayangkan',
            'user_id' => $user->id,
        ]);

        $event = Event::create([
            'nama' => 'Event Sitemap',
            'deskripsi' => 'Deskripsi event.',
            'tanggal' => now()->addDays(3)->toDateString(),
            'jam' => '19:00',
            'lokasi' => 'Sanggar JEB',
            'kategori' => 'Pertunjukan',
            'status' => 'belum selesai',
            'user_id' => $user->id,
        ]);

        $katalog = Katalog::create([
            'nama_katalog' => 'Katalog Sitemap',
            'kategori' => 'Kostum',
            'stok' => 2,
            'deskripsi' => 'Deskripsi katalog.',
            'status' => 'tersedia',
            'user_id' => $user->id,
        ]);

        $response = $this->get('/sitemap.xml');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/xml');
        $response->assertSee(route('umum.berita-detail', $beritaTayang->id), false);
        $response->assertDontSee(route('umum.berita-detail', $beritaDraf->id), false);
        $response->assertSee(route('umum.event-detail', $event->id), false);
        $response->assertSee(route('umum.katalog-detail', $katalog->id), false);

        // Detail berita non-tayang tetap 404.
        $this->get(route('umum.berita-detail', $beritaDraf->id))->assertNotFound();

        // URL event & katalog di sitemap tetap valid diakses.
        $this->get(route('umum.event-detail', $event->id))->assertOk();
        $this->get(route('umum.katalog-detail', $katalog->id))->assertOk();
    }

    /**
     * BUG-11 (regression): URL sitemap mengikuti perubahan status berita
     * setelah diterbitkan, tanpa mengganggu URL event dan katalog.
     */
    public function test_umu_002_url_sitemap_mengikuti_perubahan_status_berita(): void
    {
        $user = User::factory()->create();

        $berita = Berita::create([
            'judul' => 'Berita Toggle Status Sitemap',
            'isi_berita' => 'Isi berita yang statusnya akan diubah.',
            'jenis_berita' => 'Pengumuman',
            'status' => 'tidak ditayangkan',
            'user_id' => $user->id,
        ]);

        $event = Event::create([
            'nama' => 'Event Toggle Status Sitemap',
            'deskripsi' => 'Deskripsi event.',
            'tanggal' => now()->addDays(3)->toDateString(),
            'jam' => '19:00',
            'lokasi' => 'Sanggar JEB',
            'kategori' => 'Pertunjukan',
            'status' => 'belum selesai',
            'user_id' => $user->id,
        ]);

        $katalog = Katalog::create([
            'nama_katalog' => 'Katalog Toggle Status Sitemap',
            'kategori' => 'Kostum',
            'stok' => 2,
            'deskripsi' => 'Deskripsi katalog.',
            'status' => 'tersedia',
            'user_id' => $user->id,
        ]);

        $urlBerita = route('umum.berita-detail', $berita->id);

        // Belum tayang: URL tidak ada di sitemap dan detail 404.
        $this->get('/sitemap.xml')->assertOk()->assertDontSee($urlBerita, false);
        $this->get($urlBerita)->assertNotFound();

        // Tayangkan: URL muncul di sitemap dan detail 200.
        $berita->update(['status' => 'tayang']);
        $this->get('/sitemap.xml')->assertOk()->assertSee($urlBerita, false);
        $this->get($urlBerita)->assertOk();

        // Sembunyikan kembali: URL hilang dari sitemap dan detail 404.
        $berita->update(['status' => 'tidak ditayangkan']);
        $this->get('/sitemap.xml')->assertOk()->assertDontSee($urlBerita, false);
        $this->get($urlBerita)->assertNotFound();

        // URL event & katalog tetap ada di sitemap dan valid diakses.
        $sitemap = $this->get('/sitemap.xml')->assertOk();
        $sitemap->assertSee(route('umum.event-detail', $event->id), false);
        $sitemap->assertSee(route('umum.katalog-detail', $katalog->id), false);
        $this->get(route('umum.event-detail', $event->id))->assertOk();
        $this->get(route('umum.katalog-detail', $katalog->id))->assertOk();
    }
}
