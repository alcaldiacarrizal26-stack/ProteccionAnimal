<?php

namespace App\Policies;

use App\Models\Animal;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class AnimalPolicy
{
    public function view(User $user, Animal $animal): Response
    {
        return $user->role === 'ciudadano' && $animal->user_id === $user->id
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    public function delete(User $user, Animal $animal): Response
    {
        return $user->role === 'ciudadano' && $animal->user_id === $user->id
            ? Response::allow()
            : Response::denyAsNotFound();
    }
}
