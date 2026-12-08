<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Who may manage which user accounts.
 *  - HQ:       everyone, in every store
 *  - Manager:  only store_staff accounts in their own store
 *  - Staff:    nobody
 */
class UserPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->isHq() || $actor->isManager();
    }

    public function create(User $actor): bool
    {
        return $actor->isHq() || $actor->isManager();
    }

    public function update(User $actor, User $target): bool
    {
        if ($actor->isHq()) {
            return true;
        }

        return $actor->isManager()
            && $target->isStaff()
            && $target->store_id === $actor->store_id;
    }

    /** Approve / activate / deactivate an account. */
    public function toggleActive(User $actor, User $target): Response
    {
        if ($actor->is($target)) {
            return Response::deny('You cannot deactivate your own account.');
        }

        return $this->update($actor, $target)
            ? Response::allow()
            : Response::deny('You can only activate or deactivate staff in your own store.');
    }
}
