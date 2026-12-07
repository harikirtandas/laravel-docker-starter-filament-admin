<?php

declare(strict_types=1);

/*
| Configuración propia del starter. Lo específico de cada institución va en
| .env o en seeders, nunca en el código.
*/

return [

    // Idiomas habilitados en la interfaz (código => nombre en su propio idioma).
    // El primero es el idioma por defecto si no hay preferencia del usuario ni
    // del navegador.
    'locales' => [
        'en' => 'English',
        'es' => 'Español',
    ],

    // Roles que pueden entrar al panel /admin. El resto de los roles solo ve /portal.
    // Cada proyecto suma los suyos (por ejemplo: 'director', 'staff').
    'admin_roles' => array_filter(explode(',', env('ADMIN_ROLES', 'super_admin'))),

    // Días que vale el link de una invitación (App\Actions\Users\InviteUser).
    'invitation_days' => 7,

];
