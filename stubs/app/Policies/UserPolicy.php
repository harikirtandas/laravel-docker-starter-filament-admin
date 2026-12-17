<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class UserPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('view_any:user');
    }

    public function view(AuthUser $authUser): bool
    {
        return $authUser->can('view:user');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('create:user');
    }

    public function update(AuthUser $authUser, User $user): bool
    {
        return $authUser->can('update:user') && self::canTouch($authUser, $user);
    }

    public function delete(AuthUser $authUser, User $user): bool
    {
        return $authUser->can('delete:user') && self::canTouch($authUser, $user);
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('delete_any:user');
    }

    public function restore(AuthUser $authUser): bool
    {
        return $authUser->can('restore:user');
    }

    public function forceDelete(AuthUser $authUser): bool
    {
        return $authUser->can('force_delete:user');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('force_delete_any:user');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('restore_any:user');
    }

    public function replicate(AuthUser $authUser): bool
    {
        return $authUser->can('replicate:user');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('reorder:user');
    }

    /**
     * Nadie que no sea super_admin puede editar ni borrar a un super_admin (ni
     * cambiarle la contraseña, el email o el 2FA): sería tomar su cuenta.
     * super_admin pasa por Gate::after: esta regla también se evalúa para él.
     */
    private static function canTouch(AuthUser $authUser, User $user): bool
    {
        return ! self::isSuperAdmin($user) || ($authUser instanceof User && self::isSuperAdmin($authUser));
    }

    private static function isSuperAdmin(User $user): bool
    {
        return $user->hasRole(config('filament-shield.super_admin.name'));
    }
}
