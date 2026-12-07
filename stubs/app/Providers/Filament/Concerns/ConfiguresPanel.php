<?php

declare(strict_types=1);

namespace App\Providers\Filament\Concerns;

use App\Filament\Pages\Auth\AcceptInvitation;
use App\Http\Middleware\Authenticate;
use App\Http\Middleware\SetLocale;
use App\Http\Middleware\ValidateInvitationLink;
use Filament\Actions\Action;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Auth\MultiFactor\Email\EmailAuthentication;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/**
 * Lo que comparten todos los paneles: login sin registro abierto, recuperación
 * de contraseña, perfil propio, 2FA (app TOTP con códigos de recuperación o
 * código por email), idioma por usuario y el selector de idioma en el menú.
 */
trait ConfiguresPanel
{
    protected function configureBase(Panel $panel, bool $requireMultiFactor): Panel
    {
        return $panel
            ->brandName(fn (): string => config('app.name'))
            ->login()
            ->passwordReset()
            ->profile(isSimple: false)
            ->multiFactorAuthentication([
                AppAuthentication::make()->recoverable(),
                EmailAuthentication::make(),
            ], isRequired: $requireMultiFactor)
            ->userMenuItems($this->localeMenuItems())
            // Aceptar una invitación (sin login: el link es firmado). Nombre de la
            // ruta: filament.{panel}.invitation.accept.
            ->routes(fn () => Route::get('/invitation/{user}', AcceptInvitation::class)
                ->middleware(['throttle:20,1', ValidateInvitationLink::class])
                ->name('invitation.accept'))
            ->sidebarCollapsibleOnDesktop()
            ->unsavedChangesAlerts()
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                SetLocale::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }

    /**
     * Una entrada por idioma habilitado, salvo el que está en uso.
     *
     * @return array<Action>
     */
    protected function localeMenuItems(): array
    {
        /** @var array<string, string> $locales */
        $locales = config('starter.locales');

        return collect($locales)
            ->map(fn (string $name, string $locale): Action => Action::make("locale_{$locale}")
                ->label($name)
                ->icon('heroicon-o-language')
                ->url(fn (): string => route('locale.switch', $locale))
                ->visible(fn (): bool => app()->getLocale() !== $locale))
            ->values()
            ->all();
    }
}
