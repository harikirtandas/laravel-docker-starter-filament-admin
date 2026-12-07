<?php

declare(strict_types=1);

use App\Actions\Users\InviteUser;
use App\Filament\Admin\Resources\Users\Pages\CreateUser;
use App\Filament\Admin\Resources\Users\Pages\ListUsers;
use App\Filament\Pages\Auth\AcceptInvitation;
use App\Models\User;
use App\Notifications\UserInvitation;
use Database\Seeders\RolesSeeder;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Livewire\Features\SupportTesting\Testable;
use Spatie\Permission\Models\Role;

use function Pest\Livewire\livewire;

beforeEach(function () {
    $this->seed(RolesSeeder::class);
    Notification::fake();
});

/**
 * Invita al usuario y devuelve el link que le llegó por email.
 */
function inviteAndGetLink(User $user): string
{
    app(InviteUser::class)->handle($user);

    $link = null;
    Notification::assertSentTo($user, UserInvitation::class, function (UserInvitation $notification) use (&$link): bool {
        $link = $notification->url;

        return true;
    });

    return $link;
}

/**
 * Abre el link (como lo haría el navegador) y devuelve el componente montado.
 */
function openInvitation(string $link, string $panel = 'portal'): Testable
{
    Filament::setCurrentPanel($panel);

    $query = [];
    parse_str((string) parse_url($link, PHP_URL_QUERY), $query);
    $userId = (int) basename((string) parse_url($link, PHP_URL_PATH));

    return Livewire\Livewire::withQueryParams($query)
        ->test(AcceptInvitation::class, ['user' => User::query()->find($userId)]);
}

test('crear un usuario con invitación manda el email y no pide contraseña', function () {
    Filament::setCurrentPanel('admin');
    $this->actingAs(User::factory()->withEmailAuthentication()->withRole('super_admin')->create());

    livewire(CreateUser::class)
        ->fillForm([
            'name' => 'Invited Person',
            'email' => 'invited@example.com',
            'send_invitation' => true,
            'roles' => [Role::findByName('panel_user')->id],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $user = User::query()->where('email', 'invited@example.com')->sole();
    expect($user->hasPendingInvitation())->toBeTrue();

    Notification::assertSentTo($user, UserInvitation::class, fn (UserInvitation $n): bool => str_contains($n->url, '/portal/invitation/'));
});

test('el link de quien entra a /admin apunta a /admin', function () {
    $user = User::factory()->withRole('super_admin')->create();

    expect(inviteAndGetLink($user))->toContain('/admin/invitation/');
});

test('aceptar la invitación fija la contraseña, loguea y no se puede repetir', function () {
    $user = User::factory()->withRole('panel_user')->create();
    $link = inviteAndGetLink($user);

    $this->get($link)->assertOk()->assertSee($user->email);

    openInvitation($link)
        ->fillForm(['password' => 'a-brand-new-password', 'passwordConfirmation' => 'a-brand-new-password'])
        ->call('resetPassword')
        ->assertHasNoFormErrors()
        ->assertRedirect('/portal');

    $user->refresh();
    expect(Hash::check('a-brand-new-password', $user->password))->toBeTrue()
        ->and($user->hasPendingInvitation())->toBeFalse()
        ->and($user->invitation_accepted_at)->not->toBeNull();
    $this->assertAuthenticatedAs($user);

    auth()->logout();
    $this->get($link)->assertRedirect('/portal/login');
});

test('un link alterado, vencido o reemplazado no sirve', function () {
    $user = User::factory()->withRole('panel_user')->create();
    $link = inviteAndGetLink($user);

    $this->get($link.'x')->assertRedirect('/portal/login');

    $this->travel(config('starter.invitation_days') + 1)->days();
    $this->get($link)->assertRedirect('/portal/login');
    $this->travelBack();

    $this->travel(1)->minutes();
    inviteAndGetLink($user->fresh());
    $this->get($link)->assertRedirect('/portal/login');
});

test('un usuario desactivado no puede aceptar la invitación', function () {
    $user = User::factory()->withRole('panel_user')->create();
    $link = inviteAndGetLink($user);
    $user->update(['is_active' => false]);

    $this->get($link)->assertRedirect('/portal/login');
});

test('las contraseñas tienen que coincidir y ser largas', function () {
    $user = User::factory()->withRole('panel_user')->create();

    openInvitation(inviteAndGetLink($user))
        ->fillForm(['password' => 'short', 'passwordConfirmation' => 'short'])
        ->call('resetPassword')
        ->assertHasFormErrors(['password']);

    expect($user->fresh()->hasPendingInvitation())->toBeTrue();
});

test('se puede reenviar desde la tabla de usuarios', function () {
    Filament::setCurrentPanel('admin');
    $this->actingAs(User::factory()->withEmailAuthentication()->withRole('super_admin')->create());
    $user = User::factory()->withRole('panel_user')->create();
    app(InviteUser::class)->handle($user);

    livewire(ListUsers::class)
        ->callTableAction('resendInvitation', $user)
        ->assertHasNoTableActionErrors();

    Notification::assertSentToTimes($user, UserInvitation::class, 2);
});

test('el email de invitación sale en el idioma del usuario', function () {
    $user = User::factory()->withRole('panel_user')->create(['locale' => 'es']);
    app(InviteUser::class)->handle($user);

    Notification::assertSentTo($user, UserInvitation::class, function (UserInvitation $n, array $channels, object $notifiable, ?string $locale): bool {
        return $locale === 'es';
    });
});

test('la página de la invitación se ve en el idioma del usuario', function () {
    $user = User::factory()->withRole('panel_user')->create(['locale' => 'es']);

    $this->get(inviteAndGetLink($user), ['Accept-Language' => 'en'])
        ->assertOk()
        ->assertSee('Activar mi cuenta')
        ->assertDontSee('Restablecer contraseña');
});
