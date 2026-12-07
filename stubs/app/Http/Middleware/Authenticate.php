<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\User;
use Filament\Facades\Filament;
use Filament\Http\Middleware\Authenticate as FilamentAuthenticate;
use Illuminate\Http\Exceptions\HttpResponseException;

/**
 * Igual que el de Filament, pero quien no puede usar el panel actual y sí el
 * Portal (faculty, collaborator) va a /portal en lugar de recibir un 403.
 * Inactivos y usuarios sin rol siguen recibiendo 403.
 */
class Authenticate extends FilamentAuthenticate
{
    protected function authenticate($request, array $guards): void
    {
        $user = Filament::auth()->user();
        $panel = Filament::getCurrentOrDefaultPanel();
        $portal = Filament::getPanel('portal');

        if (
            $user instanceof User
            && $panel?->getId() !== $portal->getId()
            && ! $user->canAccessPanel($panel)
            && $user->canAccessPanel($portal)
        ) {
            throw new HttpResponseException(redirect()->to($portal->getUrl()));
        }

        parent::authenticate($request, $guards);
    }
}
