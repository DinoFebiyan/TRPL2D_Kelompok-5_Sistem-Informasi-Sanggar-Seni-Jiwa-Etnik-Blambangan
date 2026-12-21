<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * BUG-66: hapus kolom mati personel.galeri_id (foto personel disimpan
     * melalui tabel galeri dengan sumber_id = personel.id).
     * BUG-67: beri index pada kolom pencarian galeri.
     * BUG-68/BUG-97: tambahkan sumber_type agar galeri tidak tertukar
     * antar-entitas yang memiliki id sama.
     */
    public function up(): void
    {
        if (Schema::hasColumn('personel', 'galeri_id')) {
            Schema::table('personel', function (Blueprint $table) {
                $table->dropColumn('galeri_id');
            });
        }

        Schema::table('galeri', function (Blueprint $table) {
            $table->string('sumber_type')->nullable()->after('sumber_id');
            $table->index('sumber_id', 'galeri_sumber_id_index');
            $table->index('kategori', 'galeri_kategori_index');
            $table->index(['sumber_type', 'sumber_id'], 'galeri_sumber_index');
        });

        $peta = [
            'berita' => 'App\\Models\\Berita',
            'event' => 'App\\Models\\Event',
            'katalog' => 'App\\Models\\Katalog',
            'admin' => 'App\\Models\\User',
            'profil' => 'App\\Models\\Personel',
            'logo' => 'App\\Models\\ProfilSanggar',
            'pembina' => 'App\\Models\\ProfilSanggar',
        ];

        DB::table('galeri')->orderBy('id')->chunkById(200, function ($baris) use ($peta) {
            foreach ($baris as $galeri) {
                $kategori = strtolower((string) $galeri->kategori);
                $tipe = $peta[$kategori] ?? null;

                if ($kategori === 'header') {
                    $adaProfil = DB::table('profil_sanggar')->where('id', $galeri->sumber_id)->exists();
                    $tipe = $adaProfil
                        ? 'App\\Models\\ProfilSanggar'
                        : 'App\\Models\\PengaturanSistem';
                }

                if ($tipe) {
                    DB::table('galeri')->where('id', $galeri->id)->update(['sumber_type' => $tipe]);
                }
            }
        });
    }

    public function down(): void
    {
        Schema::table('galeri', function (Blueprint $table) {
            $table->dropIndex('galeri_sumber_index');
            $table->dropIndex('galeri_kategori_index');
            $table->dropIndex('galeri_sumber_id_index');
            $table->dropColumn('sumber_type');
        });

        if (! Schema::hasColumn('personel', 'galeri_id')) {
            Schema::table('personel', function (Blueprint $table) {
                $table->unsignedBigInteger('galeri_id')->nullable();
            });
        }
    }
};
