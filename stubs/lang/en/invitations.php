<?php

declare(strict_types=1);

return [
    'mail' => [
        'subject' => 'Your invitation to :institution',
        'greeting' => 'Hello!',
        'intro' => 'You have been invited to the :institution management platform. Choose your password to activate your account.',
        'action' => 'Choose my password',
        'expires' => 'This link is valid for :days days and can be used only once.',
        'ignore' => 'If you were not expecting this invitation, you can ignore this email.',
    ],
    'page' => [
        'title' => 'Activate your account',
        'heading' => 'Welcome',
        'subheading' => 'Choose a password to activate your account.',
        'submit' => 'Activate my account',
        'invalid' => 'This invitation link is no longer valid. Ask for a new one.',
        'done' => 'Your account is active.',
    ],
    'fields' => [
        'email' => 'Email',
        'send_invitation' => 'Send an invitation by email',
        'send_invitation_help' => 'The person chooses their own password. Turn it off to set one now.',
        'invitation' => 'Invitation',
    ],
    'status' => [
        'pending' => 'Pending',
        'accepted' => 'Accepted',
    ],
    'actions' => [
        'resend' => 'Resend invitation',
        'resend_confirm' => 'A new link will be sent. Previous links will stop working.',
        'sent' => 'Invitation sent.',
    ],
];
