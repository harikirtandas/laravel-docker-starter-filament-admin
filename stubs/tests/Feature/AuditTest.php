<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

test('registra quién cambió qué en un usuario', function () {
    $admin = User::factory()->create();
    $user = User::factory()->create(['name' => 'Before']);

    $this->actingAs($admin);
    $user->update(['name' => 'After', 'password' => 'a-new-long-password']);

    $activity = Activity::query()->where('event', 'updated')->latest('id')->first();

    expect($activity->causer->is($admin))->toBeTrue()
        ->and($activity->subject->is($user))->toBeTrue()
        ->and($activity->attribute_changes['old'])->toBe(['name' => 'Before'])
        ->and($activity->attribute_changes['attributes'])->toBe(['name' => 'After']);
});

test('nunca escribe contraseñas ni secretos de 2FA en el log', function () {
    $user = User::factory()->create();
    $user->update(['password' => 'a-new-long-password']);
    $user->saveAppAuthenticationSecret('SECRET');

    expect(Activity::query()->where('event', 'updated')->count())->toBe(0);
});

test('registra los logins en el log auth', function () {
    $user = User::factory()->create();

    event(new Login('web', $user, false));

    $activity = Activity::query()->where('log_name', 'auth')->sole();
    expect($activity->event)->toBe('login')
        ->and($activity->causer->is($user))->toBeTrue()
        ->and($activity->properties->keys()->all())->toContain('ip', 'user_agent');
});

test('registra los logins fallidos sin la contraseña', function () {
    event(new Failed('web', null, ['email' => 'someone@example.com', 'password' => 'guess']));

    $activity = Activity::query()->where('log_name', 'auth')->sole();
    expect($activity->event)->toBe('failed')
        ->and($activity->properties['email'])->toBe('someone@example.com')
        ->and($activity->properties->has('password'))->toBeFalse();
});

test('la auditoría se puede ver pero nunca editar ni borrar', function () {
    Permission::findOrCreate('view_any:activity', 'web');
    Permission::findOrCreate('view:activity', 'web');
    Role::findOrCreate('auditor', 'web')->givePermissionTo(['view_any:activity', 'view:activity']);
    $auditor = User::factory()->withRole('auditor')->create();
    $activity = activity()->log('something');

    expect($auditor->can('viewAny', Activity::class))->toBeTrue()
        ->and($auditor->can('view', $activity))->toBeTrue()
        ->and($auditor->can('update', $activity))->toBeFalse()
        ->and($auditor->can('delete', $activity))->toBeFalse();
});
