<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class LogAktivitas extends Model
{
    protected $table = 'log_aktivitas';

    protected $fillable = ['user_id', 'aktivitas', 'waktu'];

    protected $casts = [
        'waktu' => 'datetime',
    ];

    /**
     * BUG-02: safety net for every log write (berita, event, katalog, admin,
     * profil, backup). Even if a future deployment forgets the TEXT migration,
     * an overlong composed message can never exceed the column again.
     */
    protected static function booted(): void
    {
        static::saving(function (self $log): void {
            $log->aktivitas = Str::limit($log->aktivitas ?? '', 1000, '');
        });
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }
}
