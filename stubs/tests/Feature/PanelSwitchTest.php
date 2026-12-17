<?php

declare(strict_types=1);

use App\Models\User;

/**
 * Enlace al otro panel en el menú de usuario, para quien puede usar los dos.
 */
test('quien usa los dos paneles ve el enlace al otro en cada uno', function () {
    $user = User::factory()->withEmailAuthentication()->withRole('super_admin')->create();

    $this->actingAs($user)->get('/portal')
        ->assertOk()
        ->assertSee(__('app.panels.go_to_admin'))
        ->assertDontSee(__('app.panels.go_to_portal'));

    $this->actingAs($user)->get('/admin')
        ->assertOk()
        ->assertSee(__('app.panels.go_to_portal'))
        ->assertDontSee(__('app.panels.go_to_admin'));
});

test('quien solo usa el portal no ve el enlace a administración', function () {
    $user = User::factory()->withRole('panel_user')->create();

    $this->actingAs($user)->get('/portal')
        ->assertOk()
        ->assertDontSee(__('app.panels.go_to_admin'));
});
