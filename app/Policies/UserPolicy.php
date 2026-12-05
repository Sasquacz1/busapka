<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Enums\Role;
use App\Models\User;

class UserPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->hasPermission(Permission::AdminUsers);
    }

    public function create(User $actor): bool
    {
        return $actor->hasPermission(Permission::AdminUsers);
    }

    public function update(User $actor, User $target): bool
    {
        return $actor->hasPermission(Permission::AdminUsers);
    }

    /**
     * Nadanie roli:
     * - nikt nie zmienia roli samemu sobie,
     * - rolę z dostępem do finansów nadaje tylko ktoś z fin.grant,
     * - rolę właściciela nadaje tylko właściciel.
     */
    public function assignRole(User $actor, User $target, Role $role): bool
    {
        if (! $actor->hasPermission(Permission::AdminUsers) || $actor->is($target)) {
            return false;
        }

        $grantsFinance = array_intersect(
            array_map(fn (Permission $p) => $p->value, $role->permissions()),
            array_map(fn (Permission $p) => $p->value, Permission::financial()),
        ) !== [];

        if ($grantsFinance && ! $actor->hasPermission(Permission::FinGrant)) {
            return false;
        }

        if ($role === Role::Owner && $actor->role !== Role::Owner) {
            return false;
        }

        return true;
    }

    /** Blokada konta (natychmiast kończy jego sesje). Nie można zablokować samego siebie. */
    public function deactivate(User $actor, User $target): bool
    {
        return $actor->hasPermission(Permission::AdminUsers) && ! $actor->is($target)
            && ($target->role !== Role::Owner || $actor->role === Role::Owner);
    }

    public function delete(User $actor, User $target): bool
    {
        return false;
    }
}
