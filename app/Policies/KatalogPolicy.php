<?php

namespace App\Policies;

use App\Models\Katalog;
use App\Models\User;

class KatalogPolicy
{
    private function superadminAktif(User $user): bool
    {
        return $user->status === 'aktif' && $user->peran === 'superadmin';
    }

    public function viewAny(User $user): bool
    {
        return $this->superadminAktif($user);
    }

    public function create(User $user): bool
    {
        return $this->superadminAktif($user);
    }

    public function update(User $user, Katalog $katalog): bool
    {
        return $this->superadminAktif($user);
    }

    public function delete(User $user, Katalog $katalog): bool
    {
        return $this->update($user, $katalog);
    }
}
