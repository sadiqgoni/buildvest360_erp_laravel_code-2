<?php

namespace App\Filament\Concerns;

use App\Support\Roles;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * Role-based module access for admin panel resources.
 *
 * Resources declare which staff roles own the module by overriding
 * managedByRoles(). Executives (Super Admin / MD) can manage everything;
 * the Auditor can view everything but never create, edit or delete.
 */
trait RoleScopedResource
{
    /** Roles (besides executives) that may manage this module. Null = executives only. */
    protected static function managedByRoles(): ?array
    {
        return null;
    }

    /** Roles that may additionally view (read-only) this module. */
    protected static function alsoViewableByRoles(): array
    {
        return [];
    }

    protected static function currentRole(): ?string
    {
        return Auth::user()?->role;
    }

    public static function canViewAny(): bool
    {
        $role = static::currentRole();

        return Roles::canManage($role, static::managedByRoles())
            || $role === Roles::AUDITOR
            || in_array($role, static::alsoViewableByRoles(), true);
    }

    public static function canCreate(): bool
    {
        return Roles::canManage(static::currentRole(), static::managedByRoles());
    }

    public static function canEdit(Model $record): bool
    {
        return Roles::canManage(static::currentRole(), static::managedByRoles());
    }

    public static function canDelete(Model $record): bool
    {
        return Roles::canManage(static::currentRole(), static::managedByRoles());
    }

    public static function canDeleteAny(): bool
    {
        return Roles::canManage(static::currentRole(), static::managedByRoles());
    }
}
