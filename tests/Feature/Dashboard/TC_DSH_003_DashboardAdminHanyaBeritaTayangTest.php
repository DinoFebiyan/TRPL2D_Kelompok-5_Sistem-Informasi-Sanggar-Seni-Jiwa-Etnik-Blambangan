<?php

namespace Tests\Feature\Dashboard;

use App\Models\Berita;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * BUG-16: dashboard admin hanya menghitung dan menampilkan berita tayang.
 */
class TC_DSH_003_DashboardAdminHanyaBeritaTayangTest extends TestCase
{
    use RefreshDatabase;

    public function test_dsh_003_total_dan_daftar_berita_admin_hanya_tayang(): void
    {
        $admin = User::factory()->create([
            'peran' => 'admin',
            'status' => 'aktif',
        ]);

        $tayangLama = Berita::create([
            'judul' => 'Berita Tayang Lama',
            'isi_berita' => 'Isi berita tayang lama.',
            'jenis_berita' => 'Pengumuman',
            'status' => 'tayang',
            'user_id' => $admin->id,
        ]);
        $tayangLama->forceFill(['created_at' => now()->subMinutes(10)])->save();

        $tayangBaru = Berita::create([
            'judul' => 'Berita Tayang Baru',
            'isi_berita' => 'Isi berita tayang baru.',
            'jenis_berita' => 'Prestasi',
            'status' => 'tayang',
            'user_id' => $admin->id,
        ]);

        $draf = Berita::create([
            'judul' => 'Draf Rahasia Dashboard',
            'isi_berita' => 'Isi berita yang belum ditayangkan.',
            'jenis_berita' => 'Pengumuman',
            'status' => 'tidak ditayangkan',
            'user_id' => $admin->id,
        ]);

        $response = $this->actingAs($admin)->get('/admin/dashboard')->assertOk();

        $this->assertSame(2, $response->viewData('totalBerita'));
        $this->assertEqualsCanonicalizing(
            [$tayangLama->id, $tayangBaru->id],
            $response->viewData('latestBeritas')->pluck('id')->all()
        );
        $this->assertNotContains($draf->id, $response->viewData('latestBeritas')->pluck('id')->all());
        $response->assertDontSee('Draf Rahasia Dashboard');
    }
}
