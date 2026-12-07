<?php

declare(strict_types=1);

namespace App\Filament\Pages\Auth;

use App\Models\User;
use DanHarrin\LivewireRateLimiting\Exceptions\TooManyRequestsException;
use Filament\Actions\Action;
use Filament\Auth\Http\Responses\Contracts\PasswordResetResponse;
use Filament\Auth\Pages\PasswordReset\ResetPassword;
use Filament\Facades\Filament;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Component;
use Illuminate\Contracts\Support\Htmlable;
use Livewire\Attributes\Locked;
use SensitiveParameter;

/**
 * Aceptar una invitación: el usuario elige su contraseña, queda logueado y va
 * a su panel (en /admin, Filament le pide configurar el 2FA).
 *
 * Reutiliza el formulario de "restablecer contraseña" de Filament. El link es
 * firmado y temporal (App\Actions\Users\InviteUser; firma validada por
 * ValidateInvitationLink); vale una sola vez y deja de valer si se reenvía la
 * invitación. Ruta registrada en ConfiguresPanel.
 */
class AcceptInvitation extends ResetPassword
{
    #[Locked]
    public ?int $userId = null;

    /** Instante de la invitación que trae el link (parámetro `v`). */
    #[Locked]
    public ?int $invitedAt = null;

    public function mount(?string $email = null, #[SensitiveParameter] ?string $token = null, ?User $user = null): void
    {
        if (Filament::auth()->check()) {
            redirect()->to(Filament::getUrl());

            return;
        }

        $this->invitedAt = request()->integer('v');

        // La firma y el vencimiento ya los validó ValidateInvitationLink.
        if (! $this->isValidFor($user)) {
            $this->rejectInvalid();

            return;
        }

        $this->userId = $user->getKey();
        $this->form->fill(['email' => $user->email]);
    }

    public function resetPassword(): ?PasswordResetResponse
    {
        try {
            $this->rateLimit(5);
        } catch (TooManyRequestsException $exception) {
            $this->getRateLimitedNotification($exception)?->send();

            return null;
        }

        $data = $this->form->getState();
        $user = User::query()->find($this->userId);

        if (! $this->isValidFor($user)) {
            $this->rejectInvalid();

            return null;
        }

        $user->forceFill([
            'password' => $data['password'],
            'invitation_accepted_at' => now(),
            'email_verified_at' => $user->email_verified_at ?? now(),
        ])->save();

        activity()->performedOn($user)->causedBy($user)->event('invitation_accepted')->log('invitation_accepted');

        Filament::auth()->login($user);
        session()->regenerate();

        Notification::make()->title(__('invitations.page.done'))->success()->send();

        $this->redirect(Filament::getUrl());

        return null;
    }

    /**
     * @phpstan-assert-if-true User $user
     */
    private function isValidFor(?User $user): bool
    {
        return $user !== null
            && $user->is_active
            && $user->hasPendingInvitation()
            && $user->invited_at?->getTimestamp() === $this->invitedAt;
    }

    private function rejectInvalid(): void
    {
        Notification::make()->title(__('invitations.page.invalid'))->danger()->persistent()->send();

        $this->redirect(Filament::getLoginUrl());
    }

    public function getTitle(): string|Htmlable
    {
        return __('invitations.page.title');
    }

    public function getHeading(): string|Htmlable|null
    {
        return __('invitations.page.heading');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('invitations.page.subheading');
    }

    /**
     * La etiqueta de Filament para este campo dice "Restablecer contraseña" en
     * español (es la de su página de restablecer); acá es solo el email.
     */
    protected function getEmailFormComponent(): Component
    {
        $component = parent::getEmailFormComponent();

        return $component instanceof TextInput
            ? $component->label(__('invitations.fields.email'))
            : $component;
    }

    public function getResetPasswordFormAction(): Action
    {
        return parent::getResetPasswordFormAction()->label(__('invitations.page.submit'));
    }
}
