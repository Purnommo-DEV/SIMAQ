<?php

namespace App\Policies;

use App\Models\Teacher;
use App\Models\User;

class TeacherPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('guru.view');
    }

    public function view(User $user, Teacher $teacher): bool
    {
        return $user->can('guru.view');
    }

    public function create(User $user): bool
    {
        return $user->can('guru.create');
    }

    public function update(User $user, Teacher $teacher): bool
    {
        return $user->can('guru.update');
    }

    public function delete(User $user, Teacher $teacher): bool
    {
        return $user->can('guru.delete');
    }

    public function restore(User $user, Teacher $teacher): bool
    {
        return $user->isSuperAdmin();
    }

    public function forceDelete(User $user, Teacher $teacher): bool
    {
        return false;
    }
}
