<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\Test;

use App\Models\Personel;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PersonelEditTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate');
        Storage::fake('public');
    }

#[Test]
    public function tc_psn_003_mengedit_data_pengurus_berhasil()
    {
        $admin = User::factory()->create(['peran' => 'superadmin']);
        $this->actingAs($admin);

        $pengurus = Personel::create([
            'nia'          => 'PG-100',
            'nama'         => 'Budi Lama',
            'jabatan'      => 'Bendahara',
            'no_handphone' => '081111111111',
            'status'       => 'aktif',
            'peran'        => 'pengurus',
        ]);

        $fotoBaru = UploadedFile::fake()->image('pengurus_edit.jpg', 500, 500);

        $response = $this->put(route('superadmin.update-pengurus', $pengurus->id), [
            'nia'       => 'PG-100U',
            'nama'      => 'Budi Santoso Baru',
            'jabatan'   => 'Sekretaris Sanggar',
            'instagram' => '@budibaru',
            'no_hp'     => '081222333444',
            'status'    => 'nonaktif',
            'foto'      => [$fotoBaru],
        ]);

        $response->assertStatus(302);
        $response->assertRedirect(route('superadmin.kelola-profil'));

        $this->assertDatabaseHas('personel', [
            'id'           => $pengurus->id,
            'nia'          => 'PG-100U',
            'nama'         => 'Budi Santoso Baru',
            'jabatan'      => 'Sekretaris Sanggar',
            'no_handphone' => '081222333444',
            'status'       => 'nonaktif',
            'peran'        => 'pengurus',
        ]);
    }

#[Test]
    public function tc_psn_003_mengedit_data_pelatih_berhasil()
    {
        $admin = User::factory()->create(['peran' => 'superadmin']);
        $this->actingAs($admin);

        $pelatih = Personel::create([
            'nia'          => 'PL-100',
            'nama'         => 'Sari Lama',
            'jabatan'      => 'Pelatih Dasar',
            'no_handphone' => '081555555555',
            'status'       => 'aktif',
            'peran'        => 'pelatih',
        ]);

        $response = $this->put(route('superadmin.update-pelatih', $pelatih->id), [
            'nia'       => 'PL-100U',
            'nama'      => 'Sari Wulandari Baru',
            'jabatan'   => 'Pelatih Tari Utama',
            'instagram' => '@saribaru',
            'no_hp'     => '081666777888',
            'status'    => 'aktif',
        ]);

        $response->assertStatus(302);
        $response->assertRedirect(route('superadmin.kelola-profil'));

        $this->assertDatabaseHas('personel', [
            'id'           => $pelatih->id,
            'nia'          => 'PL-100U',
            'nama'         => 'Sari Wulandari Baru',
            'jabatan'      => 'Pelatih Tari Utama',
            'no_handphone' => '081666777888',
            'status'       => 'aktif',
            'peran'        => 'pelatih',
        ]);
    }
}