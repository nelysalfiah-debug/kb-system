<?php

namespace App\Policies;

use App\Models\Kunjungan;
use App\Models\User;

class KunjunganPolicy
{
    private function staf(User $user): bool
    {
        return $user->isAdmin() || $user->isBidan();
    }

    public function viewAny(User $user): bool
    {
        return $this->staf($user);
    }

    public function view(User $user, Kunjungan $record): bool
    {
        return $this->staf($user);
    }

    public function create(User $user): bool
    {
        return $this->staf($user);
    }

    public function update(User $user, Kunjungan $record): bool
    {
        return $this->staf($user);
    }

    public function delete(User $user, Kunjungan $record): bool
    {
        return $user->isBidan();
    }

    public function deleteAny(User $user): bool
    {
        return $user->isBidan();
    }

    public function restore(User $user, Kunjungan $record): bool
    {
        return $user->isBidan();
    }

    public function restoreAny(User $user): bool
    {
        return $user->isBidan();
    }

    public function forceDelete(User $user, Kunjungan $record): bool
    {
        return false;
    }

    public function forceDeleteAny(User $user): bool
    {
        return false;
    }
}
