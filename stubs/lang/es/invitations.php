<?php

declare(strict_types=1);

return [
    'mail' => [
        'subject' => 'Tu invitación a :institution',
        'greeting' => '¡Hola!',
        'intro' => 'Te invitaron a la plataforma de gestión de :institution. Elegí tu contraseña para activar tu cuenta.',
        'action' => 'Elegir mi contraseña',
        'expires' => 'Este link vale :days días y se puede usar una sola vez.',
        'ignore' => 'Si no esperabas esta invitación, podés ignorar este email.',
    ],
    'page' => [
        'title' => 'Activá tu cuenta',
        'heading' => 'Te damos la bienvenida',
        'subheading' => 'Elegí una contraseña para activar tu cuenta.',
        'submit' => 'Activar mi cuenta',
        'invalid' => 'Este link de invitación ya no es válido. Pedí uno nuevo.',
        'done' => 'Tu cuenta está activa.',
    ],
    'fields' => [
        'send_invitation' => 'Enviar invitación por email',
        'send_invitation_help' => 'La persona elige su contraseña. Desactivalo para cargarla ahora.',
        'invitation' => 'Invitación',
    ],
    'status' => [
        'pending' => 'Pendiente',
        'accepted' => 'Aceptada',
    ],
    'actions' => [
        'resend' => 'Reenviar invitación',
        'resend_confirm' => 'Se va a mandar un link nuevo. Los anteriores dejan de funcionar.',
        'sent' => 'Invitación enviada.',
    ],
];
