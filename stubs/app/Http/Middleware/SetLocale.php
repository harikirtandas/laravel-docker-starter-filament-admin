<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

/**
 * Elige el idioma de la request, en este orden:
 * 1. la preferencia guardada del usuario (users.locale),
 * 2. la elegida en esta sesión (antes de loguearse),
 * 3. el idioma del navegador (Accept-Language), si está habilitado,
 * 4. el primero de config('starter.locales').
 */
class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        App::setLocale(self::resolve($request));

        return $next($request);
    }

    public static function resolve(Request $request): string
    {
        $supported = array_keys(config('starter.locales'));

        $candidates = [
            $request->user()?->locale,
            $request->hasSession() ? $request->session()->get('locale') : null,
            $request->getPreferredLanguage($supported),
        ];

        foreach ($candidates as $locale) {
            if (is_string($locale) && in_array($locale, $supported, true)) {
                return $locale;
            }
        }

        return $supported[0];
    }
}
