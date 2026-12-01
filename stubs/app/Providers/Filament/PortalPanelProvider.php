<?php

declare(strict_types=1);

namespace App\Providers\Filament;

use App\Providers\Filament\Concerns\ConfiguresPanel;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Widgets\AccountWidget;

/**
 * Panel /portal: "mi espacio" para quienes no administran (docentes,
 * colaboradores...). Pocas pantallas, pensado para el celular. 2FA opcional.
 */
class PortalPanelProvider extends PanelProvider
{
    use ConfiguresPanel;

    public function panel(Panel $panel): Panel
    {
        return $this->configureBase($panel, requireMultiFactor: false)
            ->id('portal')
            ->path('portal')
            ->colors([
                'primary' => Color::Indigo,
                'gray' => Color::Stone,
            ])
            ->topNavigation()
            ->discoverResources(in: app_path('Filament/Portal/Resources'), for: 'App\Filament\Portal\Resources')
            ->discoverPages(in: app_path('Filament/Portal/Pages'), for: 'App\Filament\Portal\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Portal/Widgets'), for: 'App\Filament\Portal\Widgets')
            ->widgets([
                AccountWidget::class,
            ]);
    }
}
