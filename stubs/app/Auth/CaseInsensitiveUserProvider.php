<?php

declare(strict_types=1);

namespace App\Auth;

use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Contracts\Auth\Authenticatable;

/**
 * Busca el usuario por email sin distinguir mayúsculas: los emails se guardan
 * en minúsculas (User::email), y quien escribe "Ana@Example.org" al iniciar
 * sesión o al pedir otra contraseña tiene que encontrarse igual.
 */
class CaseInsensitiveUserProvider extends EloquentUserProvider
{
    /**
     * @param  array<string, mixed>  $credentials
     */
    public function retrieveByCredentials(array $credentials): ?Authenticatable
    {
        if (isset($credentials['email']) && is_string($credentials['email'])) {
            $credentials['email'] = mb_strtolower(trim($credentials['email']));
        }

        return parent::retrieveByCredentials($credentials);
    }
}
