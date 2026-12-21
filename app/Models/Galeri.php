<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

class Galeri extends Model
{
    protected $table = 'galeri';

    /**
     * Peta kategori galeri ke model pemiliknya (BUG-97).
     *
     * @var array<string, class-string<Model>>
     */
    public const TIPE_SUMBER = [
        'berita' => Berita::class,
        'event' => Event::class,
        'katalog' => Katalog::class,
        'admin' => User::class,
        'profil' => Personel::class,
        'logo' => ProfilSanggar::class,
        'pembina' => ProfilSanggar::class,
        'header' => ProfilSanggar::class,
    ];

    protected $fillable = [
        'sumber_id',
        'sumber_type',
        'path',
        'nama_file',
        'kategori',
        'is_watermark',
        'created_at',
        'updated_at',
    ];

    protected static function booted(): void
    {
        static::creating(function (Galeri $galeri) {
            if (empty($galeri->sumber_type)) {
                $galeri->sumber_type = self::tipeUntukKategori($galeri->kategori);
            }
        });
    }

    public static function tipeUntukKategori(?string $kategori): ?string
    {
        return self::TIPE_SUMBER[strtolower(trim((string) $kategori))] ?? null;
    }

    /**
     * Aturan eksklusi galeri publik yang dipakai bersama oleh daftar dan
     * detail galeri (BUG-90/BUG-98). Foto entitas internal (logo, pembina,
     * header, admin, profil personel) dan foto berita yang belum tayang tidak
     * boleh tampil di galeri publik.
     */
    public function scopePublik(Builder $query): Builder
    {
        $kategoriPengecualian = ['logo', 'pembina', 'profil', 'header', 'admin'];
        $keywordPath = ['personel', 'pembina', 'logo', 'header', 'admin'];

        return $query
            ->whereNotIn(DB::raw('LOWER(kategori)'), $kategoriPengecualian)
            ->where(function (Builder $q) use ($keywordPath) {
                foreach ($keywordPath as $keyword) {
                    $q->where(DB::raw('LOWER(path)'), 'not like', '%'.$keyword.'%');
                }
            })
            ->where(function (Builder $q) {
                foreach (['pengurus', 'pelatih', 'pembina', 'dummy'] as $keyword) {
                    $q->where(DB::raw('LOWER(nama_file)'), 'not like', '%'.$keyword.'%');
                }
            })
            ->whereNotExists(function ($sub) {
                $sub->selectRaw('1')
                    ->from('berita')
                    ->whereColumn('berita.id', 'galeri.sumber_id')
                    ->whereRaw("LOWER(galeri.kategori) = 'berita'")
                    ->where('berita.status', '!=', 'tayang');
            });
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class, 'sumber_id', 'id');
    }

    public function berita(): BelongsTo
    {
        return $this->belongsTo(Berita::class, 'sumber_id', 'id');
    }

    public function katalog(): BelongsTo
    {
        return $this->belongsTo(Katalog::class, 'sumber_id', 'id');
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sumber_id', 'id');
    }

    public function profilSanggar(): BelongsTo
    {
        return $this->belongsTo(ProfilSanggar::class, 'sumber_id', 'id');
    }

    public function pengaturanSistem(): BelongsTo
    {
        return $this->belongsTo(PengaturanSistem::class, 'sumber_id', 'id');
    }
}
