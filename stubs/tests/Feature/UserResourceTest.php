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

it('lists users', function () {
    $users = User::factory()->count(3)->create();

    livewire(ListUsers::class)
        ->assertOk()
        ->assertCanSeeTableRecords($users);
});

it('creates a user with roles and a hashed password', function () {
    $role = Role::findOrCreate('panel_user', 'web');

    livewire(CreateUser::class)
        ->fillForm([
            'name' => 'New Person',
            'email' => 'new.person@example.com',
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

it('rejects short passwords', function () {
    livewire(CreateUser::class)
        ->fillForm([
            'name' => 'New Person',
            'email' => 'new.person@example.com',
            'password' => 'short',
        ])
        ->call('create')
        ->assertHasFormErrors(['password']);
});

it('keeps the current password when the field is left blank', function () {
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

it('resets two-factor authentication', function () {
    $user = User::factory()->withEmailAuthentication()->create();

    livewire(ListUsers::class)
        ->callTableAction('resetMultiFactor', $user);

    expect($user->fresh()->hasEmailAuthentication())->toBeFalse();
});

it('forbids the users screen to roles without permission', function () {
    Role::findOrCreate('staff', 'web');
    config(['starter.admin_roles' => ['super_admin', 'staff']]);
    $staff = User::factory()->withEmailAuthentication()->withRole('staff')->create();

    $this->actingAs($staff)->get('/admin/users')->assertForbidden();
});
