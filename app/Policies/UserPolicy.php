<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewParticipantPortal(User $user, User $target): bool
    {
        return $user->id === $target->id && $user->isParticipant();
    }

    public function viewAny(User $user): bool
    {
        return $user->can('user.view');
    }

    public function view(User $user, User $target): bool
    {
        return $user->can('user.view');
    }

    public function create(User $user): bool
    {
        return $user->can('user.create');
    }

    public function update(User $user, User $target): bool
    {
        return $user->can('user.update');
    }

    public function delete(User $user, User $target): bool
    {
        return $user->id !== $target->id && $user->can('user.delete');
    }

    public function activate(User $user, User $target): bool
    {
        return $user->id !== $target->id && $user->can('user.activate');
    }

    public function resetPassword(User $user, User $target): bool
    {
        return $user->can('user.reset-password');
    }

    public function restore(User $user, User $target): bool
    {
        return false;
    }

    public function forceDelete(User $user, User $target): bool
    {
        return false;
    }
}
