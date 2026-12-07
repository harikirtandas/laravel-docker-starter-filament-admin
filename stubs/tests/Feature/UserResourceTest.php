<?php

declare(strict_types=1);

use App\Filament\Admin\Resources\Users\Pages\CreateUser;
use App\Filament\Admin\Resources\Users\Pages\EditUser;
use App\Filament\Admin\Resources\Users\Pages\ListUsers;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

use function Pest\Livewire\livewire;

beforeEach(function () {
    Filament::setCurrentPanel('admin');

    $this->admin = User::factory()->withEmailAuthentication()->withRole('super_admin')->create();
    $this->actingAs($this->admin);
});

test('lista los usuarios', function () {
    $users = User::factory()->count(3)->create();

    livewire(ListUsers::class)
        ->assertOk()
        ->assertCanSeeTableRecords($users);
});

test('crea un usuario con roles y la contraseña hasheada', function () {
    $role = Role::findOrCreate('panel_user', 'web');

    livewire(CreateUser::class)
        ->fillForm([
            'name' => 'New Person',
            'email' => 'new.person@example.com',
            'send_invitation' => false,
            'password' => 'a-long-enough-password',
            'is_active' => true,
            'roles' => [$role->id],
            'locale' => 'es',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $user = User::query()->where('email', 'new.person@example.com')->sole();
    expect($user->hasRole('panel_user'))->toBeTrue()
        ->and($user->locale)->toBe('es')
        ->and(Hash::check('a-long-enough-password', $user->password))->toBeTrue();
});

test('rechaza contraseñas cortas', function () {
    livewire(CreateUser::class)
        ->fillForm([
            'name' => 'New Person',
            'email' => 'new.person@example.com',
            'send_invitation' => false,
            'password' => 'short',
        ])
        ->call('create')
        ->assertHasFormErrors(['password']);
});

test('mantiene la contraseña actual si el campo queda vacío', function () {
    $user = User::factory()->create();
    $hash = $user->password;

    livewire(EditUser::class, ['record' => $user->getRouteKey()])
        ->fillForm(['name' => 'Renamed', 'password' => ''])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($user->fresh())
        ->name->toBe('Renamed')
        ->password->toBe($hash);
});

test('resetea el 2FA', function () {
    $user = User::factory()->withEmailAuthentication()->create();

    livewire(ListUsers::class)
        ->callTableAction('resetMultiFactor', $user);

    expect($user->fresh()->hasEmailAuthentication())->toBeFalse();
});

test('prohíbe la pantalla de usuarios a roles sin permiso', function () {
    Role::findOrCreate('staff', 'web');
    config(['starter.admin_roles' => ['super_admin', 'staff']]);
    $staff = User::factory()->withEmailAuthentication()->withRole('staff')->create();

    $this->actingAs($staff)->get('/admin/users')->assertForbidden();
});
