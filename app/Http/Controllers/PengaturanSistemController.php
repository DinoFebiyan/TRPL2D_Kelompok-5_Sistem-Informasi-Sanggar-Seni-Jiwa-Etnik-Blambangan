<?php

namespace App\Http\Controllers;

use App\Helpers\FileTransaksiHelper;
use App\Helpers\UploadHelper;
use App\Models\Galeri;
use App\Models\LogAktivitas;
use App\Models\PengaturanSistem;
use App\Models\ProfilSanggar;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

class PengaturanSistemController extends Controller
{
    /**
     * BUG-05: Banner yang tampil di halaman publik diambil dari relasi
     * ProfilSanggar::headers(). Pakai sumber yang sama di panel admin agar
     * foto yang ditambahkan lewat web langsung muncul di semua halaman.
     */
    private function headerBanners()
    {
        $profil = ProfilSanggar::with('headers')->first();

        return $profil ? $profil->headers : collect();
    }

    public function index()
    {
        $sistem = PengaturanSistem::with('headers')->first();
        if (! $sistem) {
            $sistem = PengaturanSistem::create([
                'link_maps' => '', 'link_wa' => '', 'link_email' => '', 'link_instagram' => '', 'link_tiktok' => '',
            ]);
        }

        $backupDir = storage_path('app/backups');
        $backups = [];
        if (File::exists($backupDir)) {
            $backups = collect(File::files($backupDir))->sortByDesc(function ($file) {
                return $file->getMTime();
            });
        }

        $headerBanners = $this->headerBanners();

        return view('kelola.pengaturan_sistem.index', compact('sistem', 'backups', 'headerBanners'));
    }

    public function edit()
    {
        $sistem = PengaturanSistem::with('headers')->first();
        if (! $sistem) {
            $sistem = PengaturanSistem::create([
                'link_maps' => '', 'link_wa' => '', 'link_email' => '', 'link_instagram' => '', 'link_tiktok' => '',
            ]);
        }

        $headerBanners = $this->headerBanners();

        return view('kelola.pengaturan_sistem.edit', compact('sistem', 'headerBanners'));
    }

    public function update(Request $request)
    {
        $sistem = PengaturanSistem::first();
        if (! $sistem) {
            $sistem = PengaturanSistem::create([
                'link_maps' => '', 'link_wa' => '', 'link_email' => '', 'link_instagram' => '', 'link_tiktok' => '',
            ]);
        }

        // BUG-05: galeri banner harus berada di bawah ProfilSanggar karena
        // itulah yang dibaca halaman publik.
        $profil = ProfilSanggar::first();
        if (! $profil) {
            $profil = ProfilSanggar::create([
                'deskripsi' => '', 'visi' => '', 'misi' => '', 'sejarah' => '', 'sambutan_pembina' => '',
            ]);
        }

        $request->validate([
            'link_maps' => 'nullable|string',
            'link_wa' => 'nullable|string|max:50',
            'link_email' => 'nullable|email|max:255',
            'link_instagram' => 'nullable|url|max:255',
            'link_tiktok' => 'nullable|url|max:255',
            'header_files' => 'nullable|array',
            'header_files.*' => 'image|mimes:jpeg,png,jpg|max:16384',
            'hapus_header' => 'nullable|array',
            'hapus_header.*' => 'exists:galeri,id',
        ]);

        // Validasi MIME dilakukan SEBELUM penghapusan (BUG-88).
        if ($request->hasFile('header_files')) {
            foreach ($request->file('header_files') as $file) {
                if (! UploadHelper::isImageMimeValid($file)) {
                    return back()->withErrors(['header_files' => 'Salah satu berkas slider header bukan gambar valid.']);
                }
            }
        }

        FileTransaksiHelper::jalankan(function (array &$fileBaru, array &$fileHapus) use ($request, $profil, $sistem) {
            // Hapus header lama — berkas dihapus hanya jika transaksi berhasil.
            if ($request->filled('hapus_header')) {
                foreach ($request->hapus_header as $fotoId) {
                    $fotoLama = Galeri::where('kategori', 'header')
                        ->whereIn('sumber_id', [$profil->id, $sistem->id])
                        ->find($fotoId);
                    if ($fotoLama) {
                        $fileHapus[] = $fotoLama->path;
                        $fotoLama->delete();
                    }
                }
            }

            // Upload Header Baru
            if ($request->hasFile('header_files')) {
                foreach ($request->file('header_files') as $file) {
                    $path = $file->store('header', 'public');
                    $fileBaru[] = $path;
                    // BUG-91: slider header wajib diberi watermark seperti header
                    // yang diunggah lewat ProfilController.
                    $berwatermark = UploadHelper::tambahWatermark(Storage::disk('public')->path($path));

                    Galeri::create([
                        'sumber_id' => $profil->id,
                        'path' => $path,
                        'nama_file' => uniqid().'_'.UploadHelper::namaFileAman($file, $path),
                        'kategori' => 'header',
                        'is_watermark' => $berwatermark,
                    ]);
                }
            }

            $sistem->update([
                'link_maps' => $request->link_maps,
                'link_wa' => $request->link_wa,
                'link_email' => $request->link_email,
                'link_instagram' => $request->link_instagram,
                'link_tiktok' => $request->link_tiktok,
            ]);

            if (class_exists('App\Models\LogAktivitas')) {
                LogAktivitas::create([
                    'user_id' => auth()->id(),
                    'aktivitas' => 'Memperbarui konfigurasi media sosial, kontak, dan slider header sistem.',
                    'waktu' => now(),
                ]);
            }
        });

        return redirect()->route('superadmin.pengaturan-sistem.index')->with('success', 'Konfigurasi integrasi sistem berhasil disimpan.');
    }

    public function backupManual()
    {
        Artisan::call('db:backup');
        LogAktivitas::create(['user_id' => auth()->id(), 'aktivitas' => 'Membuat backup lengkap (.zip) database & media.', 'waktu' => now()]);

        return back()->with('success', 'Backup lengkap berhasil dibuat.');
    }

    public function restoreDatabase(Request $request)
    {
        $request->validate(['file' => 'required|string']);
        $filename = basename($request->file);
        Artisan::call('db:restore', ['--file' => $filename, '--force' => true]);
        LogAktivitas::create(['user_id' => auth()->id(), 'aktivitas' => 'Restorasi lengkap database & media dari: '.$filename, 'waktu' => now()]);

        return back()->with('success', 'Database dan media berhasil dipulihkan.');
    }

    public function downloadBackup($filename)
    {
        $path = storage_path('app/backups/'.basename($filename));
        if (! File::exists($path)) {
            return back()->with('error', 'File tidak ditemukan.');
        }
        LogAktivitas::create(['user_id' => auth()->id(), 'aktivitas' => 'Unduh backup: '.$filename, 'waktu' => now()]);

        return response()->download($path);
    }

    public function hapusBackup($filename)
    {
        $path = storage_path('app/backups/'.basename($filename));
        if (File::exists($path)) {
            File::delete($path);
            LogAktivitas::create(['user_id' => auth()->id(), 'aktivitas' => 'Hapus backup: '.$filename, 'waktu' => now()]);

            return back()->with('success', 'File berhasil dihapus.');
        }

        return back()->with('error', 'File tidak ditemukan.');
    }
}
