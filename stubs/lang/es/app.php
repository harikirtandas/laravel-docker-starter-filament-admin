<?php

declare(strict_types=1);

return [

    'navigation' => [
        'access' => 'Accesos y auditoría',
    ],

    'panels' => [
        'go_to_admin' => 'Ir a Administración',
        'go_to_portal' => 'Ir al Portal',
    ],

    'users' => [
        'label' => 'usuario',
        'plural_label' => 'usuarios',
        'sections' => [
            'account' => 'Cuenta',
            'access' => 'Acceso y preferencias',
        ],
        'fields' => [
            'name' => 'Nombre',
            'email' => 'Email',
            'password' => 'Contraseña',
            'is_active' => 'Activo',
            'roles' => 'Roles',
            'locale' => 'Idioma',
            'timezone' => 'Zona horaria',
            'mfa' => '2FA',
            'created_at' => 'Alta',
        ],
        'helpers' => [
            'password_keep' => 'Déjala vacía para mantener la contraseña actual.',
            'is_active' => 'Un usuario inactivo no puede entrar a ningún panel.',
            'locale_auto' => 'Idioma del navegador',
        ],
        'actions' => [
            'reset_mfa' => 'Restablecer 2FA',
            'reset_mfa_confirm' => 'La persona va a tener que configurar de nuevo la verificación en dos pasos la próxima vez que entre.',
            'reset_mfa_done' => 'Se restableció la verificación en dos pasos.',
        ],
    ],

    'activity' => [
        'label' => 'actividad',
        'plural_label' => 'auditoría',
        'system' => 'Sistema',
        'fields' => [
            'created_at' => 'Fecha',
            'log_name' => 'Registro',
            'event' => 'Evento',
            'subject' => 'Objeto',
            'causer' => 'Usuario',
            'description' => 'Descripción',
            'changes' => 'Cambios',
            'old' => 'Antes',
            'new' => 'Después',
            'properties' => 'Contexto',
        ],
    ],

];
