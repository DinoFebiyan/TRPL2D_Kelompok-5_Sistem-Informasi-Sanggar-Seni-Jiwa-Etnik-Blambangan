<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Event extends Model
{
    use HasFactory;

    protected $table = 'event';

    // PERBAIKAN: Sesuaikan dengan nama kolom di migration Anda ('nama', bukan 'nama_event')
    // Serta hapus 'galeri_id' karena ID event dicatat di tabel galeri (sumber_id)
    protected $fillable = [
        'nama',
        'deskripsi',
        'tanggal',
        'jam',
        'lokasi',
        'kategori',
        'status',
        'user_id',
    ];

    protected $casts = [
        'tanggal' => 'date',
    ];

    /**
     * Relasi ke User (Pembuat Event)
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    /**
     * Relasi ke Galeri (Multi-Foto Slideshow)
     */
    public function galeri(): HasMany
    {
        // PERBAIKAN: Hubungkan via sumber_id, kunci kategori 'event' dan
        // sumber_type agar tidak bertabrakan dengan entitas lain (BUG-97).
        return $this->hasMany(Galeri::class, 'sumber_id', 'id')
            ->where('kategori', 'event')
            ->where('sumber_type', self::class);
    }

    /**
     * Definisi kanonik "event mendatang" (BUG-10/21/22): event yang belum
     * selesai dan tanggalnya hari ini atau setelah hari ini. Perbandingan
     * memakai tanggal (bukan jam) agar konsisten di controller, view, dan
     * dashboard; event hari ini tetap dianggap mendatang.
     */
    public function scopeMendatang(Builder $query): Builder
    {
        return $query->where('status', 'belum selesai')
            ->whereDate('tanggal', '>=', Carbon::today()->toDateString());
    }

    /**
     * Definisi kanonik "event terlambat" (BUG-21): belum selesai tetapi
     * tanggalnya sudah lewat dari hari ini.
     */
    public function scopeTerlambat(Builder $query): Builder
    {
        return $query->where('status', 'belum selesai')
            ->whereDate('tanggal', '<', Carbon::today()->toDateString());
    }

    /**
     * Cek apakah event ini terlambat dengan definisi kanonik yang sama
     * dengan scopeTerlambat().
     */
    public function isTerlambat(): bool
    {
        if (strtolower((string) $this->status) !== 'belum selesai' || $this->tanggal === null) {
            return false;
        }

        return $this->tanggal->toDateString() < Carbon::today()->toDateString();
    }
}
