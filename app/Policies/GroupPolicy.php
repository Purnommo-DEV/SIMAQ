<?php

namespace App\Policies;

use App\Models\Group;
use App\Models\User;

class GroupPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('halaqoh.view');
    }

    public function view(User $user, Group $group): bool
    {
        return $user->can('halaqoh.view');
    }

    public function create(User $user): bool
    {
        return $user->can('halaqoh.create');
    }

    public function update(User $user, Group $group): bool
    {
        return $user->can('halaqoh.update');
    }

    public function delete(User $user, Group $group): bool
    {
        return $user->can('halaqoh.delete');
    }

    public function restore(User $user, Group $group): bool
    {
        return $user->isSuperAdmin();
    }

    public function forceDelete(User $user, Group $group): bool
    {
        return false;
    }
}
