<?php

namespace App\Policies;

use App\Domains\Outlet\Outlet;
use App\Models\User;

class OutletPolicy
{
    public function manage(User $user, Outlet $outlet): bool
    {
        return $this->allows($user, $outlet, ['MANAGER']);
    }

    public function operatePos(User $user, Outlet $outlet): bool
    {
        return $this->allows($user, $outlet, ['MANAGER', 'CASHIER']);
    }

    public function operateBar(User $user, Outlet $outlet): bool
    {
        return $this->allows($user, $outlet, ['MANAGER', 'BARISTA']);
    }

    public function deliver(User $user, Outlet $outlet): bool
    {
        return $this->manage($user, $outlet)
            || ($user->is_active && $user->outlet_id === $outlet->getKey() && $user->can_deliver);
    }

    /** @param list<string> $roles */
    private function allows(User $user, Outlet $outlet, array $roles): bool
    {
        return $user->is_active
            && $user->outlet_id === $outlet->getKey()
            && in_array($user->role, $roles, true);
    }
}
