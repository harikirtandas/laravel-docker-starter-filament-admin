<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use Spatie\Activitylog\Models\Activity;

/**
 * La auditoría no se edita ni se borra desde la interfaz: solo se mira, con
 * permiso propio. (La retención la maneja `activitylog:clean` en el scheduler.)
 * Shield no la regenera: el install corre shield:generate con --ignore-existing-policies.
 */
class ActivityPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('view_any:activity');
    }

    public function view(User $user, Activity $activity): bool
    {
        return $user->can('view:activity');
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Activity $activity): bool
    {
        return false;
    }

    public function delete(User $user, Activity $activity): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
