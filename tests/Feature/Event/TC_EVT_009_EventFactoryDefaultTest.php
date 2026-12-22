<?php

namespace Tests\Feature\Event;

use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * BUG-25/28: EventFactory tidak lagi hardcode user_id = 1 dan tidak memakai
 * tanggal/status acak, sehingga fixture dapat dibuat di database kosong dan
 * hasilnya deterministik.
 */
class TC_EVT_009_EventFactoryDefaultTest extends TestCase
{
    use RefreshDatabase;

    public function test_evt_009_event_factory_membuat_user_dan_nilai_deterministik(): void
    {
        $eventPertama = Event::factory()->create();
        $eventKedua = Event::factory()->create();

        // BUG-28: user_id dibuat otomatis lewat relasi factory, bukan angka 1.
        $this->assertNotNull(User::find($eventPertama->user_id));
        $this->assertNotNull(User::find($eventKedua->user_id));

        // BUG-25: status dan tanggal eksplisit serta deterministik.
        $this->assertSame('belum selesai', $eventPertama->status);
        $this->assertSame('belum selesai', $eventKedua->status);
        $this->assertSame(
            $eventPertama->tanggal->toDateString(),
            $eventKedua->tanggal->toDateString()
        );
        $this->assertTrue($eventPertama->tanggal->toDateString() >= now()->toDateString());
    }
}
