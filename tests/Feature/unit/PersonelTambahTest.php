<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\Test;

use App\Models\Personel;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PersonelTambahTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate');
        Storage::fake('public');
    }

#[Test]
    public function tc_psn_001_menambah_data_pengurus_berhasil()
    {
        $admin = User::factory()->create(['peran' => 'superadmin']);
        $this->actingAs($admin);

        $fotoPengurus = UploadedFile::fake()->image('pengurus_test.jpg', 500, 500);

        // Sesuaikan nama route jika di routes/web.php menggunakan penamaan lain
        $response = $this->post(route('superadmin.store-pengurus'), [
            'nia'       => 'PG-001',
            'nama'      => 'Budi Santoso',
            'jabatan'   => 'Sekretaris Sanggar',
            'instagram' => '@budisantoso',
            'no_hp'     => '081234567890',
            'status'    => 'aktif',
            'foto'      => [$fotoPengurus],
        ]);

        $response->assertStatus(302);
        $response->assertRedirect(route('superadmin.kelola-profil'));

        $this->assertDatabaseHas('personel', [
            'nia'          => 'PG-001',
            'nama'         => 'Budi Santoso',
            'jabatan'      => 'Sekretaris Sanggar',
            'no_handphone' => '081234567890',
            'status'       => 'aktif',
            'peran'        => 'pengurus',
        ]);

        $personel = Personel::where('nama', 'Budi Santoso')->first();
        $this->assertNotNull($personel);

        $this->assertDatabaseHas('galeri', [
            'sumber_id'    => $personel->id,
            'kategori'     => 'profil',
            'is_watermark' => 0,
        ]);
    }

#[Test]
    public function tc_psn_001_menambah_data_pelatih_berhasil()
    {
        $admin = User::factory()->create(['peran' => 'superadmin']);
        $this->actingAs($admin);

        $fotoPelatih = UploadedFile::fake()->image('pelatih_test.png', 500, 500);

        // Sesuaikan nama route jika di routes/web.php menggunakan penamaan lain
        $response = $this->post(route('superadmin.store-pelatih'), [
            'nia'       => 'PL-001',
            'nama'      => 'Sari Wulandari',
            'jabatan'   => 'Pelatih Tari Tradisional',
            'instagram' => '@sariwulandari',
            'no_hp'     => '081987654321',
            'status'    => 'aktif',
            'foto'      => [$fotoPelatih],
        ]);

        $response->assertStatus(302);
        $response->assertRedirect(route('superadmin.kelola-profil'));

        $this->assertDatabaseHas('personel', [
            'nia'          => 'PL-001',
            'nama'         => 'Sari Wulandari',
            'jabatan'      => 'Pelatih Tari Tradisional',
            'no_handphone' => '081987654321',
            'status'       => 'aktif',
            'peran'        => 'pelatih',
        ]);

        $personel = Personel::where('nama', 'Sari Wulandari')->first();
        $this->assertNotNull($personel);

        $this->assertDatabaseHas('galeri', [
            'sumber_id'    => $personel->id,
            'kategori'     => 'profil',
            'is_watermark' => 0,
        ]);
    }
}