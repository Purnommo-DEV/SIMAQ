<?php

namespace App\Policies;

use App\Models\GroupMember;
use App\Models\User;

class GroupMemberPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('keanggotaan.view');
    }

    public function view(User $user, GroupMember $groupMember): bool
    {
        return $user->can('keanggotaan.view');
    }

    public function create(User $user): bool
    {
        return $user->can('keanggotaan.create');
    }

    public function update(User $user, GroupMember $groupMember): bool
    {
        return $user->can('keanggotaan.update');
    }

    public function delete(User $user, GroupMember $groupMember): bool
    {
        return $user->can('keanggotaan.delete');
    }

    public function restore(User $user, GroupMember $groupMember): bool
    {
        return false;
    }

    public function forceDelete(User $user, GroupMember $groupMember): bool
    {
        return false;
    }
}
