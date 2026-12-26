<?php

namespace App\Http\Controllers;

use App\Models\Berita;
use App\Models\Event;
use App\Models\Galeri;
use App\Models\Katalog;
use App\Models\Personel;
use App\Models\ProfilSanggar;
use Carbon\Carbon;
use Illuminate\Http\Request;

class UmumController extends Controller
{
    public function index()
    {
        // BUG-77: eager-load relasi agar landing page tidak mengalami N+1.
        $profil = ProfilSanggar::with(['logo', 'fotoPembina', 'headers'])->first();
        $katalogs = Katalog::with('galeri')->inRandomOrder()->take(3)->get();

        $beritaUtama = Berita::with(['galeri', 'user'])->where('status', 'tayang')->latest()->first();
        $beritaTerbaru = Berita::with(['galeri', 'user'])
            ->where('status', 'tayang')
            ->where('id', '!=', $beritaUtama?->id)
            ->latest()
            ->take(3)
            ->get();

        // Pakai scope publik yang sama dengan halaman daftar/detail galeri
        // (BUG-98) agar berita non-tayang juga tidak tampil di beranda.
        $galeri = Galeri::publik()->inRandomOrder()->take(6)->get();

        // BUG-22: landing page hanya menampilkan agenda event mendatang.
        $events = Event::mendatang()->orderBy('tanggal', 'asc')->take(3)->get();

        // BUG-15: posisi hari pertama dan panjang bulan dihitung dari bulan
        // yang ditampilkan (termasuk tahun kabisat), bukan konstanta tetap.
        $bulanKalender = Carbon::now()->startOfMonth();
        $blankDays = (int) $bulanKalender->dayOfWeek;
        $daysInMonth = (int) $bulanKalender->daysInMonth;
        $hariIni = (int) Carbon::now()->day;

        // BUG-22: kalender hanya menandai tanggal event mendatang pada bulan berjalan.
        $eventDays = Event::mendatang()
            ->whereMonth('tanggal', $bulanKalender->month)
            ->whereYear('tanggal', $bulanKalender->year)
            ->pluck('tanggal')
            ->map(function ($tgl) {
                return (int) Carbon::parse($tgl)->format('d');
            })
            ->unique()
            ->values()
            ->toArray();

        return view('umum.landing_page', compact(
            'profil',
            'katalogs',
            'beritaUtama',
            'beritaTerbaru',
            'galeri',
            'events',
            'bulanKalender',
            'hariIni',
            'blankDays',
            'daysInMonth',
            'eventDays'
        ));
    }

    public function berita(Request $request)
    {
        $search = $request->input('search');
        $categories = $request->input('kategori', []);

        $profil = ProfilSanggar::with('headers')->first();
        $query = Berita::where('status', 'tayang')->with(['user', 'galeri']);

        if ($request->filled('search')) {
            $this->applyLikeSearch($query, ['judul', 'isi_berita'], (string) $search);
        }

        if (! empty($categories)) {
            $query->whereIn('jenis_berita', $categories);
        }

        $beritas = $query->latest()->paginate(12)->withQueryString();
        $beritas->withPath(route('umum.berita'));

        return view('umum.berita.index', compact('beritas', 'profil'));
    }

    public function beritaDetail($id)
    {
        $profil = ProfilSanggar::with('headers')->first();
        $berita = Berita::with(['galeri', 'user'])->where('status', 'tayang')->findOrFail($id);

        $beritaLainnya = Berita::with(['galeri', 'user'])
            ->where('status', 'tayang')
            ->where('id', '!=', $id)
            ->inRandomOrder()
            ->take(4)
            ->get();

        return view('umum.berita.detail', compact('berita', 'beritaLainnya', 'profil'));
    }

    public function event(Request $request)
    {
        $search = $request->input('search');
        $statuses = $request->input('status', []);

        $profil = ProfilSanggar::with('headers')->first();
        $query = Event::with('galeri');

        if ($request->filled('search')) {
            $this->applyLikeSearch($query, ['nama', 'lokasi'], (string) $search);
        }

        // BUG-22: tanpa filter, publik hanya melihat event mendatang. Filter
        // "selesai" tetap tersedia untuk melihat arsip, sedangkan "belum
        // selesai" memakai definisi kanonik mendatang (bukan event terlambat).
        if (! empty($statuses)) {
            $query->where(function ($q) use ($statuses) {
                $adaKondisi = false;

                if (in_array('belum selesai', $statuses, true)) {
                    $q->orWhere(fn ($sub) => $sub->mendatang());
                    $adaKondisi = true;
                }

                if (in_array('selesai', $statuses, true)) {
                    $q->orWhere('status', 'selesai');
                    $adaKondisi = true;
                }

                if (! $adaKondisi) {
                    $q->whereRaw('1 = 0');
                }
            });
        } else {
            $query->mendatang();
        }

        // BUG-16: data kalender memuat seluruh event yang sesuai filter
        // status/pencarian. Batas 200 event sebelumnya menggugurkan agenda
        // terdekat karena diambil dari tanggal paling akhir.
        $allEvents = (clone $query)
            ->orderBy('tanggal', 'desc')
            ->orderBy('id', 'desc')
            ->get();
        $events = $query->orderBy('tanggal', 'desc')->orderBy('id', 'desc')->paginate(3)->withQueryString();
        $events->withPath(route('umum.event'));

        return view('umum.event.index', [
            'events' => $events,
            'allEvents' => $allEvents,
            'profil' => $profil,
        ]);
    }

    public function eventDetail($id)
    {
        $profil = ProfilSanggar::with('headers')->first();
        $event = Event::with('galeri')->findOrFail($id);

        // BUG-22: rekomendasi event lain hanya dari agenda mendatang agar
        // event selesai/terlambat tidak dipromosikan sebagai acara mendatang.
        $eventLainnya = Event::with('galeri')->mendatang()
            ->where('id', '!=', $id)
            ->inRandomOrder()
            ->take(4)
            ->get();

        return view('umum.event.detail', compact('event', 'eventLainnya', 'profil'));
    }

    public function katalog(Request $request)
    {
        $search = $request->input('search');
        $categories = $request->input('kategori', []);

        $profil = ProfilSanggar::with('headers')->first();
        $query = Katalog::with('galeri');

        if ($request->filled('search')) {
            $this->applyLikeSearch($query, ['nama_katalog', 'deskripsi'], (string) $search);
        }

        if (! empty($categories)) {
            $query->whereIn('kategori', $categories);
        }

        $katalogs = $query->latest()->paginate(12)->withQueryString();
        $katalogs->withPath(route('umum.katalog'));

        return view('umum.katalog.index', compact('katalogs', 'profil'));
    }

    public function katalogDetail(string $id)
    {
        $profil = ProfilSanggar::with('headers')->first();
        $katalog = Katalog::with('galeri')->findOrFail($id);

        $katalogLain = Katalog::with('galeri')
            ->where('id', '!=', $id)
            ->inRandomOrder()
            ->take(4)
            ->get();

        return view('umum.katalog.detail', compact('katalog', 'katalogLain', 'profil'));
    }

    public function galeri(Request $request)
    {
        $profil = ProfilSanggar::with('headers')->first();

        // BUG-98: daftar dan detail memakai aturan eksklusi yang sama.
        $query = Galeri::publik();

        $search = $request->input('search');
        $categories = $request->input('kategori', []);

        if ($request->filled('search')) {
            $this->applyLikeSearch($query, ['nama_file', 'kategori'], (string) $search);
        }

        if (! empty($categories)) {
            $query->whereIn('kategori', $categories);
        }

        $galeriData = $query->latest()->paginate(12)->withQueryString();
        $galeriData->withPath(route('umum.galeri'));

        return view('umum.galeri.index', compact('galeriData', 'profil'));
    }

    public function galeriDetail($id)
    {
        $profil = ProfilSanggar::with('headers')->first();

        // Detail memakai aturan eksklusi yang sama dengan daftar
        // (BUG-90/98), termasuk menyembunyikan foto berita non-tayang.
        $query = Galeri::publik();

        $galeriUtama = (clone $query)
            ->with([
                'event',
                'katalog',
                'berita' => fn ($q) => $q->where('status', 'tayang'),
            ])
            ->findOrFail($id);

        $galeriLainnya = (clone $query)
            ->where('id', '!=', $id)
            ->where('kategori', $galeriUtama->kategori)
            ->inRandomOrder()
            ->take(4)
            ->get();

        return view('umum.galeri.detail', compact('galeriUtama', 'galeriLainnya', 'profil'));
    }

    public function profil(Request $request)
    {
        $profil = ProfilSanggar::with(['logo', 'fotoPembina', 'headers'])->first();

        if (! $profil) {
            $profil = new ProfilSanggar;
        }

        $search = $request->input('search');
        $peranFilters = $request->input('peran', []); // Array peran ['pengurus', 'pelatih', 'anggota']

        $personelQuery = Personel::with(['galeri' => function ($q) {
            $q->where('kategori', 'profil');
        }])->where('status', 'aktif');

        // Filter berdasarkan pencarian teks
        if ($request->filled('search')) {
            $this->applyLikeSearch($personelQuery, ['nama', 'nia', 'jabatan', 'deskripsi', 'prestasi'], (string) $search);
        }

        // Filter berdasarkan kategori peran (Checkbox)
        if (! empty($peranFilters)) {
            $personelQuery->whereIn('peran', $peranFilters);
        }

        $isFiltered = $request->filled('search') || ! empty($peranFilters);

        if ($isFiltered) {
            // Jika sedang melakukan pencarian/filter, tampilkan dalam satu pagination hasil pencarian
            $personels = $personelQuery->latest()->paginate(10)->withQueryString();
            $personels->withPath(route('umum.profil'));
            $pengurus = collect();
            $pelatih = collect();
            $anggota = collect();
        } else {
            // Tampilan normal: pisah per section (hanya personel aktif)
            $personels = null;
            $pengurus = Personel::with(['galeri' => function ($q) {
                $q->where('kategori', 'profil');
            }])->where('peran', 'pengurus')->where('status', 'aktif')->get();

            $pelatih = Personel::with(['galeri' => function ($q) {
                $q->where('kategori', 'profil');
            }])->where('peran', 'pelatih')->where('status', 'aktif')->get();

            $anggota = Personel::with(['galeri' => function ($q) {
                $q->where('kategori', 'profil');
            }])->where('peran', 'anggota')->where('status', 'aktif')->get();
        }

        return view('umum.profil.index', compact('profil', 'pengurus', 'pelatih', 'anggota', 'personels', 'isFiltered'));
    }

    /**
     * BUG-20: escape karakter wildcard LIKE agar pencarian bersifat literal.
     * Memakai '!' sebagai escape character (bukan backslash) karena SQLite
     * tidak mengenali backslash sebagai escape default, sedangkan MySQL
     * memperlakukan backslash sebagai escape string literal.
     */
    private function escapeLikeTerm(string $term): string
    {
        return str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term);
    }

    /**
     * Terapkan pencarian literal pada beberapa kolom dengan aturan ESCAPE
     * yang identik di SQLite dan MySQL.
     */
    private function applyLikeSearch($query, array $columns, string $term): void
    {
        $pattern = '%'.$this->escapeLikeTerm($term).'%';

        $query->where(function ($q) use ($columns, $pattern) {
            foreach ($columns as $index => $column) {
                $method = $index === 0 ? 'whereRaw' : 'orWhereRaw';
                $q->{$method}($column." LIKE ? ESCAPE '!'", [$pattern]);
            }
        });
    }
}
