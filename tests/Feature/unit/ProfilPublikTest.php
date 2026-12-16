<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\Test;

use App\Models\Personel;
use App\Models\ProfilSanggar;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfilPublikTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate');
    }

#[Test]
    public function tc_prf_003_halaman_profil_publik_menampilkan_profil_dan_personel_aktif()
    {
        ProfilSanggar::create([
            'deskripsi'        => 'Sanggar seni tradisional di Banyuwangi.',
            'visi'             => 'Melestarikan seni budaya Blambangan.',
            'misi'             => 'Membina generasi muda dalam seni tari.',
            'sejarah'          => 'Didirikan untuk menjaga warisan budaya lokal.',
            'sambutan_pembina' => 'Selamat datang di sanggar kami.',
        ]);

        Personel::create([
            'nia'          => 'PUB-001',
            'nama'         => 'Raden Wijaya Aktif',
            'jabatan'      => 'Ketua Sanggar',
            'no_handphone' => '081234567801',
            'status'       => 'aktif',
            'peran'        => 'pengurus',
        ]);

        Personel::create([
            'nia'          => 'PUB-002',
            'nama'         => 'Personel Nonaktif Uji',
            'jabatan'      => 'Pelatih Lama',
            'no_handphone' => '081234567802',
            'status'       => 'nonaktif',
            'peran'        => 'pelatih',
        ]);

        $response = $this->get(route('umum.profil'));

        $response->assertStatus(200);
        $response->assertSee('Sanggar seni tradisional di Banyuwangi.');
        $response->assertSee('Raden Wijaya Aktif');
        $response->assertDontSee('Personel Nonaktif Uji');
    }
}