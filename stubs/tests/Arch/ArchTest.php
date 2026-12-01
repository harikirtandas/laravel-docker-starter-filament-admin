<?php

declare(strict_types=1);

arch('no debugging helpers left behind')
    ->expect(['dd', 'dump', 'ddd', 'ray', 'var_dump', 'print_r', 'die'])
    ->not->toBeUsed();

arch('app code uses strict types')
    ->expect('App')
    ->toUseStrictTypes();

arch('models do not depend on Filament UI classes')
    ->expect('App\Models')
    ->not->toUse([
        'Filament\Resources',
        'Filament\Tables',
        'Filament\Forms',
        'Filament\Schemas',
        'Filament\Actions',
    ]);

arch('policies are named *Policy')
    ->expect('App\Policies')
    ->toHaveSuffix('Policy');

arch('no env() outside config files')
    ->expect('env')
    ->toOnlyBeUsedIn('config');
