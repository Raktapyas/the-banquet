<?php

namespace App\Policies;

use App\Models\Banquet;
use App\Models\BlockedDate;
use App\Models\User;

class BlockedDatePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin() || $user->isBanquetAdmin();
    }

    public function create(User $user, Banquet $banquet): bool
    {
        return $user->isSuperAdmin()
            || ($user->isBanquetAdmin() && $user->ownsBanquet($banquet));
    }

    public function delete(User $user, BlockedDate $blockedDate): bool
    {
        return $user->isSuperAdmin()
            || ($user->isBanquetAdmin() && $user->ownsBanquet($blockedDate->banquet));
    }
}
