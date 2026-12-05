<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Client;
use App\Models\User;

class ClientPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission(Permission::CrmView);
    }

    public function view(User $user, Client $client): bool
    {
        return $user->hasPermission(Permission::CrmView);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission(Permission::CrmEdit);
    }

    public function update(User $user, Client $client): bool
    {
        return $user->hasPermission(Permission::CrmEdit);
    }

    public function delete(User $user, Client $client): bool
    {
        return false;
    }
}
