<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Otp extends Model
{
    protected $table = 'otp';

    // Sesuaikan dengan migration: field-nya 'kode' bukan 'otp_code'
    protected $fillable = ['user_id', 'kode', 'expires_at'];

    // OTP disimpan dalam bentuk hash agar tidak dapat dipakai langsung
    // bila isi tabel bocor. Cast 'hashed' otomatis meng-hash saat create/update,
    // termasuk data yang dibuat lewat model di test.
    protected $casts = [
        'kode' => 'hashed',
        'expires_at' => 'datetime',
    ];

    protected $hidden = ['kode'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
