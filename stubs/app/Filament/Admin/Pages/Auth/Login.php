<?php

declare(strict_types=1);

namespace App\Filament\Admin\Pages\Auth;

use App\Models\User;
use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Facades\Filament;
use Illuminate\Contracts\Auth\Authenticatable;

/**
 * Login de /admin. Acepta también a quien solo puede usar el Portal: sin esto,
 * un docente que entra por /admin/login recibe "credenciales incorrectas" con
 * la contraseña correcta. Después del login, el middleware Authenticate lo
 * manda a /portal; el acceso a /admin sigue decidiéndolo canAccessPanel().
 */
class Login extends BaseLogin
{
    protected function isUserAllowedToAccessPanel(Authenticatable $user): bool
    {
        return parent::isUserAllowedToAccessPanel($user)
            || ($user instanceof User && $user->canAccessPanel(Filament::getPanel('portal')));
    }
}
