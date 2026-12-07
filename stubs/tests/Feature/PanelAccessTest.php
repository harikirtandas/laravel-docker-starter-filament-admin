<?php

declare(strict_types=1);

use App\Filament\Admin\Pages\Auth\Login;
use App\Models\User;
use Filament\Facades\Filament;

use function Pest\Livewire\livewire;

it('sends guests to the login page', function (string $panel) {
    $this->get("/{$panel}")->assertRedirect("/{$panel}/login");
})->with(['admin', 'portal']);

it('keeps users without roles out of every panel', function (string $panel) {
    $user = User::factory()->withEmailAuthentication()->create();

    $this->actingAs($user)->get("/{$panel}")->assertForbidden();
})->with(['admin', 'portal']);

it('lets admin roles into the admin panel', function () {
    $admin = User::factory()->withEmailAuthentication()->withRole('super_admin')->create();

    $this->actingAs($admin)->get('/admin')->assertOk();
});

it('requires two-factor authentication in the admin panel', function () {
    $admin = User::factory()->withRole('super_admin')->create();

    $this->actingAs($admin)->get('/admin')
        ->assertRedirect(route('filament.admin.auth.multi-factor-authentication.set-up-required'));
});

it('keeps two-factor authentication optional in the portal', function () {
    $user = User::factory()->withRole('panel_user')->create();

    $this->actingAs($user)->get('/portal')->assertOk();
});

it('sends portal-only roles from the admin panel to the portal', function () {
    $user = User::factory()->withEmailAuthentication()->withRole('panel_user')->create();

    $this->actingAs($user)->get('/admin')->assertRedirect('/portal');
    $this->actingAs($user)->get('/admin/users')->assertRedirect('/portal');
});

it('lets portal-only users sign in through the admin login and lands them in the portal', function () {
    Filament::setCurrentPanel('admin');
    $user = User::factory()->withRole('panel_user')->create(['email' => 'faculty@example.com']);

    livewire(Login::class)
        ->fillForm(['email' => 'faculty@example.com', 'password' => 'password'])
        ->call('authenticate')
        ->assertHasNoFormErrors();

    $this->assertAuthenticatedAs($user);
    $this->get('/admin')->assertRedirect('/portal');
});

it('still rejects inactive users at the admin login', function () {
    Filament::setCurrentPanel('admin');
    User::factory()->inactive()->withRole('panel_user')->create(['email' => 'gone@example.com']);

    livewire(Login::class)
        ->fillForm(['email' => 'gone@example.com', 'password' => 'password'])
        ->call('authenticate')
        ->assertHasFormErrors(['email']);

    $this->assertGuest();
});

it('blocks inactive users even if they have a role', function (string $panel) {
    $user = User::factory()->inactive()->withEmailAuthentication()->withRole('super_admin')->create();

    $this->actingAs($user)->get("/{$panel}")->assertForbidden();
})->with(['admin', 'portal']);

it('reads admin roles from config', function () {
    config(['starter.admin_roles' => ['super_admin', 'director']]);
    $director = User::factory()->withEmailAuthentication()->withRole('director')->create();

    $this->actingAs($director)->get('/admin')->assertOk();
});
