<?php

declare(strict_types=1);

// Genera lang/vendor/<namespace>/es/<grupo>.php con solo las frases de Filament que
// pasan de "usted" a "tú" (ver CLAUDE.md).
// Uso: make lang-es. Lo corre `make install`. Volver a correrlo después de actualizar Filament.
// Falla si alguna frase del mapa no aparece (para detectar cambios de Filament).

$packages = [
    'filament-panels' => 'vendor/filament/filament/resources/lang/es',
    'filament-actions' => 'vendor/filament/actions/resources/lang/es',
    'filament-tables' => 'vendor/filament/tables/resources/lang/es',
    'filament-forms' => 'vendor/filament/forms/resources/lang/es',
    'filament-query-builder' => 'vendor/filament/query-builder/resources/lang/es',
];

$map = [
    // Login y 2FA
    'Entre a su cuenta' => 'Inicia sesión en tu cuenta',
    '¿Ha olvidado su contraseña?' => '¿Olvidaste tu contraseña?',
    'Verifique su identidad' => 'Verifica tu identidad',
    'Para continuar con el inicio de sesión, deberá verificar su identidad.' => 'Para continuar con el inicio de sesión, verifica tu identidad.',
    'Demasiados intentos. Intente de nuevo en :seconds segundos.' => 'Demasiados intentos. Intenta de nuevo en :seconds segundos.',
    'Intente de nuevo en :seconds segundos.' => 'Intenta de nuevo en :seconds segundos.',
    'Utilice una aplicación segura para generar un código temporal para verificar el inicio de sesión.' => 'Usa una aplicación segura para generar un código temporal y verificar el inicio de sesión.',
    'Use un código de su aplicación de autenticación' => 'Usa un código de tu aplicación de autenticación',
    'Ingrese el código de 6 dígitos de la aplicación de autenticación' => 'Ingresa el código de 6 dígitos de la aplicación de autenticación',
    'Use un código de recuperación en su lugar' => 'Usa un código de recuperación',
    'O bien, ingrese un código de recuperación' => 'O ingresa un código de recuperación',
    'Reciba un código temporal en su correo electrónico para verificar su identidad durante el inicio de sesión.' => 'Recibe un código temporal en tu correo para verificar tu identidad al iniciar sesión.',
    'Enviar un código a su correo electrónico' => 'Enviar un código a tu correo',
    'Ingrese el código de 6 dígitos que le enviamos por correo electrónico' => 'Ingresa el código de 6 dígitos que te enviamos por correo',
    'Ingrese el código de 6 dígitos que te enviamos por correo electrónico' => 'Ingresa el código de 6 dígitos que te enviamos por correo',
    'Aquí está su código de inicio de sesión' => 'Tu código para iniciar sesión',
    'Su código de inicio de sesión es: :code' => 'Tu código para iniciar sesión es: :code',
    'Demasiados intentos. Por favor intente más tarde.' => 'Demasiados intentos. Intenta más tarde.',
    // Configurar y desactivar 2FA
    '2FA agrega una capa adicional de seguridad a su cuenta al requerir una segunda forma de verificación al iniciar sesión.' => 'La verificación en dos pasos agrega una capa de seguridad a tu cuenta: además de la contraseña, se pide un segundo código al iniciar sesión.',
    'Escanée este código QR con su aplicación de autenticación:' => 'Escanea este código QR con tu aplicación de autenticación:',
    'O ingrese este código manualmente:' => 'O ingresa este código manualmente:',
    'Guarde los siguientes códigos de recuperación en un lugar seguro. Solo se mostrarán una vez, y los necesitará si pierde el acceso a su aplicación de autenticación:' => 'Guarda estos códigos de recuperación en un lugar seguro. Solo se muestran una vez y los vas a necesitar si pierdes el acceso a tu aplicación de autenticación:',
    'Necesitará ingresar el código de 6 dígitos de su aplicación de autenticación cada vez que inicie sesión o realice acciones sensibles.' => 'Vas a tener que ingresar el código de 6 dígitos de tu aplicación de autenticación cada vez que inicies sesión o hagas acciones sensibles.',
    'Usted necesitará ingresar el código de 6 dígitos que le enviamos por correo electrónico cada vez que inicie sesión o realice acciones sensibles. Revise su correo electrónico para encontrar el código de 6 dígitos y completar la configuración.' => 'Vas a tener que ingresar el código de 6 dígitos que te enviamos por correo cada vez que inicies sesión o hagas acciones sensibles. Revisa tu correo para encontrar el código y completar la configuración.',
    'Si pierde sus códigos de recuperación, puede regenerarlos aquí. Sus códigos de recuperación antiguos se invalidarán inmediatamente.' => 'Si pierdes tus códigos de recuperación, puedes generar unos nuevos aquí. Los anteriores dejan de funcionar enseguida.',
    'Introduzca su contraseña actual' => 'Ingresa tu contraseña actual',
    '¿Seguro que quiere dejar de usar la aplicación de autenticación? Deshabilitarla eliminará una capa adicional de seguridad de su cuenta.' => '¿Seguro que quieres dejar de usar la aplicación de autenticación? Tu cuenta va a perder una capa de seguridad.',
    '¿Seguro que desea dejar de recibir códigos de verificación por correo? Desactivar esta opción eliminará una capa adicional de seguridad de su cuenta.' => '¿Seguro que quieres dejar de recibir códigos por correo? Tu cuenta va a perder una capa de seguridad.',
    // Perfil y cambio de email
    'Por seguridad, por favor confirme su contraseña para continuar.' => 'Por seguridad, confirma tu contraseña para continuar.',
    'Se ha enviado una solicitud para cambiar su dirección de correo electrónico a :email. Por favor, revise su correo para confirmar el cambio.' => 'Te enviamos un correo a :email para confirmar el cambio de dirección. Revisa tu correo para terminar.',
    'Demasiados intentos. Por favor intente nuevamente en :seconds segundos.' => 'Demasiados intentos. Intenta de nuevo en :seconds segundos.',
    'Por favor intente nuevamente en :seconds segundos.' => 'Intenta de nuevo en :seconds segundos.',
    'Su dirección de correo electrónico ha sido cambiada con éxito a :email.' => 'Tu dirección de correo se cambió a :email.',
    'Su dirección de correo electrónico está siendo cambiada' => 'Se está cambiando tu dirección de correo',
    'Hemos recibido una solicitud para cambiar la dirección de correo electrónico asociada a su cuenta. Se utilizó su contraseña para confirmar el cambio.' => 'Recibimos una solicitud para cambiar el correo de tu cuenta. Se usó tu contraseña para confirmarla.',
    'Una vez verificada, la nueva dirección de correo electrónico en su cuenta será: :email.' => 'Cuando se verifique, el nuevo correo de tu cuenta va a ser: :email.',
    'Usted puede bloquear el cambio antes de que se verifique haciendo clic en el botón de abajo.' => 'Puedes bloquear el cambio antes de que se verifique con el botón de abajo.',
    'Si usted no ha realizado esta solicitud, póngase en contacto con nosotros de inmediato.' => 'Si no fuiste tú, comunícate con nosotros de inmediato.',
    // Restablecer contraseña y verificación de email
    'Restablecer su contraseña' => 'Restablece tu contraseña',
    'Si su cuenta no existe, no recibirá el correo electrónico.' => 'Si tu cuenta no existe, no vas a recibir el correo.',
    'Verifique su dirección de correo electrónico' => 'Verifica tu dirección de correo',
    'Hemos enviado un correo electrónico a :email con instrucciones sobre cómo verificar su dirección de correo electrónico.' => 'Te enviamos un correo a :email con instrucciones para verificar tu dirección.',
    'iniciar sesión en su cuenta' => 'iniciar sesión en tu cuenta',
    // Acciones y tablas
    'Su exportación ha comenzado y se procesará 1 fila en segundo plano.|Su exportación ha comenzado y se procesarán :count filas en segundo plano.' => 'Tu exportación comenzó y se va a procesar 1 fila en segundo plano.|Tu exportación comenzó y se van a procesar :count filas en segundo plano.',
    'Su importación ha comenzado y se procesará 1 fila en segundo plano.|Su importación ha comenzado y se procesarán :count filas en segundo plano.' => 'Tu importación comenzó y se va a procesar 1 fila en segundo plano.|Tu importación comenzó y se van a procesar :count filas en segundo plano.',
    'Usted no tiene permiso para eliminar :count.' => 'No tienes permiso para eliminar :count.',
    'Usted no tiene permiso para restaurar :count.' => 'No tienes permiso para restaurar :count.',
    'No hay opciones que coincidan con su búsqueda.' => 'No hay opciones que coincidan con tu búsqueda.',
    'No existen bloques que coincidan con su búsqueda.' => 'No hay bloques que coincidan con tu búsqueda.',
    'No hay resultados que coincidan con su búsqueda.' => 'No hay resultados que coincidan con tu búsqueda.',
    'No se encontraron coincidencias con su búsqueda.' => 'No se encontraron coincidencias con tu búsqueda.',
    'No se recomienda editar archivos SVG ya que puede provocar una pérdida de calidad al escalar.\n ¿Está seguro de que desea continuar?' => 'No se recomienda editar archivos SVG porque pueden perder calidad al escalar.\n ¿Seguro que quieres continuar?',
    'Usted ha alcanzado el límite de :count reglas.' => 'Llegaste al límite de :count reglas.',
];

// Frases de varias líneas (heredoc en el original): se buscan sin espacios de más.
$normalize = fn (string $s): string => trim(preg_replace('/\s+/', ' ', $s));
$multiline = [
    'Usted necesitará una aplicación como Google Authenticator' => 'Vas a necesitar una aplicación como Google Authenticator',
];

$used = [];

function walk(array $lines, array $map, array $multiline, callable $normalize, array &$used): array
{
    $out = [];
    foreach ($lines as $key => $value) {
        if (is_array($value)) {
            $sub = walk($value, $map, $multiline, $normalize, $used);
            if ($sub !== []) {
                $out[$key] = $sub;
            }
        } elseif (is_string($value)) {
            if (isset($map[$value])) {
                $out[$key] = $map[$value];
                $used[$value] = true;
            } else {
                foreach ($multiline as $from => $to) {
                    if (str_contains($value, $from)) {
                        $out[$key] = str_replace($from, $to, $value);
                        $used[$from] = true;
                    }
                }
            }
        }
    }

    return $out;
}

foreach ($packages as $namespace => $dir) {
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $file) {
        $group = substr($file->getPathname(), strlen($dir) + 1, -4);
        $override = walk(require $file->getPathname(), $map, $multiline, $normalize, $used);
        if ($override === []) {
            continue;
        }
        $target = "lang/vendor/{$namespace}/es/{$group}.php";
        @mkdir(dirname($target), 0755, true);
        file_put_contents($target, "<?php\n\n// Español neutro con \"tú\": reemplaza solo estas frases de Filament (el resto viene del paquete).\n// Generado por scripts/lang-es-tu.php (make lang-es).\n\nreturn ".var_export($override, true).";\n");
        echo "{$target}\n";
    }
}

// Textos de Laravel publicados en lang/ (laravel-lang): reemplazo exacto e idempotente.
$appFiles = [
    'lang/es/auth.php' => [
        "'Demasiados intentos de acceso. Por favor intente nuevamente en :seconds segundos.'" => "'Demasiados intentos de acceso. Intenta de nuevo en :seconds segundos.'",
    ],
    'lang/es/passwords.php' => [
        "'Su contraseña ha sido restablecida.'" => "'Tu contraseña se restableció.'",
        "'Le hemos enviado por correo electrónico el enlace para restablecer su contraseña.'" => "'Te enviamos por correo el enlace para restablecer tu contraseña.'",
    ],
    'lang/es/actions.php' => [
        "'Haga clic para copiar'" => "'Haz clic para copiar'",
    ],
    'lang/es.json' => [
        '"Haga clic para copiar"' => '"Haz clic para copiar"',
        '"Si no ha creado una cuenta, no se requiere ninguna acción adicional."' => '"Si no creaste una cuenta, no tienes que hacer nada."',
        '"Si no ha solicitado el restablecimiento de contraseña, omita este mensaje de correo electrónico."' => '"Si no pediste restablecer tu contraseña, ignora este correo."',
        '"Si está teniendo problemas al hacer clic en el botón \\":actionText\\", copie y pegue la URL de abajo\\nen su navegador web:"' => '"Si no puedes hacer clic en el botón \\":actionText\\", copia y pega esta dirección\\nen tu navegador:"',
        '"Por favor, haga clic en el botón de abajo para verificar su dirección de correo electrónico."' => '"Haz clic en el botón de abajo para verificar tu dirección de correo."',
        '"Restablezca su contraseña"' => '"Restablece tu contraseña"',
        '"Confirme su correo electrónico"' => '"Verificar correo"',
        '"Verifique su dirección de correo electrónico"' => '"Verifica tu dirección de correo"',
        '"Ha recibido este mensaje porque se solicitó un restablecimiento de contraseña para su cuenta."' => '"Recibes este correo porque se pidió restablecer la contraseña de tu cuenta."',
    ],
];

$failedApp = [];
foreach ($appFiles as $file => $replacements) {
    $content = file_get_contents($file);
    foreach ($replacements as $from => $to) {
        if (str_contains($content, $from)) {
            $content = str_replace($from, $to, $content);
        } elseif (! str_contains($content, $to)) {
            $failedApp[] = "{$file}: {$from}";
        }
    }
    file_put_contents($file, $content);
}

$missing = array_diff(array_keys($map + $multiline), array_keys($used));
$missing = [...$missing, ...$failedApp];
if ($missing !== []) {
    fwrite(STDERR, "No se encontraron:\n- ".implode("\n- ", $missing)."\n");
    exit(1);
}
