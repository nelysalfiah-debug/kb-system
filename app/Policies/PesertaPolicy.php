<?php

namespace App\Policies;

use App\Models\Peserta;
use App\Models\User;

class PesertaPolicy
{
    private function staf(User $user): bool
    {
        return $user->isAdmin() || $user->isBidan();
    }

    public function viewAny(User $user): bool
    {
        return $this->staf($user);
    }

    public function view(User $user, Peserta $record): bool
    {
        return $this->staf($user);
    }

    public function create(User $user): bool
    {
        return $this->staf($user);
    }

    public function update(User $user, Peserta $record): bool
    {
        return $this->staf($user);
    }

    public function delete(User $user, Peserta $record): bool
    {
        return $this->staf($user);
    }

    public function deleteAny(User $user): bool
    {
        return $this->staf($user);
    }

    public function restore(User $user, Peserta $record): bool
    {
        return $this->staf($user);
    }

    public function restoreAny(User $user): bool
    {
        return $this->staf($user);
    }

    public function forceDelete(User $user, Peserta $record): bool
    {
        return false;
    }

    public function forceDeleteAny(User $user): bool
    {
        return false;
    }
}
