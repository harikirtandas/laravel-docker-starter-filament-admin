<?php

declare(strict_types=1);

use App\Filament\Admin\Resources\Users\Pages\CreateUser;
use App\Filament\Admin\Resources\Users\Pages\EditUser;
use App\Models\User;
use Filament\Facades\Filament;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

use function Pest\Livewire\livewire;

/**
 * Un rol con permisos sobre usuarios y roles (por ejemplo, la dirección de una
 * institución) no puede tomar la cuenta de soporte ni darse super_admin.
 */
beforeEach(function () {
    Role::findOrCreate('super_admin', 'web');
    $manager = Role::findOrCreate('manager', 'web');
    $manager->syncPermissions(array_map(
        fn (string $name) => Permission::findOrCreate($name, 'web'),
        ['view_any:user', 'view:user', 'create:user', 'update:user', 'delete:user', 'view_any:role', 'view:role', 'update:role', 'delete:role'],
    ));
    config(['starter.admin_roles' => ['super_admin', 'manager']]);

    $this->manager = User::factory()->withEmailAuthentication()->withRole('manager')->create();
});

test('otros roles no pueden editar ni borrar a un usuario super_admin', function () {
    $superAdmin = User::factory()->withRole('super_admin')->create();

    expect($this->manager->can('update', $superAdmin))->toBeFalse()
        ->and($this->manager->can('delete', $superAdmin))->toBeFalse()
        ->and($this->manager->can('update', User::factory()->create()))->toBeTrue();
});

test('otros roles no pueden editar ni borrar el rol super_admin', function () {
    expect($this->manager->can('update', Role::findByName('super_admin')))->toBeFalse()
        ->and($this->manager->can('delete', Role::findByName('super_admin')))->toBeFalse()
        ->and($this->manager->can('update', Role::findByName('manager')))->toBeTrue();
});

test('otros roles no pueden dar el rol super_admin', function () {
    Filament::setCurrentPanel('admin');
    $this->actingAs($this->manager);
    $superAdminId = Role::findByName('super_admin')->id;

    livewire(CreateUser::class)
        ->fillForm([
            'name' => 'Someone',
            'email' => 'someone@example.com',
            'password' => 'a-long-enough-password',
            'roles' => [$superAdminId],
        ])
        ->call('create');

    expect(User::query()->where('email', 'someone@example.com')->first()?->hasRole('super_admin'))->not->toBeTrue();

    livewire(EditUser::class, ['record' => $this->manager->getRouteKey()])
        ->fillForm(['roles' => [Role::findByName('manager')->id, $superAdminId]])
        ->call('save');

    expect($this->manager->fresh()->hasRole('super_admin'))->toBeFalse();
});

test('super_admin tiene todos los permisos, pero respeta las reglas de las policies', function () {
    $superAdmin = User::factory()->withRole('super_admin')->create();

    // Permisos sueltos, también los que se agreguen después, sin asignarlos.
    Permission::findOrCreate('export:user', 'web');
    expect($superAdmin->can('export:user'))->toBeTrue()
        ->and($superAdmin->can('viewAny', User::class))->toBeTrue()
        // Edita a otro super_admin y su rol…
        ->and($superAdmin->can('update', User::factory()->withRole('super_admin')->create()))->toBeTrue()
        ->and($superAdmin->can('update', Role::findByName('super_admin')))->toBeTrue()
        // …pero no borra el rol super_admin ni la auditoría (Gate::after: vale el "no" de la policy).
        ->and($superAdmin->can('delete', Role::findByName('super_admin')))->toBeFalse();

    activity()->log('algo');
    expect($superAdmin->can('delete', Activity::query()->firstOrFail()))->toBeFalse();
});
