<?php

namespace App\Policies;

use App\Models\User;

class RevenueReportPolicy
{
    public function view(User $user): bool
    {
        return $user->isAdmin() && (bool) $user->is_active;
    }

    public function export(User $user): bool
    {
        return $user->isAdmin() && (bool) $user->is_active;
    }
}
