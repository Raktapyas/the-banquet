<?php

namespace App\Policies;

use App\Models\Banquet;
use App\Models\Package;
use App\Models\User;

class PackagePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin() || $user->isBanquetAdmin();
    }

    public function view(User $user, Package $package): bool
    {
        return $user->isSuperAdmin()
            || ($user->isBanquetAdmin() && $user->ownsBanquet($package->banquet));
    }

    public function create(User $user, Banquet $banquet): bool
    {
        return $user->isSuperAdmin()
            || ($user->isBanquetAdmin() && $user->ownsBanquet($banquet));
    }

    public function update(User $user, Package $package): bool
    {
        return $user->isSuperAdmin()
            || ($user->isBanquetAdmin() && $user->ownsBanquet($package->banquet));
    }

    public function delete(User $user, Package $package): bool
    {
        return $user->isSuperAdmin()
            || ($user->isBanquetAdmin() && $user->ownsBanquet($package->banquet));
    }
}
