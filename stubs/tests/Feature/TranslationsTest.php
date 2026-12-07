<?php

declare(strict_types=1);

use Illuminate\Support\Arr;

/**
 * Cada clave de traducción existe en todos los idiomas habilitados. Si se
 * agrega un texto en inglés y falta en español (o al revés), este test falla.
 */
function translationKeys(string $locale): array
{
    $keys = [];

    foreach (glob(lang_path("{$locale}/*.php")) as $file) {
        $group = basename($file, '.php');
        $keys = [...$keys, ...array_map(
            fn (string $key): string => "{$group}.{$key}",
            array_keys(Arr::dot(require $file)),
        )];
    }

    $json = lang_path("{$locale}.json");
    if (is_file($json)) {
        $keys = [...$keys, ...array_map(
            fn (string $key): string => "json:{$key}",
            array_keys(json_decode(file_get_contents($json), true)),
        )];
    }

    sort($keys);

    return $keys;
}

test('tiene las mismas claves de traducción en todos los idiomas habilitados', function (string $locale) {
    $reference = translationKeys('en');
    $keys = translationKeys($locale);

    expect(array_values(array_diff($reference, $keys)))->toBe([], "Missing in {$locale}")
        ->and(array_values(array_diff($keys, $reference)))->toBe([], "Only in {$locale}");
})->with(array_values(array_filter(
    array_map('basename', glob(__DIR__.'/../../lang/*', GLOB_ONLYDIR)),
    // lang/vendor guarda reemplazos de traducciones de paquetes, no es un idioma.
    fn (string $dir): bool => $dir !== 'vendor',
)));
