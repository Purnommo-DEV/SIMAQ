<?php

namespace App\Policies;

use App\Enums\UserStatus;
use App\Models\Schedule;
use App\Models\User;
use App\Services\GuruAssignmentService;

class SchedulePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('jadwal.view');
    }

    public function view(User $user, Schedule $schedule): bool
    {
        if (! $user->can('jadwal.view')) {
            return false;
        }

        return ! $user->isTeacher() || ($schedule->group && app(GuruAssignmentService::class)->userCanAccessGroup($user, $schedule->group));
    }

    public function create(User $user): bool
    {
        return $user->can('jadwal.create');
    }

    public function update(User $user, Schedule $schedule): bool
    {
        return $user->can('jadwal.update') && (! $user->isTeacher() || ($schedule->group && app(GuruAssignmentService::class)->userCanAccessGroup($user, $schedule->group)));
    }

    public function delete(User $user, Schedule $schedule): bool
    {
        return $user->can('jadwal.delete') && (! $user->isTeacher() || ($schedule->group && app(GuruAssignmentService::class)->userCanAccessGroup($user, $schedule->group)));
    }

    public function start(User $user, Schedule $schedule): bool
    {
        return $user->isTeacher()
            && $user->can('jadwal.view')
            && $schedule->status === UserStatus::Active
            && $schedule->group
            && app(GuruAssignmentService::class)->userCanAccessGroup($user, $schedule->group);
    }

    public function restore(User $user, Schedule $schedule): bool
    {
        return false;
    }

    public function forceDelete(User $user, Schedule $schedule): bool
    {
        return false;
    }
}
