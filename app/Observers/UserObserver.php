<?php

namespace App\Observers;

use App\Models\Galeri;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

class UserObserver
{
    /**
     * Penghapusan user dilakukan cascade di level DB untuk event/berita/katalog,
     * sehingga controller tidak sempat membersihkan galeri dan file fisiknya.
     * Bersihkan di sini sebelum baris user dihapus.
     */
    public function deleting(User $user): void
    {
        $sumber = [
            'event' => $user->event()->pluck('id'),
            'berita' => $user->berita()->pluck('id'),
            'katalog' => $user->katalog()->pluck('id'),
            'admin' => collect([$user->id]),
        ];

        foreach ($sumber as $kategori => $ids) {
            if ($ids->isEmpty()) {
                continue;
            }

            $fotos = Galeri::where('kategori', $kategori)
                ->whereIn('sumber_id', $ids)
                ->get();

            foreach ($fotos as $foto) {
                if (Storage::disk('public')->exists($foto->path)) {
                    Storage::disk('public')->delete($foto->path);
                }
                $foto->delete();
            }
        }
    }
}
