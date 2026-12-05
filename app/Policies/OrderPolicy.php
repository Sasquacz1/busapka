<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Order;
use App\Models\User;

class OrderPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission(Permission::OrdersView);
    }

    public function view(User $user, Order $order): bool
    {
        return $user->hasPermission(Permission::OrdersView);
    }

    /** Stawka zlecenia: osoby, które zlecenia wprowadzają, i dział rozliczeń. */
    public function viewFinancials(User $user, Order $order): bool
    {
        return $user->hasPermission(Permission::OrdersEdit) || $user->hasPermission(Permission::FinView);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission(Permission::OrdersEdit);
    }

    public function update(User $user, Order $order): bool
    {
        return $user->hasPermission(Permission::OrdersEdit);
    }

    /** Import dokumentu przez AI wysyła treść do zewnętrznego dostawcy — tylko dla edytujących zlecenia. */
    public function importWithAi(User $user): bool
    {
        return $user->hasPermission(Permission::OrdersEdit);
    }

    public function delete(User $user, Order $order): bool
    {
        return false;
    }
}
