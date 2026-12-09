<?php

namespace App\Support;

class Roles
{
    public const SUPER_ADMIN = 'super_admin';
    public const MANAGING_DIRECTOR = 'managing_director';
    public const CLIENT = 'client';
    public const SITE_ENGINEER = 'site_engineer';
    public const QUANTITY_SURVEYOR = 'quantity_surveyor';
    public const PROCUREMENT_OFFICER = 'procurement_officer';
    public const FINANCE_OFFICER = 'finance_officer';
    public const LEGAL_OFFICER = 'legal_officer';
    public const SUPPLIER = 'supplier';
    public const AUDITOR = 'auditor';

    /** Legacy role kept for backwards compatibility with existing users. */
    public const LEGACY_ADMIN = 'admin';

    public const ALL = [
        self::SUPER_ADMIN,
        self::MANAGING_DIRECTOR,
        self::CLIENT,
        self::SITE_ENGINEER,
        self::QUANTITY_SURVEYOR,
        self::PROCUREMENT_OFFICER,
        self::FINANCE_OFFICER,
        self::LEGAL_OFFICER,
        self::SUPPLIER,
        self::AUDITOR,
    ];

    public const STAFF = [
        self::SUPER_ADMIN,
        self::MANAGING_DIRECTOR,
        self::SITE_ENGINEER,
        self::QUANTITY_SURVEYOR,
        self::PROCUREMENT_OFFICER,
        self::FINANCE_OFFICER,
        self::LEGAL_OFFICER,
        self::AUDITOR,
        self::LEGACY_ADMIN,
    ];

    public const EXECUTIVES = [
        self::SUPER_ADMIN,
        self::MANAGING_DIRECTOR,
        self::LEGACY_ADMIN,
    ];

    public static function labels(): array
    {
        return [
            self::SUPER_ADMIN => 'Super Admin',
            self::MANAGING_DIRECTOR => 'Managing Director',
            self::CLIENT => 'Client',
            self::SITE_ENGINEER => 'Site Engineer',
            self::QUANTITY_SURVEYOR => 'Quantity Surveyor',
            self::PROCUREMENT_OFFICER => 'Procurement Officer',
            self::FINANCE_OFFICER => 'Finance Officer',
            self::LEGAL_OFFICER => 'Legal Officer',
            self::SUPPLIER => 'Supplier',
            self::AUDITOR => 'Auditor',
        ];
    }

    public static function isStaff(?string $role): bool
    {
        return in_array($role, self::STAFF, true);
    }

    public static function isExecutive(?string $role): bool
    {
        return in_array($role, self::EXECUTIVES, true);
    }

    /**
     * Whether a role may view a module. Null $roles means every staff role may view.
     */
    public static function canView(?string $role, ?array $roles): bool
    {
        if ($roles === null) {
            return self::isStaff($role);
        }

        return self::isExecutive($role) || $role === self::AUDITOR || in_array($role, $roles, true);
    }

    /**
     * Whether a role may create/update records in a module. Auditor never manages anything.
     */
    public static function canManage(?string $role, ?array $roles): bool
    {
        if ($role === self::AUDITOR) {
            return false;
        }

        if (self::isExecutive($role)) {
            return true;
        }

        return $roles !== null && in_array($role, $roles, true);
    }
}
