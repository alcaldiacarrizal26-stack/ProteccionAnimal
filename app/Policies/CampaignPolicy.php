<?php

namespace App\Policies;

use App\Models\Campaign;
use App\Models\User;

class CampaignPolicy
{
    public function viewAny(User $user): bool
    {
        return in_array($user->role, ['ciudadano', 'director', 'administrador'], true);
    }

    public function view(User $user, Campaign $campaign): bool
    {
        return in_array($user->role, ['director', 'administrador'], true)
            || ($user->role === 'ciudadano' && $campaign->estado === 'publicada');
    }

    public function create(User $user): bool
    {
        return in_array($user->role, ['director', 'administrador'], true);
    }

    public function update(User $user, Campaign $campaign): bool
    {
        return in_array($user->role, ['director', 'administrador'], true);
    }

    public function changeStatus(User $user, Campaign $campaign): bool
    {
        return in_array($user->role, ['director', 'administrador'], true);
    }
}
