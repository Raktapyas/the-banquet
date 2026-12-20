<?php

namespace App\Policies;

use App\Models\Banquet;
use App\Models\User;

class BanquetPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin() || $user->isBanquetAdmin();
    }

    public function view(User $user, Banquet $banquet): bool
    {
        return $user->isSuperAdmin()
            || ($user->isBanquetAdmin() && $user->ownsBanquet($banquet));
    }

    public function create(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function update(User $user, Banquet $banquet): bool
    {
        return $user->isSuperAdmin()
            || ($user->isBanquetAdmin() && $user->ownsBanquet($banquet));
    }

    public function delete(User $user, Banquet $banquet): bool
    {
        return $user->isSuperAdmin();
    }

    public function approve(User $user, Banquet $banquet): bool
    {
        return $user->isSuperAdmin();
    }

    public function reject(User $user, Banquet $banquet): bool
    {
        return $user->isSuperAdmin();
    }
}
