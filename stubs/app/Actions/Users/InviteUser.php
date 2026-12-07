<?php

declare(strict_types=1);

namespace App\Actions\Users;

use App\Models\User;
use App\Notifications\UserInvitation;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\URL;

/**
 * Manda (o reenvía) la invitación para que el usuario elija su contraseña.
 *
 * El link es firmado, vence en config('starter.invitation_days') días y lleva
 * el instante de la invitación: al reenviarla, los links anteriores dejan de
 * valer. Apunta al panel que el usuario va a usar (/admin o /portal).
 */
final class InviteUser
{
    public function handle(User $user): void
    {
        $user->invited_at = now();
        $user->invitation_accepted_at = null;
        $user->save();

        $days = (int) config('starter.invitation_days');
        $panel = $user->canAccessPanel(Filament::getPanel('admin')) ? 'admin' : 'portal';

        $url = URL::temporarySignedRoute(
            "filament.{$panel}.invitation.accept",
            now()->addDays($days),
            ['user' => $user->getKey(), 'v' => $user->invited_at->getTimestamp()],
        );

        $user->notify(new UserInvitation($url, $days));

        activity()->performedOn($user)->event('invited')->log('invited');
    }
}
