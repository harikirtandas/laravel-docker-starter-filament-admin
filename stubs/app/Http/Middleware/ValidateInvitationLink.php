<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

/**
 * Valida la firma y el vencimiento del link de invitación. Si no sirve, manda
 * al login con un aviso claro, en lugar del 403 genérico del middleware `signed`.
 * Que el link no se haya usado ni reemplazado lo verifica AcceptInvitation.
 */
class ValidateInvitationLink
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->hasValidSignature()) {
            Notification::make()->title(__('invitations.page.invalid'))->danger()->persistent()->send();

            return redirect()->to(Filament::getLoginUrl());
        }

        // La página se ve en el idioma del usuario invitado (el mismo del email),
        // salvo que ya haya elegido otro en esta sesión.
        $user = $request->route('user');
        $locale = $user instanceof User ? $user->locale : null;

        if ($locale !== null && array_key_exists($locale, config('starter.locales')) && ! $request->session()->has('locale')) {
            $request->session()->put('locale', $locale);
            App::setLocale($locale);
        }

        return $next($request);
    }
}
