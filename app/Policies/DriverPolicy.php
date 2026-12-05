<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Driver;
use App\Models\User;

class DriverPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission(Permission::DriversView);
    }

    public function view(User $user, Driver $driver): bool
    {
        return $user->hasPermission(Permission::DriversView);
    }

    /** PESEL, konto bankowe, numery dokumentów: tylko z uprawnieniem edycji kierowców. */
    public function viewSensitive(User $user, Driver $driver): bool
    {
        return $user->hasPermission(Permission::DriversEdit);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission(Permission::DriversEdit);
    }

    public function update(User $user, Driver $driver): bool
    {
        return $user->hasPermission(Permission::DriversEdit);
    }

    public function delete(User $user, Driver $driver): bool
    {
        return false;
    }
}
