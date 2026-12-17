<?php

declare(strict_types=1);

// Textos propios de la app. Claves en inglés; cada clave existe también en lang/es/app.php
// (lo verifica tests/Feature/TranslationsTest.php).

return [

    'navigation' => [
        'access' => 'Access & audit',
    ],

    'panels' => [
        'go_to_admin' => 'Go to Administration',
        'go_to_portal' => 'Go to Portal',
    ],

    'users' => [
        'label' => 'user',
        'plural_label' => 'users',
        'sections' => [
            'account' => 'Account',
            'access' => 'Access and preferences',
        ],
        'fields' => [
            'name' => 'Name',
            'email' => 'Email',
            'password' => 'Password',
            'is_active' => 'Active',
            'roles' => 'Roles',
            'locale' => 'Language',
            'timezone' => 'Time zone',
            'mfa' => '2FA',
            'created_at' => 'Created',
        ],
        'helpers' => [
            'password_keep' => 'Leave blank to keep the current password.',
            'is_active' => 'Inactive users cannot sign in to any panel.',
            'locale_auto' => 'Browser language',
        ],
        'actions' => [
            'reset_mfa' => 'Reset 2FA',
            'reset_mfa_confirm' => 'The user will have to set up two-factor authentication again the next time they sign in.',
            'reset_mfa_done' => 'Two-factor authentication was reset.',
        ],
    ],

    'activity' => [
        'label' => 'activity',
        'plural_label' => 'audit log',
        'system' => 'System',
        'fields' => [
            'created_at' => 'Date',
            'log_name' => 'Log',
            'event' => 'Event',
            'subject' => 'Record',
            'causer' => 'User',
            'description' => 'Description',
            'changes' => 'Changes',
            'old' => 'Before',
            'new' => 'After',
            'properties' => 'Context',
        ],
    ],

];
