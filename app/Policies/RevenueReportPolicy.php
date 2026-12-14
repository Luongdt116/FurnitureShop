<?php

namespace App\Policies;

use App\Models\User;

class RevenueReportPolicy
{
    public function view(User $user): bool
    {
        return $user->is_active && $user->hasPermissionTo('reports.view');
    }

    public function export(User $user): bool
    {
        return $user->is_active && $user->hasPermissionTo('reports.export');
    }
}
