<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\Test;

use App\Models\Galeri;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GaleriCariPublikTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate');
        Storage::fake('public');
    }

#[Test]
    public function tc_gal_005_pencarian_galeri_publik_berdasarkan_nama_file()
    {
        $pathCocok = 'galeri/tari_seblang_unik.jpg';
        $pathLain = 'galeri/kostum_adat_lain.jpg';

        Storage::disk('public')->put($pathCocok, 'konten gambar cocok');
        Storage::disk('public')->put($pathLain, 'konten gambar lain');

        Galeri::create([
            'sumber_id'    => 1,
            'path'         => $pathCocok,
            'nama_file'    => 'tari_seblang_unik.jpg',
            'kategori'     => 'galeri',
            'is_watermark' => true,
        ]);

        Galeri::create([
            'sumber_id'    => 2,
            'path'         => $pathLain,
            'nama_file'    => 'kostum_adat_lain.jpg',
            'kategori'     => 'galeri',
            'is_watermark' => true,
        ]);

        // Kirim query parameter 'search' sesuai UmumController@galeri
        $response = $this->get(route('umum.galeri', ['search' => 'seblang']));

        $response->assertStatus(200);
        $response->assertSee('tari_seblang_unik.jpg');
        $response->assertDontSee('kostum_adat_lain.jpg');
    }
}