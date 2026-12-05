<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\SettlementMonth;
use App\Models\User;

class SettlementMonthPolicy
{
    public function close(User $user, SettlementMonth $month): bool
    {
        return $month->status === 'open' && $user->hasPermission(Permission::FinClose);
    }

    /** Ponowne otwarcie zamkniętego miesiąca: tylko osoba nadająca dostęp do finansów (właściciel). */
    public function reopen(User $user, SettlementMonth $month): bool
    {
        return $month->status === 'closed' && $user->hasPermission(Permission::FinGrant);
    }
}
