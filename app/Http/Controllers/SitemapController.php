<?php

namespace App\Http\Controllers;

use App\Models\Berita;
use App\Models\Event;
use App\Models\Katalog;

class SitemapController extends Controller
{
    public function index()
    {
        $urls = [
            ['loc' => url('/'), 'priority' => '1.0'],
            ['loc' => url('/profil-sanggar'), 'priority' => '0.8'],
            ['loc' => url('/berita'), 'priority' => '0.8'],
            ['loc' => url('/event'), 'priority' => '0.8'],
            ['loc' => url('/katalog'), 'priority' => '0.8'],
            ['loc' => url('/galeri'), 'priority' => '0.8'],
        ];

        // BUG-80/82/83: batasi jumlah URL sitemap dan hanya ambil kolom yang
        // dibutuhkan agar sitemap tidak memuat seluruh tabel tanpa batas.
        $berita = Berita::where('status', 'tayang')
            ->orderByDesc('updated_at')
            ->take(1000)
            ->get(['id', 'updated_at']);
        $event = Event::orderByDesc('tanggal')
            ->take(1000)
            ->get(['id', 'updated_at']);
        $katalog = Katalog::orderByDesc('updated_at')
            ->take(1000)
            ->get(['id', 'updated_at']);

        return response()->view('sitemap', compact('urls', 'berita', 'event', 'katalog'))
            ->header('Content-Type', 'application/xml');
    }

    /**
     * BUG-58: robots.txt dibangkitkan dinamis mengikuti APP_URL/domain aktif.
     */
    public function robots()
    {
        $lines = [
            'User-agent: *',
            'Allow: /',
            'Disallow: /admin',
            'Disallow: /superadmin',
            'Disallow: /login',
            '',
            'Sitemap: '.url('/sitemap.xml'),
            '',
        ];

        return response(implode("\n", $lines), 200)
            ->header('Content-Type', 'text/plain; charset=UTF-8');
    }
}
