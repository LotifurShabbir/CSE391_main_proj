<?php

namespace App\Policies;

use App\Models\Asset;
use App\Models\User;

/**
 * Who may do what with an asset.
 *  - HQ:       everything, in every store (only HQ may delete)
 *  - Manager:  view / create / edit assets of their own store (no delete)
 *  - Staff:    view assets currently loaned to them (read-only)
 */
class AssetPolicy
{
    public function viewAny(User $user): bool
    {
        return true; // the list itself is filtered by Asset::visibleTo()
    }

    public function view(User $user, Asset $asset): bool
    {
        return match (true) {
            $user->isHq() => true,
            $user->isManager() => $asset->store_id === $user->store_id,
            $user->isStaff() => $asset->activeLoan()->where('staff_user_id', $user->id)->exists(),
            default => false,
        };
    }

    public function create(User $user): bool
    {
        return $user->isHq() || $user->isManager();
    }

    public function update(User $user, Asset $asset): bool
    {
        return $user->isHq()
            || ($user->isManager() && $asset->store_id === $user->store_id);
    }

    public function delete(User $user, Asset $asset): bool
    {
        return $user->isHq();
    }
}
