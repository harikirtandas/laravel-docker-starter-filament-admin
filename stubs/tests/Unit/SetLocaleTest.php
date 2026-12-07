<?php

declare(strict_types=1);

use App\Http\Middleware\SetLocale;
use Illuminate\Http\Request;

test('usa el primer idioma habilitado como respaldo', function () {
    config(['starter.locales' => ['es' => 'Español', 'en' => 'English']]);

    $request = Request::create('/', server: ['HTTP_ACCEPT_LANGUAGE' => 'fr-FR']);

    expect(SetLocale::resolve($request))->toBe('es');
});
