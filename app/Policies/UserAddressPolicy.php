<?php

namespace App\Policies;

use App\Models\User;
use App\Models\UserAddress;
use Illuminate\Auth\Access\Response;

class UserAddressPolicy
{
    public function create(User $user): bool
    {
        return $user->is_active;
    }

    public function update(User $user, UserAddress $address): Response
    {
        return $address->user_id === $user->id && $user->is_active
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    public function delete(User $user, UserAddress $address): Response
    {
        return $address->user_id === $user->id && $user->is_active
            ? Response::allow()
            : Response::denyAsNotFound();
    }
}
