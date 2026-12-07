<?php

declare(strict_types=1);

use App\Models\User;
use Filament\Support\Facades\FilamentTimezone;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Notification;

test('usa inglés por defecto', function () {
    $this->get('/admin/login')->assertOk();

    expect(app()->getLocale())->toBe('en');
});

test('sigue el idioma del navegador si está habilitado', function () {
    $this->withHeader('Accept-Language', 'es-AR,es;q=0.9,en;q=0.5')->get('/admin/login');

    expect(app()->getLocale())->toBe('es');
});

test('ignora los idiomas del navegador que no están habilitados', function () {
    $this->withHeader('Accept-Language', 'fr-FR,fr;q=0.9')->get('/admin/login');

    expect(app()->getLocale())->toBe('en');
});

test('prefiere la elección del usuario antes que el navegador', function () {
    $user = User::factory()->withRole('panel_user')->create(['locale' => 'es']);

    $this->actingAs($user)->withHeader('Accept-Language', 'en-US')->get('/portal');

    expect(app()->getLocale())->toBe('es');
});

test('guarda el idioma elegido por el usuario logueado', function () {
    $user = User::factory()->withRole('panel_user')->create(['locale' => 'en']);

    $this->actingAs($user)->get('/locale/es')->assertRedirect();

    expect($user->fresh()->locale)->toBe('es');
});

test('recuerda en la sesión el idioma elegido por un invitado', function () {
    $this->get('/locale/es')->assertSessionHas('locale', 'es');
});

test('rechaza los idiomas que no están habilitados', function () {
    $this->get('/locale/fr')->assertNotFound();
});

test('manda las notificaciones en el idioma del usuario', function () {
    Notification::fake();
    $user = User::factory()->create(['locale' => 'es']);

    $user->notify(new ResetPassword('token'));

    Notification::assertSentTo($user, ResetPassword::class, fn ($notification, array $channels, object $notifiable, ?string $locale): bool => $locale === 'es');
});

test('muestra las fechas en la zona horaria del usuario', function () {
    $user = User::factory()->withEmailAuthentication()->withRole('super_admin')->create(['timezone' => 'America/Argentina/Buenos_Aires']);

    $this->actingAs($user)->get('/admin');

    expect(FilamentTimezone::get())->toBe('America/Argentina/Buenos_Aires');
});

test('sin zona horaria propia, usa la de la app', function () {
    $user = User::factory()->withEmailAuthentication()->withRole('super_admin')->create();

    $this->actingAs($user)->get('/admin');

    expect(FilamentTimezone::get())->toBe(config('app.timezone'));
});
