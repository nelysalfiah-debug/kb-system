<?php

namespace App\Policies;

use App\Models\PengaturanPraktik;
use App\Models\User;

class PengaturanPraktikPolicy
{
    private function staf(User $user): bool
    {
        return $user->isAdmin() || $user->isBidan();
    }

    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, PengaturanPraktik $record): bool
    {
        return $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, PengaturanPraktik $record): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, PengaturanPraktik $record): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    public function restore(User $user, PengaturanPraktik $record): bool
    {
        return false;
    }

    public function restoreAny(User $user): bool
    {
        return false;
    }

    public function forceDelete(User $user, PengaturanPraktik $record): bool
    {
        return false;
    }

    public function forceDeleteAny(User $user): bool
    {
        return false;
    }
}
