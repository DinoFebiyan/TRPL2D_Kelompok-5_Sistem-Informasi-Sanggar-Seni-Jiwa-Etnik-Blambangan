<?php

namespace App\Policies;

use App\Models\Berita;
use App\Models\User;

class BeritaPolicy
{
    private function pegawaiAktif(User $user): bool
    {
        return $user->status === 'aktif'
            && in_array($user->peran, ['admin', 'superadmin'], true);
    }

    public function viewAny(User $user): bool
    {
        return $this->pegawaiAktif($user);
    }

    public function create(User $user): bool
    {
        return $this->pegawaiAktif($user);
    }

    public function update(User $user, Berita $berita): bool
    {
        if (! $this->pegawaiAktif($user)) {
            return false;
        }

        // Superadmin boleh mengelola semua data; admin hanya data miliknya.
        return $user->peran === 'superadmin'
            || (int) $berita->user_id === (int) $user->id;
    }

    public function delete(User $user, Berita $berita): bool
    {
        return $this->update($user, $berita);
    }
}
