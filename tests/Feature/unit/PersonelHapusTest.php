<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\Test;

use App\Models\Galeri;
use App\Models\Personel;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PersonelHapusTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate');
        Storage::fake('public');
    }

#[Test]
    public function tc_psn_004_menghapus_data_pengurus_berhasil()
    {
        $admin = User::factory()->create(['peran' => 'superadmin']);
        $this->actingAs($admin);

        $pathFoto = 'personel/hapus_pengurus.jpg';
        Storage::disk('public')->put($pathFoto, 'konten foto pengurus');

        $pengurus = Personel::create([
            'nia'          => 'PG-DEL-1',
            'nama'         => 'Pengurus Akan Dihapus',
            'jabatan'      => 'Bendahara',
            'no_handphone' => '081234560001',
            'status'       => 'aktif',
            'peran'        => 'pengurus',
        ]);

        Galeri::create([
            'sumber_id'    => $pengurus->id,
            'path'         => $pathFoto,
            'nama_file'    => 'hapus_pengurus.jpg',
            'kategori'     => 'profil',
            'is_watermark' => false,
        ]);

        $response = $this->delete(route('superadmin.hapus-pengurus', $pengurus->id));

        $response->assertStatus(302);
        $response->assertRedirect(route('superadmin.kelola-profil'));

        $this->assertDatabaseMissing('personel', [
            'id' => $pengurus->id,
        ]);
    }

#[Test]
    public function tc_psn_004_menghapus_data_pelatih_berhasil()
    {
        $admin = User::factory()->create(['peran' => 'superadmin']);
        $this->actingAs($admin);

        $pelatih = Personel::create([
            'nia'          => 'PL-DEL-1',
            'nama'         => 'Pelatih Akan Dihapus',
            'jabatan'      => 'Pelatih Tari',
            'no_handphone' => '081234560002',
            'status'       => 'aktif',
            'peran'        => 'pelatih',
        ]);

        $response = $this->delete(route('superadmin.hapus-pelatih', $pelatih->id));

        $response->assertStatus(302);
        $response->assertRedirect(route('superadmin.kelola-profil'));

        $this->assertDatabaseMissing('personel', [
            'id' => $pelatih->id,
        ]);
    }
}