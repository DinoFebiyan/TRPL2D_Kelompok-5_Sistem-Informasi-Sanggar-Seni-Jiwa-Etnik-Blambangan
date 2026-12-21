<?php

namespace App\Helpers;

use Illuminate\Http\UploadedFile;

class UploadHelper
{
    public static function isImageMimeValid(UploadedFile $file, $allowedMimes = ['image/jpeg', 'image/png', 'image/jpg'])
    {
        $path = $file->getRealPath();
        if (! $path || ! is_file($path)) {
            return false;
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $path);
        finfo_close($finfo);

        if (! in_array($mime, $allowedMimes, true)) {
            return false;
        }

        // BUG-95: MIME dari finfo saja bisa dipalsukan atau menunjuk berkas
        // rusak. Pastikan header gambar benar-benar dapat dibaca dan didekode.
        $info = @getimagesize($path);
        if (! $info || empty($info[0]) || empty($info[1])) {
            return false;
        }

        $gambar = match ($info[2]) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($path),
            IMAGETYPE_PNG => @imagecreatefrompng($path),
            default => false,
        };

        if (! $gambar) {
            return false;
        }

        imagedestroy($gambar);

        return true;
    }

    /**
     * BUG-100: jangan pernah memakai nama berkas kiriman klien apa adanya.
     * Ambil basename, buang karakter berbahaya, dan pakai nama path tersimpan
     * sebagai fallback bila nama klien kosong.
     */
    public static function namaFileAman(UploadedFile $file, string $fallbackPath): string
    {
        $nama = basename(str_replace('\\', '/', (string) $file->getClientOriginalName()));
        $nama = preg_replace('/[^A-Za-z0-9._-]/', '_', $nama) ?? '';
        $nama = ltrim($nama, '.');

        if ($nama === '') {
            $nama = basename($fallbackPath);
        }

        return $nama;
    }

    public static function tambahWatermark(string $pathAbsolut, string $teks = 'Jiwa Etnik Blambangan'): bool
    {
        $info = @getimagesize($pathAbsolut);
        if (! $info) {
            return false;
        }

        $gambar = match ($info[2]) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($pathAbsolut),
            IMAGETYPE_PNG => @imagecreatefrompng($pathAbsolut),
            default => false,
        };
        if (! $gambar) {
            return false;
        }

        $lebar = imagesx($gambar);
        $tinggi = imagesy($gambar);
        $font = 5;
        $lebarTeks = imagefontwidth($font) * strlen($teks);
        $tinggiTeks = imagefontheight($font);
        $x = max(10, $lebar - $lebarTeks - 20);
        $y = max(10, $tinggi - $tinggiTeks - 20);

        $latar = imagecolorallocatealpha($gambar, 0, 0, 0, 80);
        imagefilledrectangle($gambar, $x - 8, $y - 5, $x + $lebarTeks + 8, $y + $tinggiTeks + 5, $latar);
        imagestring($gambar, $font, $x, $y, $teks, imagecolorallocate($gambar, 255, 255, 255));

        $berhasil = $info[2] === IMAGETYPE_PNG
            ? imagepng($gambar, $pathAbsolut)
            : imagejpeg($gambar, $pathAbsolut, 90);

        return $berhasil;
    }
}
