<?php

namespace App\Services;

use App\Enums\RoleCode;
use App\Enums\UserStatus;
use App\Models\Group;
use App\Models\GroupMember;
use App\Models\MemberTeacherAssignment;
use App\Models\Role;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class GuruAssignmentService
{
    /**
     * @return Builder<User>
     */
    public function guruUsersQuery(): Builder
    {
        $this->ensureUsersForActiveLegacyTeachers();

        return User::query()
            ->active()
            ->where(function (Builder $query) {
                $query->whereHas('role', fn (Builder $roleQuery) => $roleQuery->where('code', RoleCode::Teacher->value))
                    ->orWhereHas('roles', fn (Builder $roleQuery) => $roleQuery->where('code', RoleCode::Teacher->value));
            });
    }

    /**
     * @return Collection<int, User>
     */
    public function guruUsers(): Collection
    {
        return $this->guruUsersQuery()
            ->orderBy('name')
            ->get(['id', 'teacher_id', 'name', 'email']);
    }

    public function ensureUsersForActiveLegacyTeachers(): void
    {
        $role = Role::query()->firstOrCreate(
            ['code' => RoleCode::Teacher->value],
            [
                'name' => RoleCode::Teacher->label(),
                'guard_name' => 'web',
                'status' => UserStatus::Active->value,
            ],
        );

        Teacher::query()
            ->active()
            ->whereDoesntHave('user')
            ->each(function (Teacher $teacher) use ($role) {
                $email = $this->availableEmailForTeacher($teacher);

                $user = User::withTrashed()
                    ->where('teacher_id', $teacher->id)
                    ->first();

                if (! $user) {
                    $user = User::query()->create([
                        'role_id' => $role->id,
                        'teacher_id' => $teacher->id,
                        'name' => $teacher->full_name,
                        'username' => $this->uniqueUsername("guru-{$teacher->id}"),
                        'email' => $email,
                        'password' => 'password',
                        'status' => UserStatus::Active->value,
                    ]);
                } else {
                    if ($user->trashed()) {
                        $user->restore();
                    }

                    $user->forceFill([
                        'role_id' => $role->id,
                        'teacher_id' => $teacher->id,
                        'name' => $teacher->full_name,
                        'username' => $this->uniqueUsername("guru-{$teacher->id}", $user->id),
                        'email' => $email,
                        'status' => UserStatus::Active->value,
                    ])->save();
                }

                $user->syncRoles([$role->id]);
            });
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function normalizeGroupTeacherData(array $data): array
    {
        if (! empty($data['teacher_user_id'])) {
            $teacherUser = User::query()->findOrFail((int) $data['teacher_user_id']);

            $data['teacher_user_id'] = $teacherUser->id;
            $data['teacher_id'] = $this->ensureLegacyTeacherForUser($teacherUser);

            return $data;
        }

        if (! empty($data['teacher_id'])) {
            $teacherUserId = $this->teacherUserIdForLegacyTeacher((int) $data['teacher_id']);

            if ($teacherUserId) {
                $data['teacher_user_id'] = $teacherUserId;
            }
        }

        return $data;
    }

    public function ensureLegacyTeacherForUser(User $user): int
    {
        if ($user->teacher_id) {
            return (int) $user->teacher_id;
        }

        $teacher = $user->email
            ? Teacher::withTrashed()->where('email', $user->email)->first()
            : null;

        if (! $teacher) {
            $teacher = Teacher::query()->create([
                'full_name' => $user->name,
                'email' => $user->email,
                'status' => UserStatus::Active->value,
            ]);
        } else {
            if ($teacher->trashed()) {
                $teacher->restore();
            }

            $teacher->forceFill([
                'full_name' => $teacher->full_name ?: $user->name,
                'email' => $teacher->email ?: $user->email,
                'status' => UserStatus::Active->value,
            ])->save();
        }

        $user->forceFill(['teacher_id' => $teacher->id])->save();

        return $teacher->id;
    }

    public function teacherUserIdForLegacyTeacher(?int $teacherId): ?int
    {
        if (! $teacherId) {
            return null;
        }

        return User::query()
            ->where('teacher_id', $teacherId)
            ->value('id');
    }

    public function teacherUserIdForGroup(Group $group): ?int
    {
        return $group->teacher_user_id ?: $this->teacherUserIdForLegacyTeacher($group->teacher_id);
    }

    public function teacherUserIdForWork(Group $group, User $user): ?int
    {
        if (! $user->isTeacher()) {
            return $this->teacherUserIdForGroup($group);
        }

        if ($this->userCanAccessGroup($user, $group)) {
            return $user->id;
        }

        throw new AuthorizationException;
    }

    public function legacyTeacherIdForWork(Group $group, User $user): int
    {
        if (! $user->isTeacher()) {
            return (int) $group->teacher_id;
        }

        if ($user->teacher_id && $user->managesTeacher($group->teacher_id)) {
            return (int) $user->teacher_id;
        }

        return $this->ensureLegacyTeacherForUser($user);
    }

    public function userCanAccessGroup(User $user, Group $group): bool
    {
        if (! $user->isTeacher()) {
            return true;
        }

        $teacherUserId = $this->teacherUserIdForGroup($group);

        if ($teacherUserId && $user->managesTeacherUser((int) $teacherUserId)) {
            return true;
        }

        return $user->managesTeacher($group->teacher_id);
    }

    /**
     * @return array<int, int>
     */
    public function visibleGroupIds(User $user): array
    {
        if (! $user->isTeacher()) {
            return [];
        }

        return Group::query()
            ->active()
            ->where(function (Builder $query) use ($user) {
                $query->where('teacher_user_id', $user->id);

                if ($user->teacher_id) {
                    $query->orWhere('teacher_id', $user->teacher_id);
                }
            })
            ->pluck('id')
            ->map(fn (int $id) => (int) $id)
            ->values()
            ->all();
    }

    /**
     * @return array<int, int>
     */
    public function visibleMemberProfileIds(User $user): array
    {
        if (! $user->isTeacher()) {
            return [];
        }

        $today = Carbon::today()->toDateString();

        $assignedIds = MemberTeacherAssignment::query()
            ->active()
            ->where('user_id', $user->id)
            ->where(function (Builder $query) use ($today) {
                $query->whereNull('assigned_at')
                    ->orWhereDate('assigned_at', '<=', $today);
            })
            ->where(function (Builder $query) use ($today) {
                $query->whereNull('ended_at')
                    ->orWhereDate('ended_at', '>=', $today);
            })
            ->pluck('participant_id');

        $fallbackIds = GroupMember::query()
            ->active()
            ->whereIn('group_id', $this->visibleGroupIds($user))
            ->whereDate('joined_at', '<=', $today)
            ->where(function (Builder $query) use ($today) {
                $query->whereNull('left_at')
                    ->orWhereDate('left_at', '>=', $today);
            })
            ->pluck('participant_id');

        return $assignedIds
            ->merge($fallbackIds)
            ->unique()
            ->map(fn (int $id) => (int) $id)
            ->values()
            ->all();
    }

    public function memberProfileIsAssignedToUser(int $memberProfileId, User $user): bool
    {
        if (! $user->isTeacher()) {
            return true;
        }

        return in_array($memberProfileId, $this->visibleMemberProfileIds($user), true);
    }

    public function syncMembershipAssignment(GroupMember $membership): void
    {
        $membership->loadMissing('group');
        $teacherUserId = $this->teacherUserIdForGroup($membership->group);

        if (! $teacherUserId) {
            return;
        }

        MemberTeacherAssignment::query()->updateOrCreate([
            'participant_id' => $membership->participant_id,
            'user_id' => $teacherUserId,
            'assigned_at' => $membership->joined_at?->toDateString(),
        ], [
            'ended_at' => $membership->left_at?->toDateString(),
            'status' => $membership->status?->value ?? UserStatus::Active->value,
        ]);
    }

    public function syncGroupMembershipAssignments(Group $group): void
    {
        $group->memberships()
            ->get()
            ->each(fn (GroupMember $membership) => $this->syncMembershipAssignment($membership));
    }

    public function deactivateMembershipAssignment(GroupMember $membership): void
    {
        $membership->loadMissing('group');
        $teacherUserId = $this->teacherUserIdForGroup($membership->group);

        if (! $teacherUserId) {
            return;
        }

        $hasOtherActiveMembership = GroupMember::query()
            ->active()
            ->where('participant_id', $membership->participant_id)
            ->whereKeyNot($membership->id)
            ->whereHas('group', function (Builder $query) use ($teacherUserId, $membership) {
                $query->where('teacher_user_id', $teacherUserId);

                if ($membership->group?->teacher_id) {
                    $query->orWhere('teacher_id', $membership->group->teacher_id);
                }
            })
            ->exists();

        if ($hasOtherActiveMembership) {
            return;
        }

        MemberTeacherAssignment::query()
            ->active()
            ->where('participant_id', $membership->participant_id)
            ->where('user_id', $teacherUserId)
            ->update([
                'ended_at' => $membership->left_at?->toDateString() ?? Carbon::today()->toDateString(),
                'status' => UserStatus::Inactive->value,
            ]);
    }

    private function availableEmailForTeacher(Teacher $teacher): string
    {
        $fallback = "guru-{$teacher->id}@simaq.local";
        $email = $teacher->email ?: $fallback;

        $emailIsTaken = User::withTrashed()
            ->where('email', $email)
            ->where(function (Builder $query) use ($teacher) {
                $query->whereNull('teacher_id')
                    ->orWhere('teacher_id', '!=', $teacher->id);
            })
            ->exists();

        return $emailIsTaken ? $fallback : $email;
    }

    private function uniqueUsername(string $base, ?int $ignoreUserId = null): string
    {
        $username = $base;
        $suffix = 2;

        while (
            User::withTrashed()
                ->where('username', $username)
                ->when($ignoreUserId, fn (Builder $query) => $query->whereKeyNot($ignoreUserId))
                ->exists()
        ) {
            $username = "{$base}-{$suffix}";
            $suffix++;
        }

        return $username;
    }
}
