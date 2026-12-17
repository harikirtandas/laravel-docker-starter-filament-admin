<?php

declare(strict_types=1);

use App\Filament\Admin\Pages\Auth\Login;
use App\Models\User;
use Filament\Facades\Filament;

use function Pest\Livewire\livewire;

test('manda a los invitados al login', function (string $panel) {
    $this->get("/{$panel}")->assertRedirect("/{$panel}/login");
})->with(['admin', 'portal']);

test('los usuarios sin rol no entran a ningún panel', function (string $panel) {
    $user = User::factory()->withEmailAuthentication()->create();

    $this->actingAs($user)->get("/{$panel}")->assertForbidden();
})->with(['admin', 'portal']);

test('los roles de admin entran al panel admin', function () {
    $admin = User::factory()->withEmailAuthentication()->withRole('super_admin')->create();

    $this->actingAs($admin)->get('/admin')->assertOk();
});

test('exige 2FA en el panel admin', function () {
    $admin = User::factory()->withRole('super_admin')->create();

    $this->actingAs($admin)->get('/admin')
        ->assertRedirect(route('filament.admin.auth.multi-factor-authentication.set-up-required'));
});

test('el 2FA es opcional en el portal', function () {
    $user = User::factory()->withRole('panel_user')->create();

    $this->actingAs($user)->get('/portal')->assertOk();
});

test('manda al portal a quien solo puede usar el portal', function () {
    $user = User::factory()->withEmailAuthentication()->withRole('panel_user')->create();

    $this->actingAs($user)->get('/admin')->assertRedirect('/portal');
    $this->actingAs($user)->get('/admin/users')->assertRedirect('/portal');
});

test('quien solo usa el portal puede loguearse por /admin/login y termina en el portal', function () {
    Filament::setCurrentPanel('admin');
    $user = User::factory()->withRole('panel_user')->create(['email' => 'faculty@example.com']);

    livewire(Login::class)
        ->fillForm(['email' => 'faculty@example.com', 'password' => 'password'])
        ->call('authenticate')
        ->assertHasNoFormErrors();

    $this->assertAuthenticatedAs($user);
    $this->get('/admin')->assertRedirect('/portal');
});

test('sigue rechazando a los inactivos en el login de /admin', function () {
    Filament::setCurrentPanel('admin');
    User::factory()->inactive()->withRole('panel_user')->create(['email' => 'gone@example.com']);

    livewire(Login::class)
        ->fillForm(['email' => 'gone@example.com', 'password' => 'password'])
        ->call('authenticate')
        ->assertHasFormErrors(['email']);

    $this->assertGuest();
});

test('bloquea a los usuarios inactivos aunque tengan rol', function (string $panel) {
    $user = User::factory()->inactive()->withEmailAuthentication()->withRole('super_admin')->create();

    $this->actingAs($user)->get("/{$panel}")->assertForbidden();
})->with(['admin', 'portal']);

test('lee los roles de admin de la config', function () {
    config(['starter.admin_roles' => ['super_admin', 'director']]);
    $director = User::factory()->withEmailAuthentication()->withRole('director')->create();

    $this->actingAs($director)->get('/admin')->assertOk();
});

test('el login no distingue mayúsculas en el email', function () {
    Filament::setCurrentPanel('admin');
    $user = User::factory()->withRole('panel_user')->create(['email' => 'Mayus@Example.com']);

    expect($user->email)->toBe('mayus@example.com');

    livewire(Login::class)
        ->fillForm(['email' => 'MAYUS@example.COM', 'password' => 'password'])
        ->call('authenticate')
        ->assertHasNoFormErrors();

    $this->assertAuthenticatedAs($user);
});
