<?php

namespace Tests\Feature\Umum;

use App\Models\Galeri;
use App\Models\ProfilSanggar;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * BUG-05: banner header harus tampil sebagai gambar nyata (bukan teks error)
 * dan bisa diatur dinamis lewat panel web.
 */
class TC_UMU_001_BannerHeaderDinamisTest extends TestCase
{
    use RefreshDatabase;

    public function test_publik_memakai_banner_default_tanpa_pesan_gagal_muat(): void
    {
        $rute = [
            'umum.berita',
            'umum.event',
            'umum.katalog',
            'umum.galeri',
            'umum.profil',
        ];

        foreach ($rute as $namaRute) {
            $response = $this->get(route($namaRute));

            $response->assertOk();
            $response->assertSee('banner_');
            $response->assertDontSee('Gagal Memuat');
            $response->assertDontSee('src=""');
        }
    }

    public function test_header_yang_ditambahkan_lewat_web_tampil_di_halaman_publik(): void
    {
        Storage::fake('public');

        $superadmin = User::factory()->create(['peran' => 'superadmin']);

        $this->actingAs($superadmin)
            ->put(route('superadmin.pengaturan-sistem.update'), [
                'header_files' => [UploadedFile::fake()->image('header-dinamis.jpg', 1200, 600)],
            ])
            ->assertRedirect(route('superadmin.pengaturan-sistem.index'));

        $header = Galeri::where('kategori', 'header')->firstOrFail();

        // Sumbernya harus ProfilSanggar, karena itulah yang dibaca halaman publik.
        $this->assertSame(ProfilSanggar::first()->id, $header->sumber_id);
        $this->assertTrue(Storage::disk('public')->exists($header->path));

        foreach (['umum.berita', 'umum.event', 'umum.katalog', 'umum.galeri', 'umum.profil'] as $namaRute) {
            $this->get(route($namaRute))
                ->assertOk()
                ->assertSee($header->path)
                ->assertDontSee('Gagal Memuat');
        }
    }
}
