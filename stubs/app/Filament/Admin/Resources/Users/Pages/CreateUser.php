<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources\Users\Pages;

use App\Actions\Users\InviteUser;
use App\Filament\Admin\Resources\Users\UserResource;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Str;

class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    private bool $sendInvitation = false;

    /**
     * Con invitación, la cuenta se crea con una contraseña aleatoria que nadie
     * conoce; la persona elige la suya desde el link del email.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $this->sendInvitation = (bool) ($data['send_invitation'] ?? false);
        unset($data['send_invitation']);

        if ($this->sendInvitation) {
            $data['password'] = Str::password(40);
        }

        return $data;
    }

    /**
     * Después de guardar los roles: el link apunta al panel que va a usar.
     */
    protected function afterCreate(): void
    {
        if ($this->sendInvitation) {
            /** @var User $user */
            $user = $this->getRecord();
            app(InviteUser::class)->handle($user);
        }
    }
}
