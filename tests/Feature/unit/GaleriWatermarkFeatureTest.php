<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\Test;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GaleriWatermarkFeatureTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Paksa jalankan migrasi ke database testing
        $this->artisan('migrate');

        // Siapkan folder dan file dummy watermark di public path jika belum ada
        $watermarkDir = public_path('img/watermark');
        if (!file_exists($watermarkDir)) {
            mkdir($watermarkDir, 0777, true);
        }
        
        $dummyWatermarkPath = $watermarkDir . '/logo-jeb.png';
        if (!file_exists($dummyWatermarkPath)) {
            $img = imagecreatetruecolor(100, 100);
            imagepng($img, $dummyWatermarkPath);
            imagedestroy($img);
        }
    }

#[Test]
    public function tc_gal_001_unggah_foto_baru_ke_galeri_dengan_opsi_watermark()
    {
        // Login sebagai superadmin
        $admin = User::factory()->create(['peran' => 'superadmin']);
        $this->actingAs($admin);

        // Buat file gambar tiruan untuk di-upload
        $file = UploadedFile::fake()->image('foto_tari.jpg', 800, 600);

        // Kirim request POST ke route store katalog/galeri
        $response = $this->post(route('superadmin.store-katalog'), [
            'nama_katalog' => 'Tari Gandrung Test',
            'kategori'     => 'katalog',
            'stok'         => 5,
            'deskripsi'    => 'Uji coba upload galeri dengan watermark.',
            'status'       => 'tersedia',
            'foto'         => [$file],
            'is_watermark' => 1,
        ]);

        // Pastikan proses berhasil dan melakukan redirect (status 302)
        $response->assertStatus(302);

        // Pastikan data masuk ke dalam database tabel 'galeri' dengan opsi watermark aktif
        $this->assertDatabaseHas('galeri', [
            'kategori'     => 'katalog',
            'is_watermark' => 1,
        ]);

        // Pastikan data galeri benar-benar tersimpan di database dan memiliki path file
        $galeri = \App\Models\Galeri::latest()->first();
        $this->assertNotNull($galeri);
        $this->assertNotEmpty($galeri->path);
    }
}