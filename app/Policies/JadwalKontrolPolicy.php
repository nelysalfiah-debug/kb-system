<?php

namespace App\Policies;

use App\Models\JadwalKontrol;
use App\Models\User;

class JadwalKontrolPolicy
{
    private function staf(User $user): bool
    {
        return $user->isAdmin() || $user->isBidan();
    }

    public function viewAny(User $user): bool
    {
        return $this->staf($user);
    }

    public function view(User $user, JadwalKontrol $record): bool
    {
        return $this->staf($user);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, JadwalKontrol $record): bool
    {
        return $this->staf($user);
    }

    public function delete(User $user, JadwalKontrol $record): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    public function restore(User $user, JadwalKontrol $record): bool
    {
        return false;
    }

    public function restoreAny(User $user): bool
    {
        return false;
    }

    public function forceDelete(User $user, JadwalKontrol $record): bool
    {
        return false;
    }

    public function forceDeleteAny(User $user): bool
    {
        return false;
    }
}
