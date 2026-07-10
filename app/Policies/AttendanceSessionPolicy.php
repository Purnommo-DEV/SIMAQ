<?php

namespace App\Policies;

use App\Models\AttendanceSession;
use App\Models\User;
use App\Services\GuruAssignmentService;

class AttendanceSessionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('absensi.view');
    }

    public function view(User $user, AttendanceSession $attendanceSession): bool
    {
        if (! $user->can('absensi.view')) {
            return false;
        }

        return ! $user->isTeacher() || $this->teacherCanAccessSession($user, $attendanceSession);
    }

    public function create(User $user): bool
    {
        return $user->can('absensi.create');
    }

    public function update(User $user, AttendanceSession $attendanceSession): bool
    {
        return $user->can('absensi.update') && (! $user->isTeacher() || $this->teacherCanAccessSession($user, $attendanceSession));
    }

    public function delete(User $user, AttendanceSession $attendanceSession): bool
    {
        return $user->can('absensi.delete') && (! $user->isTeacher() || $this->teacherCanAccessSession($user, $attendanceSession));
    }

    public function restore(User $user, AttendanceSession $attendanceSession): bool
    {
        return false;
    }

    public function forceDelete(User $user, AttendanceSession $attendanceSession): bool
    {
        return false;
    }

    private function teacherCanAccessSession(User $user, AttendanceSession $attendanceSession): bool
    {
        if ($attendanceSession->teacher_user_id && $attendanceSession->teacher_user_id === $user->id) {
            return true;
        }

        if ($attendanceSession->teacher_id && $user->managesTeacher($attendanceSession->teacher_id)) {
            return true;
        }

        $attendanceSession->loadMissing('group');

        return $attendanceSession->group
            ? app(GuruAssignmentService::class)->userCanAccessGroup($user, $attendanceSession->group)
            : false;
    }
}
