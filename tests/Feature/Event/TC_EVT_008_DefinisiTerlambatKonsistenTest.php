<?php

namespace Tests\Feature\Event;

use App\Models\Event;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * BUG-21: definisi "Terlambat" disatukan antara controller dan view.
 * Kanonik: belum selesai & tanggal < hari ini. Event hari ini (walau jam
 * sudah lewat) tetap dihitung "Belum Selesai", bukan "Terlambat".
 */
class TC_EVT_008_DefinisiTerlambatKonsistenTest extends TestCase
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
            'tanggal' => '2026-06-15',
            'jam' => '08:00',
            'lokasi' => 'Sanggar JEB',
            'kategori' => 'Pertunjukan',
            'status' => 'belum selesai',
            'user_id' => $user->id,
        ], $override));
    }

    public function test_evt_008_controller_dan_view_memakai_definisi_terlambat_yang_sama(): void
    {
        $admin = User::factory()->create(['peran' => 'admin', 'status' => 'aktif']);

        // Jam event hari ini sudah lewat (08:00 < 10:00), tetapi tanggal = hari ini.
        $eventHariIni = $this->buatEvent($admin, ['nama' => 'Event Hari Ini', 'tanggal' => '2026-06-15', 'jam' => '08:00']);
        $eventBesok = $this->buatEvent($admin, ['nama' => 'Event Besok', 'tanggal' => '2026-06-16', 'jam' => '09:00']);
        $eventTerlambat = $this->buatEvent($admin, ['nama' => 'Event Terlambat', 'tanggal' => '2026-06-14', 'jam' => '20:00']);
        $eventSelesai = $this->buatEvent($admin, ['nama' => 'Event Selesai', 'tanggal' => '2026-06-14', 'status' => 'selesai']);

        $this->assertFalse($eventHariIni->isTerlambat());
        $this->assertFalse($eventBesok->isTerlambat());
        $this->assertTrue($eventTerlambat->isTerlambat());
        $this->assertFalse($eventSelesai->isTerlambat());

        $response = $this->actingAs($admin)->get(route('admin.kelola-event'))->assertOk();

        $this->assertSame(2, $response->viewData('belumSelesai'));
        $this->assertSame(1, $response->viewData('terlambat'));
        $this->assertSame(4, $response->viewData('totalEvent'));

        $html = $response->getContent();
        $this->assertSame(2, substr_count($html, '<span class="badge-belum-selesai">Belum Selesai</span>'));
        $this->assertSame(1, substr_count($html, '<span class="badge-terlambat">Terlambat</span>'));
        $this->assertSame(1, substr_count($html, '<span class="badge-selesai">Selesai</span>'));

        // Filter status admin memakai scope kanonik yang sama.
        $filterTerlambat = $this->actingAs($admin)
            ->get(route('admin.kelola-event', ['status' => ['terlambat']]))
            ->assertOk();
        $this->assertSame([$eventTerlambat->id], $filterTerlambat->viewData('events')->pluck('id')->all());

        $filterBelum = $this->actingAs($admin)
            ->get(route('admin.kelola-event', ['status' => ['belum selesai']]))
            ->assertOk();
        $this->assertEqualsCanonicalizing(
            [$eventHariIni->id, $eventBesok->id],
            $filterBelum->viewData('events')->pluck('id')->all()
        );
    }
}
