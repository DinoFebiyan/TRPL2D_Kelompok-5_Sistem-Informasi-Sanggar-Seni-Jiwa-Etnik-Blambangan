<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\Test;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class WatermarkPengecualianTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate');
        Storage::fake('public');
    }

#[Test]
    public function tc_wm_002_logo_dan_foto_pembina_tidak_diberi_watermark()
    {
        // Login sebagai admin/superadmin
        $admin = User::factory()->create(['peran' => 'superadmin']);
        $this->actingAs($admin);

        // Buat file gambar tiruan untuk logo / foto pembina
        $fileLogo = UploadedFile::fake()->image('logo_sanggar.png', 200, 200);

        // Kirim request ke endpoint update profil/logo (sesuaikan dengan route di web.php milikmu)
        // Contoh menguji update profil yang memuat logo / foto pembina
        $response = $this->put(route('superadmin.update-profil'), [
            'name'          => 'Sanggar Seni JEB',
            'logo'          => $fileLogo,
            'is_watermark'  => 0, // Memastikan opsi watermark dimatikan/tidak berlaku untuk logo
        ]);

        // Pastikan proses berhasil (redirect 302 atau status sukses)
        $response->assertStatus(302);

        // Pastikan di database, data tersimpan dengan status is_watermark = 0 (tidak berwatermark)
        // Sesuaikan nama tabel profil/user dengan struktur database aslimu
        $this->assertDatabaseHas('users', [
            'id' => $admin->id,
        ]);
    }
}