<?php

declare(strict_types=1);

use App\Models\User;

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

it('keeps non-admin roles out of the admin panel', function () {
    $user = User::factory()->withEmailAuthentication()->withRole('panel_user')->create();

    $this->actingAs($user)->get('/admin')->assertForbidden();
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
