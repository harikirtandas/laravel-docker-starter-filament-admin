<?php

declare(strict_types=1);

namespace App\Providers\Filament;

use App\Filament\Admin\Pages\Auth\Login;
use App\Providers\Filament\Concerns\ConfiguresPanel;
use BezhanSalleh\FilamentShield\FilamentShieldPlugin;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Widgets\AccountWidget;

/**
 * Panel /admin: dirección y equipo administrativo. 2FA obligatorio.
 * Quién entra lo decide User::canAccessPanel() con config('starter.admin_roles');
 * quien solo puede usar el Portal es redirigido ahí (App\Http\Middleware\Authenticate).
 */
class AdminPanelProvider extends PanelProvider
{
    use ConfiguresPanel;

    public function panel(Panel $panel): Panel
    {
        return $this->configureBase($panel, requireMultiFactor: true)
            ->default()
            ->id('admin')
            ->path('admin')
            ->login(Login::class)
            ->colors([
                'primary' => Color::Amber,
                'gray' => Color::Stone,
            ])
            ->discoverResources(in: app_path('Filament/Admin/Resources'), for: 'App\Filament\Admin\Resources')
            ->discoverPages(in: app_path('Filament/Admin/Pages'), for: 'App\Filament\Admin\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Admin/Widgets'), for: 'App\Filament\Admin\Widgets')
            ->widgets([
                AccountWidget::class,
            ])
            ->plugins([
                // Roles y permisos, en el mismo grupo que usuarios y auditoría.
                FilamentShieldPlugin::make()
                    ->navigationGroup(fn (): string => __('app.navigation.access'))
                    ->navigationSort(20),
            ]);
    }
}
