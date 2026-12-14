<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Seeder lama membuat baris logo & foto pembina dengan kategori 'profil'.
     * Akibatnya baris tersebut "bocor" ke relasi Personel::galeri() (sumber_id = 1,
     * kategori = 'profil'), sehingga foto pengurus tampil sebagai logo/pembina
     * dan bisa ikut terhapus saat edit pengurus.
     */
    public function up(): void
    {
        DB::table('profil_sanggar')->orderBy('id')->get(['id', 'logo_id', 'foto_pembina_id'])
            ->each(function ($profil) {
                if ($profil->logo_id) {
                    DB::table('galeri')->where('id', $profil->logo_id)
                        ->where('kategori', 'profil')
                        ->update(['kategori' => 'logo']);
                }
                if ($profil->foto_pembina_id) {
                    DB::table('galeri')->where('id', $profil->foto_pembina_id)
                        ->where('kategori', 'profil')
                        ->update(['kategori' => 'pembina']);
                }
            });
    }

    public function down(): void
    {
        DB::table('profil_sanggar')->orderBy('id')->get(['id', 'logo_id', 'foto_pembina_id'])
            ->each(function ($profil) {
                if ($profil->logo_id) {
                    DB::table('galeri')->where('id', $profil->logo_id)
                        ->where('kategori', 'logo')
                        ->update(['kategori' => 'profil']);
                }
                if ($profil->foto_pembina_id) {
                    DB::table('galeri')->where('id', $profil->foto_pembina_id)
                        ->where('kategori', 'pembina')
                        ->update(['kategori' => 'profil']);
                }
            });
    }
};
