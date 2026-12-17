<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use Spatie\Permission\Models\Role;

/**
 * Pantalla de roles de Shield (/admin/shield/roles). Los permisos salen de
 * config('filament-shield.resources.manage').
 */
class RolePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('view_any:role');
    }

    public function view(User $user, Role $role): bool
    {
        return $user->can('view:role');
    }

    public function create(User $user): bool
    {
        return $user->can('create:role');
    }

    public function update(User $user, Role $role): bool
    {
        return $user->can('update:role') && (! self::isSuperAdminRole($role) || self::isSuperAdmin($user));
    }

    public function delete(User $user, Role $role): bool
    {
        return $user->can('delete:role') && ! self::isSuperAdminRole($role);
    }

    /**
     * El rol super_admin solo lo edita super_admin, y nadie lo borra (la
     * plataforma depende de él). super_admin pasa por Gate::after
     * (intercept_gate): estas reglas también valen para él.
     */
    private static function isSuperAdminRole(Role $role): bool
    {
        return $role->name === config('filament-shield.super_admin.name');
    }

    private static function isSuperAdmin(User $user): bool
    {
        return $user->hasRole(config('filament-shield.super_admin.name'));
    }
}
