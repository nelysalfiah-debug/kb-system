<?php

namespace App\Policies;

use App\Models\MetodeKb;
use App\Models\User;

class MetodeKbPolicy
{
    private function staf(User $user): bool
    {
        return $user->isAdmin() || $user->isBidan();
    }

    public function viewAny(User $user): bool
    {
        return $this->staf($user);
    }

    public function view(User $user, MetodeKb $record): bool
    {
        return $this->staf($user);
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, MetodeKb $record): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, MetodeKb $record): bool
    {
        return $user->isAdmin();
    }

    public function deleteAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function restore(User $user, MetodeKb $record): bool
    {
        return $user->isAdmin();
    }

    public function restoreAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function forceDelete(User $user, MetodeKb $record): bool
    {
        return false;
    }

    public function forceDeleteAny(User $user): bool
    {
        return false;
    }
}
