<?php

namespace App\Enums;

/**
 * Role użytkowników i ich uprawnienia (macierz opisana w docs/03-uprawnienia.md).
 * Zmiana tej macierzy wymaga zmiany testu tests/Unit/RolePermissionMatrixTest.php.
 */
enum Role: string
{
    case Owner = 'owner';
    case TechAdmin = 'techadmin';
    case FleetManager = 'fleet';
    case Billing = 'billing';

    public function label(): string
    {
        return match ($this) {
            self::Owner => 'Właściciel',
            self::TechAdmin => 'Administrator techniczny',
            self::FleetManager => 'Zarządzający flotą',
            self::Billing => 'Rozliczenia',
        };
    }

    /**
     * @return list<Permission>
     */
    public function permissions(): array
    {
        return match ($this) {
            self::Owner => Permission::cases(),
            self::TechAdmin => [
                Permission::FleetView,
                Permission::DriversView,
                Permission::AdminUsers,
                Permission::AdminSettings,
                Permission::AuditView,
            ],
            self::FleetManager => [
                Permission::FleetView,
                Permission::FleetEdit,
                Permission::DriversView,
                Permission::DriversEdit,
                Permission::OrdersView,
                Permission::OrdersEdit,
                Permission::CrmView,
                Permission::CrmEdit,
            ],
            self::Billing => [
                Permission::FleetView,
                Permission::DriversView,
                Permission::OrdersView,
                Permission::OrdersEdit,
                Permission::CrmView,
                Permission::CrmEdit,
                Permission::FinView,
                Permission::FinEdit,
                Permission::FinClose,
                Permission::FinExport,
            ],
        };
    }

    public function allows(Permission $permission): bool
    {
        return in_array($permission, $this->permissions(), true);
    }
}
