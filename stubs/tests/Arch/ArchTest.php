<?php

declare(strict_types=1);

arch('no quedan helpers de depuración')
    ->expect(['dd', 'dump', 'ddd', 'ray', 'var_dump', 'print_r', 'die'])
    ->not->toBeUsed();

arch('el código de App usa strict_types')
    ->expect('App')
    ->toUseStrictTypes();

arch('los modelos no dependen de clases de interfaz de Filament')
    ->expect('App\Models')
    ->not->toUse([
        'Filament\Resources',
        'Filament\Tables',
        'Filament\Forms',
        'Filament\Schemas',
        'Filament\Actions',
    ]);

arch('las policies se llaman *Policy')
    ->expect('App\Policies')
    ->toHaveSuffix('Policy');

arch('env() solo se usa en los archivos de config')
    ->expect('env')
    ->toOnlyBeUsedIn('config');
