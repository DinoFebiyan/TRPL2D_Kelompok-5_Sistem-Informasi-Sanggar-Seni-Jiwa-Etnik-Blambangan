<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\Test;

use App\Models\Galeri;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GaleriPublikTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate');
        Storage::fake('public');
    }

#[Test]
    public function tc_gal_003_halaman_galeri_publik_menampilkan_foto_galeri()
    {
        $pathFoto = 'galeri/tari_gandrung_publik.jpg';
        Storage::disk('public')->put($pathFoto, 'konten gambar dummy');

        Galeri::create([
            'sumber_id'    => 1,
            'path'         => $pathFoto,
            'nama_file'    => 'tari_gandrung_publik.jpg',
            'kategori'     => 'galeri',
            'is_watermark' => false,
        ]);

        $response = $this->get(route('umum.galeri'));

        $response->assertStatus(200);
        $response->assertSee('tari_gandrung_publik.jpg');
    }
}