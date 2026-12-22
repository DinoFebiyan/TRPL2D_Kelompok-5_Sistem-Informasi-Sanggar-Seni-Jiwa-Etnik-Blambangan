<?php

namespace Tests\Feature\Admin;

use App\Models\Berita;
use App\Models\Event;
use App\Models\Katalog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

/**
 * BUG-20: paginasi halaman kelola admin/superadmin harus tetap mengarah ke
 * halaman admin masing-masing, bukan ke route publik (umum.*).
 */
class TC_ADM_001_PaginasiAdminMenggunakanPathAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_adm_001_paginasi_event_berita_katalog_admin(): void
    {
        $admin = User::factory()->create(['peran' => 'admin', 'status' => 'aktif']);
        $superadmin = User::factory()->create(['peran' => 'superadmin', 'status' => 'aktif']);

        foreach (range(1, 12) as $i) {
            Event::create([
                'nama' => 'Event Paginasi '.$i,
                'deskripsi' => 'Deskripsi event.',
                'tanggal' => now()->addDays($i)->toDateString(),
                'jam' => '19:00',
                'lokasi' => 'Sanggar JEB',
                'kategori' => 'Pertunjukan',
                'status' => 'belum selesai',
                'user_id' => $admin->id,
            ]);

            Berita::create([
                'judul' => 'Berita Paginasi '.$i,
                'isi_berita' => 'Isi berita paginasi.',
                'jenis_berita' => 'Pengumuman',
                'status' => 'tayang',
                'user_id' => $admin->id,
            ]);

            Katalog::create([
                'nama_katalog' => 'Katalog Paginasi '.$i,
                'kategori' => 'Kostum',
                'stok' => 1,
                'deskripsi' => 'Deskripsi katalog.',
                'status' => 'tersedia',
                'user_id' => $superadmin->id,
            ]);
        }

        $eventAdmin = $this->actingAs($admin)->get(route('admin.kelola-event'))->assertOk();
        $this->assertStringStartsWith(
            url('/admin/kelola-event'),
            $eventAdmin->viewData('events')->nextPageUrl()
        );

        $beritaAdmin = $this->actingAs($admin)->get(route('admin.kelola-berita'))->assertOk();
        $this->assertStringStartsWith(
            url('/admin/kelola-berita'),
            $beritaAdmin->viewData('beritas')->nextPageUrl()
        );

        // Ganti sesi ke superadmin (middleware auth.session mencocokkan hash password).
        Auth::guard('web')->logout();
        session()->forget('password_hash_web');

        $eventSuperadmin = $this->actingAs($superadmin)->get(route('superadmin.kelola-event'))->assertOk();
        $this->assertStringStartsWith(
            url('/superadmin/kelola-event'),
            $eventSuperadmin->viewData('events')->nextPageUrl()
        );

        $beritaSuperadmin = $this->actingAs($superadmin)->get(route('superadmin.kelola-berita'))->assertOk();
        $this->assertStringStartsWith(
            url('/superadmin/kelola-berita'),
            $beritaSuperadmin->viewData('beritas')->nextPageUrl()
        );

        $katalogSuperadmin = $this->actingAs($superadmin)->get(route('superadmin.kelola-katalog'))->assertOk();
        $this->assertStringStartsWith(
            url('/superadmin/kelola-katalog'),
            $katalogSuperadmin->viewData('katalogs')->nextPageUrl()
        );
    }
}
