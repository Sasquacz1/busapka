<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\User;
use App\Models\Vehicle;

class VehiclePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission(Permission::FleetView);
    }

    public function view(User $user, Vehicle $vehicle): bool
    {
        return $user->hasPermission(Permission::FleetView);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission(Permission::FleetEdit);
    }

    public function update(User $user, Vehicle $vehicle): bool
    {
        return $user->hasPermission(Permission::FleetEdit);
    }

    /** Pojazdów nie usuwamy — wycofujemy je (status retired), żeby zachować historię. */
    public function delete(User $user, Vehicle $vehicle): bool
    {
        return false;
    }
}
