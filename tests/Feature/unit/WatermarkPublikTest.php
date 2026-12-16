<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\Test;

use App\Models\Galeri;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class WatermarkPublikTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate');
        Storage::fake('public');
    }

#[Test]
    public function tc_wm_003_watermark_terlihat_pada_foto_di_halaman_publik()
    {
        $pathWatermark = 'galeri/foto_berwatermark_test.jpg';
        Storage::disk('public')->put($pathWatermark, 'konten gambar dummy');

        Galeri::create([
            'sumber_id'    => 1,
            'path'         => $pathWatermark,
            'nama_file'    => 'foto_berwatermark_test.jpg',
            'kategori'     => 'galeri',
            'is_watermark' => true,
        ]);

        $response = $this->get(route('umum.galeri'));

        $response->assertStatus(200);
        $response->assertSee('foto_berwatermark_test.jpg');
    }
}