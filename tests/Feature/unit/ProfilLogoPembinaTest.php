<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\Test;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfilLogoPembinaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate');
        Storage::fake('public');
    }

#[Test]
    public function tc_prf_004_memperbarui_logo_dan_foto_pembina_tanpa_watermark()
    {
        // Login sebagai superadmin
        $admin = User::factory()->create(['peran' => 'superadmin']);
        $this->actingAs($admin);

        // Buat file gambar tiruan untuk logo dan foto pembina
        $fileLogo = UploadedFile::fake()->image('logo_baru.png', 300, 300);
        $filePembina = UploadedFile::fake()->image('pembina_baru.jpg', 400, 400);

        // Kirim request PUT/PATCH ke route update profil sanggar (ProfilController@update)
        // Sesuaikan nama route jika di web.php menggunakan penamaan lain (misal: 'superadmin.update-profil-sanggar')
        $response = $this->put(route('superadmin.update-profil'), [
            'deskripsi'        => 'Deskripsi sanggar seni JEB yang baru.',
            'visi'             => 'Visi sanggar seni.',
            'misi'             => 'Misi sanggar seni.',
            'sejarah'          => 'Sejarah berdirinya sanggar.',
            'sambutan_pembina' => 'Sambutan dari pembina sanggar.',
            'logo'             => $fileLogo,
            'foto_pembina'     => $filePembina,
        ]);

        // Pastikan request berhasil dan diredirect (status 302)
        $response->assertStatus(302);

        // Pastikan data logo dan foto pembina tersimpan dengan kategori yang benar & is_watermark false
        $this->assertDatabaseHas('galeri', [
            'kategori'     => 'logo',
            'is_watermark' => 0,
        ]);

        $this->assertDatabaseHas('galeri', [
            'kategori'     => 'pembina',
            'is_watermark' => 0,
        ]);
    }
}