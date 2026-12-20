<?php

namespace App\Policies;

use App\Models\Banquet;
use App\Models\GalleryImage;
use App\Models\User;

class GalleryImagePolicy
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

    public function update(User $user, GalleryImage $galleryImage): bool
    {
        return $user->isSuperAdmin()
            || ($user->isBanquetAdmin() && $user->ownsBanquet($galleryImage->banquet));
    }

    public function delete(User $user, GalleryImage $galleryImage): bool
    {
        return $user->isSuperAdmin()
            || ($user->isBanquetAdmin() && $user->ownsBanquet($galleryImage->banquet));
    }
}
