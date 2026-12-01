<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Notification;

it('uses English by default', function () {
    $this->get('/admin/login')->assertOk();

    expect(app()->getLocale())->toBe('en');
});

it('follows the browser language when it is enabled', function () {
    $this->withHeader('Accept-Language', 'es-AR,es;q=0.9,en;q=0.5')->get('/admin/login');

    expect(app()->getLocale())->toBe('es');
});

it('ignores browser languages that are not enabled', function () {
    $this->withHeader('Accept-Language', 'fr-FR,fr;q=0.9')->get('/admin/login');

    expect(app()->getLocale())->toBe('en');
});

it('prefers the user setting over the browser', function () {
    $user = User::factory()->withRole('panel_user')->create(['locale' => 'es']);

    $this->actingAs($user)->withHeader('Accept-Language', 'en-US')->get('/portal');

    expect(app()->getLocale())->toBe('es');
});

it('saves the chosen language for the signed-in user', function () {
    $user = User::factory()->withRole('panel_user')->create(['locale' => 'en']);

    $this->actingAs($user)->get('/locale/es')->assertRedirect();

    expect($user->fresh()->locale)->toBe('es');
});

it('remembers the chosen language in the session for guests', function () {
    $this->get('/locale/es')->assertSessionHas('locale', 'es');
});

it('rejects languages that are not enabled', function () {
    $this->get('/locale/fr')->assertNotFound();
});

it('sends notifications in the user language', function () {
    Notification::fake();
    $user = User::factory()->create(['locale' => 'es']);

    $user->notify(new ResetPassword('token'));

    Notification::assertSentTo($user, ResetPassword::class, fn ($notification, array $channels, object $notifiable, ?string $locale): bool => $locale === 'es');
});
