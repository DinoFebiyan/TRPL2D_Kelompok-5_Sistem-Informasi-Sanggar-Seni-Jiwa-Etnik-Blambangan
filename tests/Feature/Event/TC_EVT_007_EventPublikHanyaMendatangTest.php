<?php

namespace Tests\Feature\Event;

use App\Models\Event;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * BUG-22: konten publik hanya menampilkan event mendatang.
 * Definisi kanonik: status "belum selesai" dan tanggal >= hari ini (termasuk
 * event yang berlangsung hari ini meskipun jamnya sudah lewat).
 */
class TC_EVT_007_EventPublikHanyaMendatangTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-06-15 10:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function buatEvent(User $user, array $override = []): Event
    {
        return Event::create(array_merge([
            'nama' => 'Event Uji',
            'deskripsi' => 'Deskripsi event uji.',
            'tanggal' => '2026-06-18',
            'jam' => '19:00',
            'lokasi' => 'Sanggar JEB',
            'kategori' => 'Pertunjukan',
            'status' => 'belum selesai',
            'user_id' => $user->id,
        ], $override));
    }

    public function test_evt_007_landing_dan_daftar_publik_hanya_event_mendatang(): void
    {
        $admin = User::factory()->create();

        $eventHariIni = $this->buatEvent($admin, [
            'nama' => 'Event Hari Ini',
            'tanggal' => '2026-06-15',
            'jam' => '08:00',
        ]);
        $eventMendatang = $this->buatEvent($admin, [
            'nama' => 'Event Mendatang',
            'tanggal' => '2026-06-18',
        ]);
        $eventTerlambat = $this->buatEvent($admin, [
            'nama' => 'Event Terlambat',
            'tanggal' => '2026-06-10',
        ]);
        $eventSelesai = $this->buatEvent($admin, [
            'nama' => 'Event Selesai',
            'tanggal' => '2026-06-20',
            'status' => 'selesai',
        ]);

        // Landing page: daftar event & hari kalender hanya event mendatang.
        $landing = $this->get('/')->assertOk();
        $idLanding = $landing->viewData('events')->pluck('id')->all();
        $this->assertContains($eventHariIni->id, $idLanding);
        $this->assertContains($eventMendatang->id, $idLanding);
        $this->assertNotContains($eventTerlambat->id, $idLanding);
        $this->assertNotContains($eventSelesai->id, $idLanding);

        $eventDays = $landing->viewData('eventDays');
        $this->assertContains(15, $eventDays);
        $this->assertContains(18, $eventDays);
        $this->assertNotContains(10, $eventDays);
        $this->assertNotContains(20, $eventDays);

        // Daftar event publik tanpa filter: hanya agenda mendatang.
        $daftar = $this->get('/event')->assertOk();
        $idDaftar = $daftar->viewData('events')->pluck('id')->all();
        $this->assertContains($eventHariIni->id, $idDaftar);
        $this->assertContains($eventMendatang->id, $idDaftar);
        $this->assertNotContains($eventTerlambat->id, $idDaftar);
        $this->assertNotContains($eventSelesai->id, $idDaftar);

        $idAllEvents = $daftar->viewData('allEvents')->pluck('id')->all();
        $this->assertContains($eventHariIni->id, $idAllEvents);
        $this->assertContains($eventMendatang->id, $idAllEvents);
        $this->assertNotContains($eventTerlambat->id, $idAllEvents);
        $this->assertNotContains($eventSelesai->id, $idAllEvents);
    }

    public function test_evt_007_filter_status_publik_dan_rekomendasi_detail(): void
    {
        $admin = User::factory()->create();

        $eventHariIni = $this->buatEvent($admin, [
            'nama' => 'Event Hari Ini',
            'tanggal' => '2026-06-15',
            'jam' => '08:00',
        ]);
        $eventMendatang = $this->buatEvent($admin, [
            'nama' => 'Event Mendatang',
            'tanggal' => '2026-06-18',
        ]);
        $eventTerlambat = $this->buatEvent($admin, [
            'nama' => 'Event Terlambat',
            'tanggal' => '2026-06-10',
        ]);
        $eventSelesai = $this->buatEvent($admin, [
            'nama' => 'Event Selesai',
            'tanggal' => '2026-06-20',
            'status' => 'selesai',
        ]);

        // Filter "belum selesai" memakai definisi mendatang (tanpa terlambat).
        $belum = $this->get('/event?status%5B%5D=belum+selesai')->assertOk();
        $idBelum = $belum->viewData('events')->pluck('id')->all();
        $this->assertContains($eventHariIni->id, $idBelum);
        $this->assertContains($eventMendatang->id, $idBelum);
        $this->assertNotContains($eventTerlambat->id, $idBelum);
        $this->assertNotContains($eventSelesai->id, $idBelum);

        // Filter "selesai" tetap tersedia sebagai arsip, bukan agenda mendatang.
        $selesai = $this->get('/event?status%5B%5D=selesai')->assertOk();
        $this->assertSame([$eventSelesai->id], $selesai->viewData('events')->pluck('id')->all());

        // Detail event selesai tetap bisa dibuka (URL sitemap valid), tetapi
        // rekomendasi "Event Lain" hanya berisi agenda mendatang.
        $detail = $this->get(route('umum.event-detail', $eventSelesai->id))->assertOk();
        $idLainnya = $detail->viewData('eventLainnya')->pluck('id')->all();
        $this->assertContains($eventHariIni->id, $idLainnya);
        $this->assertContains($eventMendatang->id, $idLainnya);
        $this->assertNotContains($eventTerlambat->id, $idLainnya);

        // Detail event terlambat tetap dapat diakses langsung.
        $this->get(route('umum.event-detail', $eventTerlambat->id))->assertOk();
    }
}
