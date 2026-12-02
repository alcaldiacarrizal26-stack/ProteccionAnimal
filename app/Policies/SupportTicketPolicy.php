<?php

namespace App\Policies;

use App\Models\SupportTicket;
use App\Models\User;

class SupportTicketPolicy
{
    public function viewAny(User $user): bool
    {
        return in_array($user->role, ['ciudadano', 'director', 'administrador'], true);
    }

    public function view(User $user, SupportTicket $ticket): bool
    {
        return in_array($user->role, ['director', 'administrador'], true)
            || ($user->role === 'ciudadano' && $ticket->user_id === $user->id);
    }

    public function create(User $user): bool
    {
        return in_array($user->role, ['ciudadano', 'director'], true);
    }

    public function reply(User $user, SupportTicket $ticket): bool
    {
        return in_array($user->role, ['director', 'administrador'], true);
    }

    public function delete(User $user, SupportTicket $ticket): bool
    {
        return $user->role === 'administrador';
    }
}
