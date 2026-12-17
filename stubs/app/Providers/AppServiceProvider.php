<?php

declare(strict_types=1);

namespace App\Providers;

use App\Auth\CaseInsensitiveUserProvider;
use App\Policies\ActivityPolicy;
use App\Policies\RolePolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Role;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Fuera de producción, Eloquent avisa de N+1 (lazy loading), atributos
        // inexistentes y asignaciones masivas descartadas en silencio.
        Model::shouldBeStrict(! $this->app->isProduction());

        // En producción, nada de migrate:fresh / db:wipe por error.
        DB::prohibitDestructiveCommands($this->app->isProduction());

        // Contraseñas: mínimo 12 caracteres. En producción, además, se verifica
        // contra filtraciones conocidas (haveibeenpwned, k-anonymity).
        Password::defaults(function (): Password {
            $rule = Password::min(12);

            return $this->app->isProduction() ? $rule->uncompromised() : $rule;
        });

        // Login y recuperación de contraseña sin distinguir mayúsculas en el email
        // (config/auth.php usa el driver `eloquent-ci`).
        Auth::provider('eloquent-ci', fn ($app, array $config) => new CaseInsensitiveUserProvider($app['hash'], $config['model']));

        // Modelos de paquetes: la discovery de Laravel no encuentra sus policies
        // en App\Policies, así que se registran a mano. RolePolicy la genera Shield.
        Gate::policy(Activity::class, ActivityPolicy::class);
        Gate::policy(Role::class, RolePolicy::class);
    }
}
