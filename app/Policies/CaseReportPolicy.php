<?php

namespace App\Policies;

use App\Models\CaseReport;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class CaseReportPolicy
{
    public function view(User $user, CaseReport $caseReport): Response
    {
        return ($user->role === 'ciudadano' && $caseReport->user_id === $user->id)
            || in_array($user->role, ['director', 'administrador'], true)
            ? Response::allow()
            : Response::denyAsNotFound();
    }
}
