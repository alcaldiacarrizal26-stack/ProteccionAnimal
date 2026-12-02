<?php

namespace App\Policies;

use App\Models\CitizenRequest;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class CitizenRequestPolicy
{
    public function view(User $user, CitizenRequest $citizenRequest): Response
    {
        return ($user->role === 'ciudadano' && $citizenRequest->user_id === $user->id)
            || in_array($user->role, ['director', 'administrador'], true)
            ? Response::allow()
            : Response::denyAsNotFound();
    }
}
