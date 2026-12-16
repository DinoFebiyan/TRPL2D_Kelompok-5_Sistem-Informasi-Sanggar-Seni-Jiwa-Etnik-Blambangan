<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\Test;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfilHeaderWatermarkTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate');
        Storage::fake('public');

        // Siapkan folder dan file dummy watermark di public path jika dibutuhkan oleh proses watermark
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
    public function tc_prf_005_memperbarui_foto_header_slideshow_berwatermark()
    {
        // Login sebagai superadmin
        $admin = User::factory()->create(['peran' => 'superadmin']);
        $this->actingAs($admin);

        // Buat file gambar tiruan untuk header files
        $fileHeader = UploadedFile::fake()->image('header_slide1.jpg', 1200, 600);

        // Kirim request PUT ke route update profil dengan menyertakan header_files dan opsi watermark
        $response = $this->put(route('superadmin.update-profil'), [
            'deskripsi'        => 'Deskripsi profil untuk uji header.',
            'visi'             => 'Visi profil.',
            'misi'             => 'Misi profil.',
            'sejarah'          => 'Sejarah profil.',
            'sambutan_pembina' => 'Sambutan pembina.',
            'header_files'     => [$fileHeader],
            'is_watermark'     => 1, // Mengaktifkan opsi watermark untuk header
        ]);

        // Pastikan request berhasil dan diredirect (status 302)
        $response->assertStatus(302);

        // Pastikan data header masuk ke database galeri dengan kategori 'header'
        $this->assertDatabaseHas('galeri', [
            'kategori' => 'header',
        ]);
    }
}