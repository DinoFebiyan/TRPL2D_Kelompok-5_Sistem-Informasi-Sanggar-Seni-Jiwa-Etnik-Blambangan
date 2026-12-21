<?php

namespace Tests\Feature;

use App\Helpers\UploadHelper;
use App\Models\Berita;
use App\Models\Event;
use App\Models\Galeri;
use App\Models\LogAktivitas;
use App\Models\Personel;
use App\Models\ProfilSanggar;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PerbaikanDataMediaTest extends TestCase
{
    use RefreshDatabase;

    public function test_bug_69_jam_event_wajib_format_h_i(): void
    {
        $admin = User::factory()->create(['peran' => 'superadmin']);

        $payload = [
            'nama' => 'Pentas Uji Jam',
            'deskripsi' => 'Deskripsi.',
            'tanggal' => now()->addDays(3)->toDateString(),
            'jam' => '19:00:00',
            'lokasi' => 'Banyuwangi',
            'kategori' => 'Pertunjukan',
            'status' => 'belum selesai',
        ];

        $this->actingAs($admin)
            ->post(route('superadmin.store-event'), $payload)
            ->assertSessionHasErrors('jam');

        $payload['jam'] = '19:00';

        $this->actingAs($admin)
            ->post(route('superadmin.store-event'), $payload)
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('event', ['nama' => 'Pentas Uji Jam', 'jam' => '19:00']);
    }

    public function test_bug_95_upload_helper_menolak_gambar_rusak(): void
    {
        $tmp = tempnam(sys_get_temp_dir(), 'rusak_').'.jpg';
        file_put_contents($tmp, "\xFF\xD8\xFF\xE0".str_repeat('bukan gambar', 50));

        try {
            $rusak = new UploadedFile($tmp, 'rusak.jpg', 'image/jpeg', null, true);
            $this->assertFalse(UploadHelper::isImageMimeValid($rusak));
        } finally {
            @unlink($tmp);
        }

        $valid = UploadedFile::fake()->image('valid.jpg', 20, 20);
        $this->assertTrue(UploadHelper::isImageMimeValid($valid));
    }

    public function test_bug_97_98_scope_galeri_konsisten_dan_berita_draf_tersembunyi(): void
    {
        $admin = User::factory()->create(['peran' => 'admin']);

        $beritaDraf = Berita::create([
            'judul' => 'Draf',
            'isi_berita' => 'Draf internal.',
            'jenis_berita' => 'Pengumuman',
            'status' => 'tidak ditayangkan',
            'user_id' => $admin->id,
        ]);

        $event = Event::create([
            'nama' => 'Event Sejajar',
            'deskripsi' => 'Event.',
            'tanggal' => now()->addDays(2)->toDateString(),
            'jam' => '19:00',
            'lokasi' => 'Banyuwangi',
            'kategori' => 'Latihan',
            'status' => 'belum selesai',
            'user_id' => $admin->id,
        ]);

        $fotoDraf = Galeri::create([
            'sumber_id' => $beritaDraf->id,
            'path' => 'berita/draf-rahasia.jpg',
            'nama_file' => 'draf-rahasia.jpg',
            'kategori' => 'berita',
            'is_watermark' => true,
        ]);

        // Sengaja memakai sumber_id yang sama dengan berita draf (BUG-97).
        $fotoEvent = Galeri::create([
            'sumber_id' => $beritaDraf->id,
            'path' => 'event/pentas-umum.jpg',
            'nama_file' => 'pentas-umum.jpg',
            'kategori' => 'event',
            'is_watermark' => true,
        ]);

        $this->assertSame(Event::class, $fotoEvent->fresh()->sumber_type);

        $this->get(route('umum.galeri'))
            ->assertOk()
            ->assertSee('pentas-umum.jpg')
            ->assertDontSee('draf-rahasia.jpg');

        $this->get(route('umum.galeri-detail', $fotoDraf->id))->assertNotFound();
        $this->get(route('umum.galeri-detail', $fotoEvent->id))->assertOk();
    }

    public function test_bug_99_konten_publik_tidak_mengeksekusi_html_mentah(): void
    {
        ProfilSanggar::create([
            'deskripsi' => 'Deskripsi',
            'visi' => 'Visi',
            'misi' => '<script>alert("misi")</script>',
            'sejarah' => 'Sejarah',
            'sambutan_pembina' => 'Sambutan',
        ]);

        $event = Event::create([
            'nama' => 'Event XSS',
            'deskripsi' => '<script>alert("event")</script>',
            'tanggal' => now()->addDays(2)->toDateString(),
            'jam' => '19:00',
            'lokasi' => 'Banyuwangi',
            'kategori' => 'Latihan',
            'status' => 'belum selesai',
            'user_id' => User::factory()->create(['peran' => 'admin'])->id,
        ]);

        $this->get(url('/'))
            ->assertOk()
            ->assertDontSee('<script>alert("misi")</script>', false);

        $this->get(route('umum.event-detail', $event->id))
            ->assertOk()
            ->assertDontSee('<script>alert("event")</script>', false);
    }

    public function test_bug_91_header_pengaturan_sistem_berwatermark(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['peran' => 'superadmin']);

        $this->actingAs($admin)->put(route('superadmin.pengaturan-sistem.update'), [
            'header_files' => [UploadedFile::fake()->image('slide.jpg', 800, 400)],
        ])->assertRedirect(route('superadmin.pengaturan-sistem.index'));

        $header = Galeri::where('kategori', 'header')->latest('id')->first();
        $this->assertNotNull($header);
        $this->assertTrue((bool) $header->is_watermark);
        Storage::disk('public')->assertExists($header->path);
    }

    public function test_bug_93_logo_diperbarui_dengan_aman(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['peran' => 'superadmin']);

        $profil = ProfilSanggar::create([
            'deskripsi' => 'Deskripsi',
            'visi' => 'Visi',
            'misi' => 'Misi',
            'sejarah' => 'Sejarah',
            'sambutan_pembina' => 'Sambutan',
        ]);

        $this->actingAs($admin)->put(route('superadmin.update-profil'), [
            'deskripsi' => 'Deskripsi',
            'visi' => 'Visi',
            'misi' => 'Misi',
            'sejarah' => 'Sejarah',
            'sambutan_pembina' => 'Sambutan',
            'logo' => UploadedFile::fake()->image('logo-baru.jpg', 100, 100),
        ])->assertRedirect(route('superadmin.kelola-profil'));

        $profil->refresh();
        $logo = Galeri::find($profil->logo_id);
        $this->assertNotNull($logo);
        $this->assertSame('logo', $logo->kategori);
        $this->assertSame('logo-baru.jpg', $logo->nama_file);
        $this->assertStringNotContainsString('..', $logo->nama_file);
    }

    public function test_bug_86_update_dan_hapus_pengurus_mencatat_log_audit(): void
    {
        $admin = User::factory()->create(['peran' => 'superadmin']);

        $pengurus = Personel::create([
            'nia' => 'PG-99',
            'nama' => 'Pengurus Uji',
            'jabatan' => 'Sekretaris',
            'no_handphone' => '081234567890',
            'status' => 'aktif',
            'peran' => 'pengurus',
        ]);

        $this->actingAs($admin)->put(route('superadmin.update-pengurus', $pengurus->id), [
            'nia' => 'PG-99',
            'nama' => 'Pengurus Uji',
            'jabatan' => 'Bendahara',
            'no_hp' => '081234567890',
            'status' => 'aktif',
        ])->assertRedirect(route('superadmin.kelola-profil'));

        $this->assertTrue(LogAktivitas::where('aktivitas', 'like', 'Memperbarui data pengurus:%')->exists());

        $this->actingAs($admin)->delete(route('superadmin.hapus-pengurus', $pengurus->id))
            ->assertRedirect(route('superadmin.kelola-profil'));

        $this->assertTrue(LogAktivitas::where('aktivitas', 'like', 'Menghapus data pengurus:%')->exists());
    }
}
