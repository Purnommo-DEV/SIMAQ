<?php

namespace App\Policies;

use App\Models\User;
use App\Services\GuruAssignmentService;
use App\Services\MemberAccountService;

class UserPolicy
{
    public function __construct(
        private readonly GuruAssignmentService $guruAssignmentService,
        private readonly MemberAccountService $memberAccountService,
    ) {}

    public function viewMemberPortal(User $user, User $target): bool
    {
        return $user->id === $target->id && $user->isMember();
    }

    public function viewAny(User $user): bool
    {
        return $user->can('user.view');
    }

    public function viewLearningHistoryAny(User $user): bool
    {
        return $user->can('timeline.view');
    }

    public function viewLearningHistory(User $user, User $target): bool
    {
        if (! $user->can('timeline.view') || ! $target->isMember()) {
            return false;
        }

        if ($user->isSuperAdmin() || $user->isAdmin()) {
            return true;
        }

        if ($user->id === $target->id) {
            return true;
        }

        $memberProfile = $this->memberAccountService->profileFor($target);

        return $memberProfile !== null
            && $user->isTeacher()
            && $this->guruAssignmentService->memberProfileIsAssignedToUser($memberProfile->id, $user);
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
