<?php

declare(strict_types=1);

namespace App\Listeners;

use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/**
 * Registra ingresos, salidas e intentos fallidos en un log de auditoría
 * aparte (`auth`), con IP y user agent. Para un intento fallido se guarda el
 * email probado, nunca la contraseña.
 *
 * No hace falta registrarlo: Laravel descubre solo los listeners de
 * app/Listeners por el tipo del evento en cada método handle*().
 */
class LogAuthenticationActivity
{
    public function __construct(private readonly Request $request) {}

    public function handleLogin(Login $event): void
    {
        $this->log('login', $event->user);
    }

    public function handleLogout(Logout $event): void
    {
        $this->log('logout', $event->user);
    }

    public function handleFailed(Failed $event): void
    {
        activity('auth')
            ->event('failed')
            ->withProperties($this->context() + ['email' => $event->credentials['email'] ?? null])
            ->log('failed');
    }

    private function log(string $event, ?Authenticatable $user): void
    {
        if (! $user instanceof Model) {
            return;
        }

        activity('auth')
            ->event($event)
            ->causedBy($user)
            ->performedOn($user)
            ->withProperties($this->context())
            ->log($event);
    }

    /**
     * @return array{ip: ?string, user_agent: ?string}
     */
    private function context(): array
    {
        return [
            'ip' => $this->request->ip(),
            'user_agent' => $this->request->userAgent(),
        ];
    }
}
