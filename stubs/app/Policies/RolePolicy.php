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
        return $user->can('update:role');
    }

    public function delete(User $user, Role $role): bool
    {
        return $user->can('delete:role');
    }
}
