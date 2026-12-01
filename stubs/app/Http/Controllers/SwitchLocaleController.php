<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Cambia el idioma de la interfaz. Lo guarda en la sesión y, si hay usuario
 * logueado, también en users.locale para que lo siga en otros dispositivos.
 */
class SwitchLocaleController
{
    public function __invoke(Request $request, string $locale): RedirectResponse
    {
        abort_unless(array_key_exists($locale, config('starter.locales')), 404);

        $request->session()->put('locale', $locale);
        $request->user()?->update(['locale' => $locale]);

        return redirect()->back(fallback: '/');
    }
}
