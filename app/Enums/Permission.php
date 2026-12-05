<?php

namespace App\Enums;

/**
 * Uprawnienia aplikacji. Domyślnie wszystko jest zabronione:
 * użytkownik ma tylko te uprawnienia, które wynikają z jego roli.
 * Każde uprawnienie jest zarejestrowane jako Gate (AppServiceProvider).
 */
enum Permission: string
{
    case FleetView = 'fleet.view';
    case FleetEdit = 'fleet.edit';
    case DriversView = 'drivers.view';
    case DriversEdit = 'drivers.edit';
    case OrdersView = 'orders.view';
    case OrdersEdit = 'orders.edit';
    case CrmView = 'crm.view';
    case CrmEdit = 'crm.edit';
    case FinView = 'fin.view';
    case FinEdit = 'fin.edit';
    case FinClose = 'fin.close';
    case FinExport = 'fin.export';
    case FinGrant = 'fin.grant';
    case AdminUsers = 'admin.users';
    case AdminSettings = 'admin.settings';
    case AuditView = 'audit.view';

    public function label(): string
    {
        return match ($this) {
            self::FleetView => 'Flota — podgląd',
            self::FleetEdit => 'Flota — edycja',
            self::DriversView => 'Kierowcy — podgląd',
            self::DriversEdit => 'Kierowcy — edycja i dane wrażliwe',
            self::OrdersView => 'Zlecenia — podgląd',
            self::OrdersEdit => 'Zlecenia — edycja',
            self::CrmView => 'Klienci — podgląd',
            self::CrmEdit => 'Klienci — edycja',
            self::FinView => 'Finanse — podgląd kwot i zarobków',
            self::FinEdit => 'Finanse — wprowadzanie rozliczeń',
            self::FinClose => 'Finanse — zamykanie miesięcy',
            self::FinExport => 'Finanse — eksport danych',
            self::FinGrant => 'Finanse — nadawanie dostępu',
            self::AdminUsers => 'Administracja — użytkownicy',
            self::AdminSettings => 'Administracja — ustawienia',
            self::AuditView => 'Dziennik audytu — podgląd',
        };
    }

    /**
     * Uprawnienia finansowe: ich nadanie wymaga uprawnienia fin.grant.
     *
     * @return list<self>
     */
    public static function financial(): array
    {
        return [self::FinView, self::FinEdit, self::FinClose, self::FinExport, self::FinGrant];
    }
}
