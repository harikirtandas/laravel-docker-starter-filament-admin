<?php

declare(strict_types=1);

namespace App\Providers\Filament\Concerns;

use App\Filament\Pages\Auth\AcceptInvitation;
use App\Http\Middleware\Authenticate;
use App\Http\Middleware\SetLocale;
use App\Http\Middleware\ValidateInvitationLink;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Auth\MultiFactor\Email\EmailAuthentication;
use Filament\Facades\Filament;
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
 * código por email), idioma por usuario, el selector de idioma en el menú y el
 * enlace al otro panel para quien puede usar los dos.
 */
trait ConfiguresPanel
{
    /**
     * Paneles a los que se puede saltar desde el menú de usuario, con su ícono.
     *
     * @var array<string, string>
     */
    private const SWITCHABLE_PANELS = [
        'admin' => 'heroicon-o-building-office-2',
        'portal' => 'heroicon-o-home',
    ];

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
            ->userMenuItems([...$this->panelSwitchMenuItems(), ...$this->localeMenuItems()])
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
     * "Ir a Administración" / "Ir al Portal": solo en el otro panel y si la
     * persona puede entrar a él (User::canAccessPanel).
     *
     * @return array<Action>
     */
    protected function panelSwitchMenuItems(): array
    {
        return collect(self::SWITCHABLE_PANELS)
            ->map(fn (string $icon, string $id): Action => Action::make("panel_{$id}")
                ->label(fn (): string => __("app.panels.go_to_{$id}"))
                ->icon($icon)
                ->url(fn (): string => Filament::getPanel($id)->getUrl() ?? '/')
                ->visible(function () use ($id): bool {
                    $user = auth()->user();

                    return $user instanceof User
                        && Filament::getCurrentPanel()?->getId() !== $id
                        && $user->canAccessPanel(Filament::getPanel($id));
                }))
            ->values()
            ->all();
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
