<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Earning;
use App\Models\SettlementMonth;
use App\Models\User;

class EarningPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission(Permission::FinView);
    }

    public function view(User $user, Earning $earning): bool
    {
        return $user->hasPermission(Permission::FinView);
    }

    /** Dopisanie pozycji (także korygującej) tylko do otwartego miesiąca. */
    public function create(User $user, string $period): bool
    {
        return $user->hasPermission(Permission::FinEdit) && ! SettlementMonth::isClosed($period);
    }

    public function export(User $user): bool
    {
        return $user->hasPermission(Permission::FinExport);
    }

    public function update(User $user, Earning $earning): bool
    {
        return false;
    }

    public function delete(User $user, Earning $earning): bool
    {
        return false;
    }
}
