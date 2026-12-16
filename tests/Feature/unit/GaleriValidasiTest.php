<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\Test;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GaleriValidasiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate');
        Storage::fake('public');
    }

#[Test]
    public function tc_gal_002_validasi_unggah_foto_gagal_jika_file_bukan_gambar_atau_kosong()
    {
        // Login sebagai admin
        $admin = User::factory()->create(['peran' => 'superadmin']);
        $this->actingAs($admin);

        // Simulasi upload file yang TIDAK valid (.txt)
        $fileInvalid = UploadedFile::fake()->create('dokumen_penting.txt', 100, 'text/plain');

        // Kirim request POST dengan melengkapi field 'stok' yang wajib diisi
        $response = $this->post(route('superadmin.store-katalog'), [
            'nama_katalog' => 'Gagal Test',
            'kategori'     => 'katalog',
            'stok'         => 10, // Ditambahkan karena wajib di-request
            'deskripsi'    => 'Uji coba validasi file.',
            'status'       => 'tersedia',
            'foto'         => [$fileInvalid],
            'is_watermark' => 0,
        ]);

        // Memastikan sistem menolak request pada field foto.0
        $response->assertSessionHasErrors(['foto.0']);
    }
}