<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\UserFactory;
use Filament\Auth\MultiFactor\App\Concerns\InteractsWithAppAuthentication;
use Filament\Auth\MultiFactor\App\Concerns\InteractsWithAppAuthenticationRecovery;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthentication;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthenticationRecovery;
use Filament\Auth\MultiFactor\Email\Concerns\InteractsWithEmailAuthentication;
use Filament\Auth\MultiFactor\Email\Contracts\HasEmailAuthentication;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasName;
use Filament\Panel;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\Permission\Traits\HasRoles;

/**
 * @property Carbon|null $invited_at
 * @property Carbon|null $invitation_accepted_at
 */
#[Fillable(['name', 'email', 'password', 'locale', 'timezone', 'is_active'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser, HasAppAuthentication, HasAppAuthenticationRecovery, HasEmailAuthentication, HasLocalePreference, HasName
{
    /** @use HasFactory<UserFactory> */
    use HasFactory;

    use HasRoles;
    use InteractsWithAppAuthentication;
    use InteractsWithAppAuthenticationRecovery;
    use InteractsWithEmailAuthentication;
    use LogsActivity;
    use Notifiable;

    /**
     * Valores por defecto en memoria, iguales a los de la migración. Con
     * Model::shouldBeStrict() (fuera de producción), leer una columna que el
     * modelo todavía no tiene cargada (por ejemplo, recién creado) lanza una
     * excepción; así el modelo nuevo ya las tiene.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'locale' => null,
        'timezone' => null,
        'is_active' => true,
        'app_authentication_secret' => null,
        'app_authentication_recovery_codes' => null,
        'has_email_authentication' => false,
        'invited_at' => null,
        'invitation_accepted_at' => null,
    ];

    /**
     * En minúsculas y sin espacios: el login lo busca así
     * (App\Auth\CaseInsensitiveUserProvider).
     *
     * @return Attribute<string, string>
     */
    protected function email(): Attribute
    {
        return Attribute::set(fn (string $value): string => mb_strtolower(trim($value)));
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'invited_at' => 'datetime',
            'invitation_accepted_at' => 'datetime',
        ];
    }

    /**
     * Tiene una invitación enviada que todavía no aceptó.
     */
    public function hasPendingInvitation(): bool
    {
        return $this->invited_at !== null && $this->invitation_accepted_at === null;
    }

    /**
     * Acceso por panel. Un usuario inactivo no entra a ninguno.
     * - admin: solo los roles listados en config('starter.admin_roles').
     * - portal: cualquier usuario con al menos un rol.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        if (! $this->is_active) {
            return false;
        }

        return match ($panel->getId()) {
            'admin' => $this->hasAnyRole(config('starter.admin_roles')),
            'portal' => $this->roles()->exists(),
            default => false,
        };
    }

    /**
     * Idioma de los emails y notificaciones (también los que salen por la cola,
     * donde no hay request para elegir idioma). Sin preferencia: el por defecto.
     */
    public function preferredLocale(): ?string
    {
        return $this->locale;
    }

    public function getFilamentName(): string
    {
        return $this->name;
    }

    /**
     * Auditoría: solo los campos de negocio. Nunca la contraseña ni los
     * secretos de 2FA (quedan fuera de logOnly).
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'email', 'locale', 'timezone', 'is_active'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }
}
