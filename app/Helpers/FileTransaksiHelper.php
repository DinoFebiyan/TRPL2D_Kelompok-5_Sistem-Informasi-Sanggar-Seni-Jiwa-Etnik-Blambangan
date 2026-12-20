<?php

namespace App\Helpers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Menjalankan operasi DB + berkas secara konsisten.
 *
 * DB::transaction() hanya memutar balik database. Helper ini juga:
 *  - menghapus berkas baru bila transaksi gagal;
 *  - menunda penghapusan berkas lama sampai transaksi berhasil di-commit.
 *
 * Callback menerima dua array by-reference:
 *   $fileBaru  - path berkas yang baru dibuat
 *   $fileHapus - path berkas lama yang akan dihapus setelah commit
 */
class FileTransaksiHelper
{
    /**
     * @return mixed Hasil dari callback
     */
    public static function jalankan(callable $callback): mixed
    {
        $fileBaru = [];
        $fileHapus = [];

        try {
            $hasil = DB::transaction(function () use ($callback, &$fileBaru, &$fileHapus) {
                return $callback($fileBaru, $fileHapus);
            });
        } catch (Throwable $e) {
            foreach (array_unique($fileBaru) as $path) {
                if ($path && Storage::disk('public')->exists($path)) {
                    Storage::disk('public')->delete($path);
                }
            }

            throw $e;
        }

        foreach (array_unique($fileHapus) as $path) {
            if ($path && Storage::disk('public')->exists($path)) {
                Storage::disk('public')->delete($path);
            }
        }

        return $hasil;
    }
}
