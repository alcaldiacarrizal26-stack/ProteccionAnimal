<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role === 'administrador';
    }

    public function view(User $user, User $target): bool
    {
        return $user->role === 'administrador' || $user->is($target);
    }

    public function create(User $user): bool
    {
        return $user->role === 'administrador';
    }

    public function update(User $user, User $target): bool
    {
        return $user->role === 'administrador' || $user->is($target);
    }

    public function changeStatus(User $user, User $target): bool
    {
        return $user->role === 'administrador';
    }
}
