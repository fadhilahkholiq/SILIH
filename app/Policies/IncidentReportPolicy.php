<?php

namespace App\Policies;

use App\Models\IncidentReport;
use App\Models\User;

class IncidentReportPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('incidents.view');
    }

    public function view(User $user, IncidentReport $incident): bool
    {
        return $user->can('incidents.view');
    }

    public function create(User $user): bool
    {
        return $user->can('incidents.manage');
    }

    public function update(User $user, IncidentReport $incident): bool
    {
        return $user->can('incidents.manage');
    }
}
