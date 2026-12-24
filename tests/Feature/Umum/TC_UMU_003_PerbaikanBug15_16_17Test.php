<?php

namespace Tests\Feature\Umum;

use App\Models\Event;
use App\Models\Katalog;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * BUG-15, BUG-16, BUG-17: retesting & regression testing kalender beranda,
 * batas data kalender event, dan pencarian dengan kata kunci "0".
 */
class TC_UMU_003_PerbaikanBug15_16_17Test extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function isiKalenderBeranda(string $konten): string
    {
        $konten = preg_replace('/\s+/', ' ', $konten);

        preg_match('/<div class="cal-grid">(.*?)<\/div>/s', $konten, $cocok);

        return $cocok[1] ?? '';
    }

    private function buatEvent(User $user, array $override = []): Event
    {
        return Event::create(array_merge([
            'nama' => 'Event Uji',
            'deskripsi' => 'Deskripsi event uji.',
            'tanggal' => now()->toDateString(),
            'jam' => '19:00',
            'lokasi' => 'Sanggar JEB, Banyuwangi',
            'kategori' => 'Pertunjukan',
            'status' => 'belum selesai',
            'user_id' => $user->id,
        ], $override));
    }

    public function test_bug_15_retesting_kalender_desember_2026_dan_februari_2026(): void
    {
        $user = User::factory()->create();
        $this->buatEvent($user, ['tanggal' => '2026-12-24']);

        // Desember 2026: tanggal 1 jatuh pada Selasa (2 sel kosong: Su, Mo).
        Carbon::setTestNow('2026-12-24 10:00:00');
        $desember = $this->get('/')->assertOk();
        $this->assertSame(2, $desember->viewData('blankDays'));
        $this->assertSame(31, $desember->viewData('daysInMonth'));

        $kalenderDesember = $this->isiKalenderBeranda($desember->getContent());
        $this->assertSame(2, substr_count($kalenderDesember, '<span></span>'));
        $this->assertMatchesRegularExpression('/>\s*1\s*<\/span>/', $kalenderDesember);
        $this->assertMatchesRegularExpression('/class="[^"]*active-today[^"]*">\s*24\s*<\/span>/', $kalenderDesember);

        // Februari 2026: tanggal 1 jatuh pada Minggu tanpa sel kosong, 28 hari.
        Carbon::setTestNow('2026-02-15 10:00:00');
        $februari = $this->get('/')->assertOk();
        $this->assertSame(0, $februari->viewData('blankDays'));
        $this->assertSame(28, $februari->viewData('daysInMonth'));

        $kalenderFebruari = $this->isiKalenderBeranda($februari->getContent());
        $this->assertSame(0, substr_count($kalenderFebruari, '<span></span>'));
        $this->assertMatchesRegularExpression('/>\s*28\s*<\/span>/', $kalenderFebruari);
        $this->assertDoesNotMatchRegularExpression('/>\s*29\s*<\/span>/', $kalenderFebruari);
        $this->assertMatchesRegularExpression('/class="[^"]*active-today[^"]*">\s*15\s*<\/span>/', $kalenderFebruari);
    }

    public function test_bug_15_regression_tahun_kabisat_dan_bulan_30_hari(): void
    {
        $user = User::factory()->create();
        $this->buatEvent($user, ['tanggal' => '2028-02-10']);
        $this->buatEvent($user, ['tanggal' => '2026-04-03']);

        // Februari 2028 (kabisat): 29 hari, tanggal 1 Selasa.
        Carbon::setTestNow('2028-02-10 10:00:00');
        $kabisat = $this->get('/')->assertOk();
        $this->assertSame(2, $kabisat->viewData('blankDays'));
        $this->assertSame(29, $kabisat->viewData('daysInMonth'));
        $this->assertContains(10, $kabisat->viewData('eventDays'));
        $this->assertMatchesRegularExpression('/>\s*29\s*<\/span>/', $this->isiKalenderBeranda($kabisat->getContent()));
        $this->assertMatchesRegularExpression('/class="[^"]*active-today[^"]*">\s*10\s*<\/span>/', $this->isiKalenderBeranda($kabisat->getContent()));

        // April 2026: 30 hari, tanggal 1 Rabu.
        Carbon::setTestNow('2026-04-03 10:00:00');
        $april = $this->get('/')->assertOk();
        $this->assertSame(3, $april->viewData('blankDays'));
        $this->assertSame(30, $april->viewData('daysInMonth'));
        $this->assertContains(3, $april->viewData('eventDays'));
        $kalenderApril = $this->isiKalenderBeranda($april->getContent());
        $this->assertMatchesRegularExpression('/>\s*30\s*<\/span>/', $kalenderApril);
        $this->assertDoesNotMatchRegularExpression('/>\s*31\s*<\/span>/', $kalenderApril);
        $this->assertMatchesRegularExpression('/class="[^"]*active-today[^"]*">\s*3\s*<\/span>/', $kalenderApril);
    }

    public function test_bug_16_retesting_event_hari_ini_tetap_di_kalender_dengan_201_agenda(): void
    {
        Carbon::setTestNow('2026-12-23 10:00:00');
        $user = User::factory()->create();

        $pentas = $this->buatEvent($user, [
            'nama' => 'Pentas Seni #2',
            'tanggal' => '2026-12-23',
        ]);

        for ($i = 1; $i <= 200; $i++) {
            $this->buatEvent($user, [
                'nama' => 'Demo '.$i,
                'tanggal' => '2026-12-26',
            ]);
        }

        $tanpaFilter = $this->get('/event')->assertOk();
        $this->assertSame(201, $tanpaFilter->viewData('allEvents')->count());
        $this->assertContains($pentas->id, $tanpaFilter->viewData('allEvents')->pluck('id')->all());
        $tanpaFilter->assertSee('Pentas Seni #2');

        $denganPencarian = $this->get('/event?search=Pentas')->assertOk();
        $this->assertContains($pentas->id, $denganPencarian->viewData('allEvents')->pluck('id')->all());
        $denganPencarian->assertSee('Pentas Seni #2');
    }

    public function test_bug_16_regression_jumlah_event_199_200_dan_filter_status(): void
    {
        Carbon::setTestNow('2026-12-23 10:00:00');
        $user = User::factory()->create();

        foreach ([199, 200] as $jumlah) {
            Event::query()->delete();
            $pentas = $this->buatEvent($user, [
                'nama' => 'Pentas Seni #2',
                'tanggal' => '2026-12-23',
            ]);
            for ($i = 1; $i < $jumlah; $i++) {
                $this->buatEvent($user, [
                    'nama' => 'Demo '.$i,
                    'tanggal' => '2026-12-26',
                ]);
            }
            $this->buatEvent($user, [
                'nama' => 'Arsip Selesai',
                'tanggal' => '2026-12-20',
                'status' => 'selesai',
            ]);

            $response = $this->get('/event')->assertOk();
            $this->assertSame($jumlah, $response->viewData('allEvents')->count());
            $this->assertContains($pentas->id, $response->viewData('allEvents')->pluck('id')->all());
            $response->assertDontSee('Arsip Selesai');

            $arsip = $this->get('/event?status%5B%5D=selesai')->assertOk();
            $this->assertSame(1, $arsip->viewData('allEvents')->count());
            $arsip->assertSee('Arsip Selesai');

            $this->get(route('umum.event-detail', $pentas->id))->assertOk();
        }
    }

    public function test_bug_17_retesting_pencarian_angka_nol_di_katalog_dan_event(): void
    {
        $user = User::factory()->create();

        for ($i = 1; $i <= 10; $i++) {
            Katalog::create([
                'nama_katalog' => 'Kostum Tari '.$i,
                'kategori' => 'Kostum',
                'stok' => 2,
                'deskripsi' => 'Deskripsi kostum tari '.$i,
                'status' => 'tersedia',
                'user_id' => $user->id,
            ]);
        }

        $this->buatEvent($user, ['nama' => 'Pentas 1']);
        $this->buatEvent($user, ['nama' => 'Pentas 10']);

        $katalog = $this->get('/katalog?search=0')->assertOk();
        $this->assertSame(1, $katalog->viewData('katalogs')->total());
        $this->assertSame('Kostum Tari 10', $katalog->viewData('katalogs')->first()->nama_katalog);

        $event = $this->get('/event?search=0')->assertOk();
        $this->assertSame(1, $event->viewData('events')->total());
        $this->assertSame(['Pentas 10'], $event->viewData('allEvents')->pluck('nama')->all());
    }

    public function test_bug_17_regression_pencarian_teks_kategori_dan_pagination(): void
    {
        $user = User::factory()->create();

        for ($i = 1; $i <= 14; $i++) {
            Katalog::create([
                'nama_katalog' => 'Kostum Tari '.$i,
                'kategori' => $i <= 4 ? 'Kostum' : 'Aksesoris',
                'stok' => 2,
                'deskripsi' => 'Deskripsi kostum tari '.$i,
                'status' => 'tersedia',
                'user_id' => $user->id,
            ]);
        }

        $sepuluh = $this->get('/katalog?search=10')->assertOk();
        $this->assertSame(1, $sepuluh->viewData('katalogs')->total());
        $this->assertSame('Kostum Tari 10', $sepuluh->viewData('katalogs')->first()->nama_katalog);

        $kataBiasa = $this->get('/katalog?search=Kostum')->assertOk();
        $this->assertSame(14, $kataBiasa->viewData('katalogs')->total());

        $tidakCocok = $this->get('/katalog?search=TidakAdaKataIni')->assertOk();
        $this->assertSame(0, $tidakCocok->viewData('katalogs')->total());

        $kategoriDanNol = $this->get('/katalog?search=0&kategori%5B%5D=Aksesoris')->assertOk();
        $this->assertSame(1, $kategoriDanNol->viewData('katalogs')->total());
        $this->assertSame('Kostum Tari 10', $kategoriDanNol->viewData('katalogs')->first()->nama_katalog);

        $kategoriSalah = $this->get('/katalog?search=0&kategori%5B%5D=Kostum')->assertOk();
        $this->assertSame(0, $kategoriSalah->viewData('katalogs')->total());

        $kosong = $this->get('/katalog?search=')->assertOk();
        $this->assertSame(14, $kosong->viewData('katalogs')->total());
        $this->assertSame(2, $kosong->viewData('katalogs')->lastPage());

        $halamanDua = $this->get('/katalog?page=2')->assertOk();
        $this->assertSame(14, $halamanDua->viewData('katalogs')->total());
        $this->assertSame(2, $halamanDua->viewData('katalogs')->currentPage());
    }
}
