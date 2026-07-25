<?php

namespace App\Policies;

use App\Models\PublicRegistration;
use App\Models\User;

class PublicRegistrationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('user.view');
    }

    public function view(User $user, PublicRegistration $registration): bool
    {
        return $user->can('user.view');
    }

    public function approve(User $user, PublicRegistration $registration): bool
    {
        return $user->can('user.create') && $user->can('user.activate');
    }

    public function reject(User $user, PublicRegistration $registration): bool
    {
        return $user->can('user.update');
    }
}
