<?php

namespace Tests\Feature\Event;

use App\Models\Event;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TC_EVT_001_BuatEventKalenderPublikTest extends TestCase
{
    use RefreshDatabase;

    public function test_evt_001_admin_membuat_event_valid_berwatermark_tampil_kalender_publik()
    {
        Storage::fake('public');

        $admin = User::factory()->create();

        $createPageResponse = $this->actingAs($admin)->get(route('superadmin.tambah-event'));
        $createPageResponse->assertStatus(200);

        $poster = UploadedFile::fake()->image('poster_gandrung.jpg')->size(1400);
        $tanggalEvent = now()->addDays(5)->toDateString();

        $postData = [
            'nama' => 'Pentas Seni Gandrung Banyuwangi',
            'deskripsi' => 'Pentas tari Gandrung oleh Sanggar JEB.',
            'tanggal' => $tanggalEvent,
            'jam' => '19:00',
            'lokasi' => 'Sanggar JEB, Banyuwangi',
            'kategori' => 'Pertunjukan',
            'status' => 'belum selesai',
            'foto' => [$poster],
        ];

        $response = $this->actingAs($admin)->post(route('superadmin.store-event'), $postData);

        $this->assertDatabaseHas('event', [
            'nama' => 'Pentas Seni Gandrung Banyuwangi',
            'lokasi' => 'Sanggar JEB, Banyuwangi',
            'kategori' => 'Pertunjukan',
            'status' => 'belum selesai',
            'user_id' => $admin->id,
        ]);

        $event = Event::where('nama', 'Pentas Seni Gandrung Banyuwangi')->first();

        // dump(Event::all());
        $this->assertDatabaseHas('galeri', [
            'sumber_id' => $event->id,
            'kategori' => 'event',
            'is_watermark' => 1,
        ]);

        $this->assertDatabaseHas('log_aktivitas', [
            'user_id' => $admin->id,
            'aktivitas' => 'Menambahkan event baru: Pentas Seni Gandrung Banyuwangi',
        ]);

        $publicCalendarResponse = $this->get('/event');
        $publicCalendarResponse->assertStatus(200);
        $publicCalendarResponse->assertSee('Pentas Seni Gandrung Banyuwangi');
        $publicCalendarResponse->assertSee(Carbon::parse($tanggalEvent)->translatedFormat('d M Y'));
    }
}
