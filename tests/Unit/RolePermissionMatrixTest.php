<?php

namespace Tests\Unit;

use App\Enums\Permission;
use App\Enums\Role;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Macierz ról jest umową bezpieczeństwa. Każda zmiana uprawnień roli musi zmienić ten test,
 * więc nie przejdzie niezauważona w przeglądzie kodu (docs/03-uprawnienia.md).
 */
class RolePermissionMatrixTest extends TestCase
{
    /**
     * @return array<string, array{Role, list<string>}>
     */
    public static function matrix(): array
    {
        return [
            'owner' => [Role::Owner, array_map(fn (Permission $p) => $p->value, Permission::cases())],
            'techadmin' => [Role::TechAdmin, ['fleet.view', 'drivers.view', 'admin.users', 'admin.settings', 'audit.view']],
            'fleet' => [Role::FleetManager, ['fleet.view', 'fleet.edit', 'drivers.view', 'drivers.edit', 'orders.view', 'orders.edit', 'crm.view', 'crm.edit']],
            'billing' => [Role::Billing, ['fleet.view', 'drivers.view', 'orders.view', 'orders.edit', 'crm.view', 'crm.edit', 'fin.view', 'fin.edit', 'fin.close', 'fin.export']],
        ];
    }

    /**
     * @param  list<string>  $expected
     */
    #[DataProvider('matrix')]
    public function test_role_has_exactly_the_expected_permissions(Role $role, array $expected): void
    {
        $actual = array_map(fn (Permission $p) => $p->value, $role->permissions());
        sort($actual);
        sort($expected);

        $this->assertSame($expected, $actual);
    }

    public function test_only_owner_can_grant_finance_access(): void
    {
        foreach (Role::cases() as $role) {
            $this->assertSame($role === Role::Owner, $role->allows(Permission::FinGrant), $role->value);
        }
    }

    public function test_technical_admin_never_sees_money(): void
    {
        foreach (Permission::financial() as $permission) {
            $this->assertFalse(Role::TechAdmin->allows($permission), $permission->value);
        }
    }
}
