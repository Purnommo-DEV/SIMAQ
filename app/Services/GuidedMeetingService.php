<?php

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Enums\RoleCode;
use App\Enums\UserStatus;
use App\Models\AttendanceSession;
use App\Models\Group;
use App\Models\GroupMember;
use App\Models\LearningJournal;
use App\Models\MemberProfile;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class GuidedMeetingService
{
    public function __construct(
        private readonly AbsensiService $absensiService,
        private readonly JurnalPembinaanService $jurnalPembinaanService,
        private readonly GuruAssignmentService $guruAssignmentService,
    ) {}

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function searchMemberCandidates(Group $group, User $user, ?string $search = null): Collection
    {
        $this->ensureGuidedAccess($user);
        $this->ensureGroupIsActive($group);
        $this->ensureGroupAccess($group, $user);

        $date = today();
        $query = User::query()
            ->active()
            ->whereHas('role', fn (Builder $roleQuery) => $roleQuery
                ->where('code', RoleCode::Member->value))
            ->whereHas('memberProfiles', fn (Builder $profileQuery) => $profileQuery
                ->where('participant_teacher_user.status', UserStatus::Active->value)
                ->where('participants.status', UserStatus::Active->value)
                ->when($group->resolvedAudienceGender(), fn (Builder $genderQuery, $gender) => $genderQuery
                    ->where('participants.gender', $gender->value)))
            ->with([
                'memberProfiles' => fn ($profileQuery) => $profileQuery
                    ->wherePivot('status', UserStatus::Active->value)
                    ->where('participants.status', UserStatus::Active->value)
                    ->when($group->resolvedAudienceGender(), fn (Builder $genderQuery, $gender) => $genderQuery
                        ->where('participants.gender', $gender->value))
                    ->with([
                        'latestJournal',
                        'memberships' => fn ($membershipQuery) => $membershipQuery
                            ->active()
                            ->whereDate('joined_at', '<=', $date->toDateString())
                            ->where(function (Builder $dateQuery) use ($date) {
                                $dateQuery->whereNull('left_at')
                                    ->orWhereDate('left_at', '>=', $date->toDateString());
                            })
                            ->with('group:id,name'),
                    ]),
            ])
            ->orderBy('name')
            ->limit(30);

        $term = trim((string) $search);

        if ($term !== '') {
            $query->where(function (Builder $searchQuery) use ($term) {
                $searchQuery->where('name', 'like', "%{$term}%")
                    ->orWhere('username', 'like', "%{$term}%");
            });
        }

        return $query->get(['id', 'name', 'username', 'status'])
            ->map(function (User $member) use ($group) {
                $profile = $member->memberProfiles->first();
                $membership = $profile?->memberships->firstWhere('group_id', $group->id);

                return [
                    'id' => $member->id,
                    'name' => $member->name,
                    'username' => $member->username,
                    'profile_id' => $profile?->id,
                    'gender_label' => $profile?->gender?->label() ?? 'Tidak tersedia',
                    'latest_topic' => $profile?->latestJournal?->topic,
                    'current_target' => $profile?->latestJournal?->next_target,
                    'current_groups' => $profile?->memberships
                        ->pluck('group.name')
                        ->filter()
                        ->unique()
                        ->values()
                        ->all() ?? [],
                    'assigned' => (bool) $membership,
                    'assigned_label' => $membership ? 'Sudah di halaqoh ini' : 'Belum di halaqoh ini',
                ];
            })
            ->values();
    }

    /**
     * Add or reactivate a membership without creating duplicate active rows.
     * The existing teacher assignment synchronisation remains the source of truth.
     *
     * @return array<string, mixed>
     */
    public function addMember(Group $group, int $userId, User $user, string $meetingDate): array
    {
        $this->ensureGuidedAccess($user);
        $this->ensureGroupIsActive($group);
        $this->ensureGroupAccess($group, $user);
        $date = $this->normalizeDate($meetingDate);

        $member = User::query()
            ->active()
            ->whereHas('role', fn (Builder $roleQuery) => $roleQuery
                ->where('code', RoleCode::Member->value))
            ->with(['memberProfiles' => fn ($profileQuery) => $profileQuery
                ->wherePivot('status', UserStatus::Active->value)
                ->where('participants.status', UserStatus::Active->value)])
            ->find($userId);
        $profile = $member?->memberProfiles->first();

        if (! $member || ! $profile) {
            throw ValidationException::withMessages([
                'user_id' => 'Peserta tidak aktif atau profil operasionalnya belum siap digunakan.',
            ]);
        }

        if (! $this->profileMatchesGroupGender($profile, $group)) {
            throw ValidationException::withMessages([
                'user_id' => 'Peserta tidak sesuai dengan jenis kelamin Halaqoh.',
            ]);
        }

        $result = DB::transaction(function () use ($group, $profile, $date) {
            $membership = GroupMember::query()
                ->where('group_id', $group->id)
                ->where('participant_id', $profile->id)
                ->latest('id')
                ->first();
            $alreadyAssigned = $membership
                && $membership->status === UserStatus::Active
                && ! $membership->left_at;

            if (! $membership) {
                $membership = GroupMember::query()->create([
                    'group_id' => $group->id,
                    'participant_id' => $profile->id,
                    'joined_at' => $date->toDateString(),
                    'left_at' => null,
                    'status' => UserStatus::Active->value,
                ]);
            } elseif ($membership->status !== UserStatus::Active || $membership->left_at) {
                $membership->update([
                    'left_at' => null,
                    'status' => UserStatus::Active->value,
                ]);
            }

            $this->guruAssignmentService->syncMembershipAssignment($membership->refresh());

            return [
                'membership' => $membership->refresh(),
                'already_assigned' => $alreadyAssigned,
            ];
        });

        $membership = $result['membership'];

        return [
            'id' => $membership->id,
            'user_id' => $member->id,
            'profile_id' => $profile->id,
            'name' => $member->name,
            'gender_label' => $profile->gender?->label() ?? 'Tidak tersedia',
            'assigned' => true,
            'already_assigned' => $result['already_assigned'],
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function contextForQuery(User $user, mixed $groupId, mixed $meetingDate): ?array
    {
        if (
            ! $user->isTeacher()
            || ! is_numeric($groupId)
            || ! is_string($meetingDate)
            || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $meetingDate)
        ) {
            return null;
        }

        try {
            $date = $this->normalizeDate($meetingDate);
        } catch (ValidationException) {
            return null;
        }

        $group = Group::query()->active()->find((int) $groupId);

        if (! $group) {
            return null;
        }

        return $this->context($group, $date, $user);
    }

    /**
     * @return array<string, mixed>
     */
    public function context(Group $group, Carbon $meetingDate, User $user): array
    {
        $this->ensureGuidedAccess($user);
        $this->ensureGroupIsActive($group);
        $meetingDate = $this->normalizeDate($meetingDate->toDateString());
        $group->loadMissing(['teacher', 'teacherUser', 'recurringSchedule']);

        $members = $this->absensiService->membersForGroup(
            $group,
            $user,
            $meetingDate->toDateString(),
        );
        $session = $this->attendanceSessionFor($group, $meetingDate);
        $details = $session?->details?->keyBy('participant_id') ?? collect();
        $profileIds = $members
            ->map(fn (User $member) => $member->memberProfiles->first()?->id)
            ->filter()
            ->values();
        $journals = $this->journalsForDate($group, $meetingDate, $profileIds);
        $ownedJournals = $journals
            ->filter(fn (LearningJournal $journal) => $this->journalBelongsToUser($journal, $user))
            ->sortByDesc('id')
            ->groupBy('participant_id')
            ->map(fn (Collection $items) => $items->first());

        $memberPayload = $members
            ->map(function (User $member) use ($details, $ownedJournals, $meetingDate, $group) {
                $profile = $member->memberProfiles->first();
                $detail = $profile ? $details->get($profile->id) : null;
                $journal = $profile ? $ownedJournals->get($profile->id) : null;
                $status = $detail?->status?->value;
                $isCompleted = $this->memberIsComplete($detail, $journal);

                return [
                    'id' => $member->id,
                    'profile_id' => $profile?->id,
                    'name' => $member->name,
                    'initial' => mb_strtoupper(mb_substr($member->name, 0, 1)),
                    'gender_label' => $profile?->gender?->label() ?? '-',
                    'group_label' => $group->name,
                    'status' => $status,
                    'status_label' => $status
                        ? AttendanceStatus::tryFrom($status)?->label()
                        : 'Belum dimulai',
                    'absence_reason' => $detail?->remark,
                    'topic' => $journal?->topic,
                    'note' => $journal?->note,
                    'journal_id' => $journal?->id,
                    'completed' => $isCompleted,
                    'meeting_date' => $meetingDate->toDateString(),
                ];
            })
            ->values();

        $summary = $this->summary($memberPayload);
        $schedule = $this->scheduleFor($group, $meetingDate);

        return [
            'group' => [
                'id' => $group->id,
                'name' => $group->name,
                'teacher' => $group->teacherLabel(),
                'location' => $group->location,
            ],
            'meeting_date' => $meetingDate->toDateString(),
            'meeting_date_label' => $meetingDate->locale('id')->translatedFormat('l, d F Y'),
            'meeting_days' => $this->meetingDays($group, $schedule),
            'meeting_time' => $this->meetingTime($group, $schedule),
            'meeting_topic' => $schedule?->topic ?: $session?->topic ?: 'Pertemuan Halaqoh',
            'meeting_status' => $summary['status'],
            'meeting_status_label' => $summary['status_label'],
            'attendance_session_id' => $session?->id,
            'members' => $memberPayload,
            'progress' => $summary,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function saveMember(Group $group, array $data, User $user): array
    {
        $this->ensureGuidedAccess($user);
        $this->ensureGroupIsActive($group);

        $meetingDate = $this->normalizeDate((string) $data['meeting_date']);
        $status = AttendanceStatus::from((string) $data['status']);
        $targetUserId = (int) $data['user_id'];
        $action = (string) ($data['action'] ?? 'continue');

        $result = DB::transaction(function () use ($group, $data, $user, $meetingDate, $status, $targetUserId, $action) {
            $members = $this->absensiService->membersForGroup(
                $group,
                $user,
                $meetingDate->toDateString(),
            );
            $target = $members->firstWhere('id', $targetUserId);

            if (! $target) {
                throw ValidationException::withMessages([
                    'user_id' => 'Anggota tidak termasuk dalam halaqoh yang sedang dibuka.',
                ]);
            }

            $targetProfileId = $target->memberProfiles->first()?->id;

            if (! $targetProfileId) {
                throw ValidationException::withMessages([
                    'user_id' => 'Profil operasional anggota belum siap digunakan.',
                ]);
            }

            $session = $this->attendanceSessionFor($group, $meetingDate, true);
            $existingDetails = $session?->details?->keyBy('participant_id') ?? collect();
            $schedule = $this->scheduleFor($group, $meetingDate);
            $visibleProfileIds = $members
                ->map(fn (User $member) => $member->memberProfiles->first()?->id)
                ->filter()
                ->map(fn (int $id) => (int) $id);
            $preservedDetails = $existingDetails
                ->reject(fn ($detail) => $visibleProfileIds->contains((int) $detail->participant_id))
                ->map(fn ($detail) => [
                    'participant_id' => (int) $detail->participant_id,
                    'status' => $detail->status->value,
                    'remark' => $detail->remark,
                ]);
            $attendanceDetails = $members
                ->map(function (User $member) use ($existingDetails, $targetUserId, $data, $status) {
                    $profileId = $member->memberProfiles->first()?->id;
                    $existing = $profileId ? $existingDetails->get($profileId) : null;
                    $isTarget = (int) $member->id === $targetUserId;

                    if (! $isTarget && ! $existing) {
                        return null;
                    }

                    $memberStatus = $isTarget ? $status->value : $existing->status->value;
                    $remark = $isTarget
                        ? ($status === AttendanceStatus::Present ? null : trim((string) ($data['absence_reason'] ?? '')))
                        : $existing?->remark;

                    return [
                        'user_id' => $member->id,
                        'status' => $memberStatus,
                        'remark' => $remark !== '' ? $remark : null,
                    ];
                })
                ->filter()
                ->concat($preservedDetails)
                ->values()
                ->all();

            $attendanceData = [
                'group_id' => $group->id,
                'meeting_date' => $meetingDate->toDateString(),
                'topic' => $session?->topic
                    ?: $schedule?->topic
                    ?: 'Pertemuan Halaqoh',
                'notes' => $session?->notes ?: $schedule?->notes,
                'details' => $attendanceDetails,
            ];
            if ($session) {
                Gate::forUser($user)->authorize('update', $session);
            }

            $attendance = $session
                ? $this->absensiService->update($session, $attendanceData, $user)
                : $this->absensiService->store($attendanceData, $user);

            $journal = null;

            if ($status === AttendanceStatus::Present) {
                $journal = $this->saveLearningNote(
                    $group,
                    $meetingDate,
                    $targetUserId,
                    $targetProfileId,
                    $data,
                    $user,
                );
            }

            $context = $this->context($group, $meetingDate, $user);
            $remaining = (int) $context['progress']['remaining'];

            if ($action === 'finish' && $remaining > 0) {
                throw ValidationException::withMessages([
                    'action' => 'Masih ada anggota yang belum selesai dicatat.',
                ]);
            }

            return [
                'attendance' => $attendance,
                'journal' => $journal,
                'context' => $context,
                'member' => collect($context['members'])->firstWhere('id', $targetUserId),
                'next_member_id' => collect($context['members'])
                    ->first(fn (array $member) => ! $member['completed'])['id'] ?? null,
                'meeting_completed' => $remaining === 0,
            ];
        });

        return [
            'member' => $result['member'],
            'participant' => $result['member'],
            'progress' => $result['context']['progress'],
            'next_member_id' => $result['next_member_id'],
            'meeting_completed' => $result['meeting_completed'],
            'meeting_status' => $result['context']['meeting_status'],
            'meeting_status_label' => $result['context']['meeting_status_label'],
            'attendance_session_id' => $result['context']['attendance_session_id'],
        ];
    }

    /**
     * Compatibility alias for callers that still use the previous method name.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function saveParticipant(Group $group, array $data, User $user): array
    {
        return $this->saveMember($group, $data, $user);
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function summariesFor(Collection $schedules, User $user, Carbon $meetingDate): Collection
    {
        if (! $user->isTeacher() || $schedules->isEmpty()) {
            return collect();
        }

        $date = $this->normalizeDate($meetingDate->toDateString());
        $groupIds = $schedules->pluck('group_id')->unique()->values();
        $membershipRows = $groupIds->isEmpty()
            ? collect()
            : $this->activeMembershipProfiles($groupIds, $date, $user);
        $profileIds = $membershipRows->pluck('participant_id')->unique()->values();
        $sessions = AttendanceSession::query()
            ->whereIn('group_id', $groupIds)
            ->whereDate('meeting_date', $date->toDateString())
            ->with('details')
            ->orderByDesc('id')
            ->get()
            ->unique('group_id')
            ->keyBy('group_id');
        $journals = $profileIds->isEmpty()
            ? collect()
            : LearningJournal::query()
                ->whereIn('participant_id', $profileIds)
                ->whereIn('group_id', $groupIds)
                ->whereDate('journal_date', $date->toDateString())
                ->get()
                ->filter(fn (LearningJournal $journal) => $this->journalBelongsToUser($journal, $user));

        return $groupIds->mapWithKeys(function (int $groupId) use ($membershipRows, $sessions, $journals) {
            $groupProfiles = $membershipRows
                ->where('group_id', $groupId)
                ->pluck('participant_id')
                ->unique();
            $details = $sessions->get($groupId)?->details?->keyBy('participant_id') ?? collect();
            $groupJournals = $journals
                ->where('group_id', $groupId)
                ->groupBy('participant_id')
                ->map(fn (Collection $items) => $items->sortByDesc('id')->first());
            $members = $groupProfiles->map(function (int $profileId) use ($details, $groupJournals) {
                return [
                    'completed' => $this->memberIsComplete(
                        $details->get($profileId),
                        $groupJournals->get($profileId),
                    ),
                ];
            });
            $summary = $this->summary($members);

            return [$groupId => $summary];
        });
    }

    /**
     * @param  Collection<int, int>  $groupIds
     * @return Collection<int, object{group_id:int,participant_id:int}>
     */
    private function activeMembershipProfiles(Collection $groupIds, Carbon $date, User $user): Collection
    {
        return DB::table('group_members')
            ->join('groups', 'groups.id', '=', 'group_members.group_id')
            ->join('participants', 'participants.id', '=', 'group_members.participant_id')
            ->whereIn('group_members.group_id', $groupIds)
            ->where(function ($query) use ($user, $date) {
                $query->where(function ($groupQuery) use ($user) {
                    $groupQuery->where('groups.teacher_user_id', $user->id);

                    if ($user->teacher_id) {
                        $groupQuery->orWhere('groups.teacher_id', $user->teacher_id);
                    }
                })
                    ->orWhereExists(function ($assignmentQuery) use ($user, $date) {
                        $assignmentQuery
                            ->select('teacher_assignments.participant_id')
                            ->from('participant_teacher_user as teacher_assignments')
                            ->whereColumn('teacher_assignments.participant_id', 'participants.id')
                            ->where('teacher_assignments.user_id', $user->id)
                            ->where('teacher_assignments.status', UserStatus::Active->value)
                            ->where(function ($query) use ($date) {
                                $query->whereNull('teacher_assignments.assigned_at')
                                    ->orWhereDate('teacher_assignments.assigned_at', '<=', $date->toDateString());
                            })
                            ->where(function ($query) use ($date) {
                                $query->whereNull('teacher_assignments.ended_at')
                                    ->orWhereDate('teacher_assignments.ended_at', '>=', $date->toDateString());
                            });
                    });
            })
            ->where('group_members.status', UserStatus::Active->value)
            ->where('participants.status', UserStatus::Active->value)
            ->whereNull('participants.deleted_at')
            ->whereDate('group_members.joined_at', '<=', $date->toDateString())
            ->where(function ($query) use ($date) {
                $query->whereNull('group_members.left_at')
                    ->orWhereDate('group_members.left_at', '>=', $date->toDateString());
            })
            ->whereExists(function ($query) use ($date) {
                $query->select('member_accounts.participant_id')
                    ->from('participant_teacher_user as member_accounts')
                    ->join('users as member_users', 'member_users.id', '=', 'member_accounts.user_id')
                    ->join('roles as member_roles', 'member_roles.id', '=', 'member_users.role_id')
                    ->whereColumn('member_accounts.participant_id', 'participants.id')
                    ->where('member_accounts.status', UserStatus::Active->value)
                    ->where('member_users.status', UserStatus::Active->value)
                    ->whereNull('member_users.deleted_at')
                    ->where('member_roles.code', RoleCode::Member->value)
                    ->where(function ($query) use ($date) {
                        $query->whereNull('member_accounts.assigned_at')
                            ->orWhereDate('member_accounts.assigned_at', '<=', $date->toDateString());
                    })
                    ->where(function ($query) use ($date) {
                        $query->whereNull('member_accounts.ended_at')
                            ->orWhereDate('member_accounts.ended_at', '>=', $date->toDateString());
                    });
            })
            ->select(['group_members.group_id', 'group_members.participant_id'])
            ->distinct()
            ->get();
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $members
     * @return array<string, mixed>
     */
    private function summary(Collection $members): array
    {
        $total = $members->count();
        $completed = $members->where('completed', true)->count();
        $remaining = max($total - $completed, 0);
        $status = $total === 0
            ? 'empty'
            : ($remaining === 0 ? 'completed' : ($completed > 0 ? 'in_progress' : 'not_started'));

        return [
            'total' => $total,
            'completed' => $completed,
            'remaining' => $remaining,
            'percent' => $total > 0 ? (int) floor(($completed / $total) * 100) : 0,
            'status' => $status,
            'status_label' => match ($status) {
                'completed' => 'Selesai',
                'in_progress' => 'Berlangsung',
                'empty' => 'Belum ada anggota',
                default => 'Belum dimulai',
            },
        ];
    }

    private function memberIsComplete(mixed $detail, ?LearningJournal $journal): bool
    {
        if (! $detail) {
            return false;
        }

        if ($detail->status === AttendanceStatus::Present) {
            return $journal !== null;
        }

        return trim((string) ($detail->remark ?? '')) !== '';
    }

    private function saveLearningNote(
        Group $group,
        Carbon $meetingDate,
        int $userId,
        int $profileId,
        array $data,
        User $user,
    ): LearningJournal {
        $journal = $this->ownedJournalQuery($group, $meetingDate, $profileId, $user)
            ->latest('id')
            ->first();
        $journalData = [
            'group_id' => $group->id,
            'user_id' => $userId,
            'participant_id' => $profileId,
            'journal_date' => $meetingDate->toDateString(),
            'topic' => trim((string) $data['topic']),
            'note' => trim((string) $data['note']),
        ];

        if ($journal) {
            Gate::forUser($user)->authorize('update', $journal);

            return $this->jurnalPembinaanService->update($journal, $journalData, $user);
        }

        return $this->jurnalPembinaanService->store($journalData, $user);
    }

    /**
     * @return Builder<LearningJournal>
     */
    private function ownedJournalQuery(Group $group, Carbon $meetingDate, int $profileId, User $user): Builder
    {
        return LearningJournal::query()
            ->where('group_id', $group->id)
            ->where('participant_id', $profileId)
            ->whereDate('journal_date', $meetingDate->toDateString())
            ->where(function (Builder $query) use ($user) {
                $query->where('teacher_user_id', $user->id);

                if ($user->teacher_id) {
                    $query->orWhere('teacher_id', $user->teacher_id);
                }
            });
    }

    /**
     * @return Collection<int, LearningJournal>
     */
    private function journalsForDate(Group $group, Carbon $meetingDate, Collection $profileIds): Collection
    {
        if ($profileIds->isEmpty()) {
            return collect();
        }

        return LearningJournal::query()
            ->where('group_id', $group->id)
            ->whereIn('participant_id', $profileIds)
            ->whereDate('journal_date', $meetingDate->toDateString())
            ->with(['teacher', 'teacherUser'])
            ->orderByDesc('journal_date')
            ->orderByDesc('id')
            ->get();
    }

    private function journalBelongsToUser(LearningJournal $journal, User $user): bool
    {
        if ($journal->teacher_user_id) {
            return (int) $journal->teacher_user_id === (int) $user->id;
        }

        return $journal->teacher_id !== null
            && $user->teacher_id
            && (int) $journal->teacher_id === (int) $user->teacher_id;
    }

    private function attendanceSessionFor(Group $group, Carbon $meetingDate, bool $lock = false): ?AttendanceSession
    {
        $query = AttendanceSession::query()
            ->where('group_id', $group->id)
            ->whereDate('meeting_date', $meetingDate->toDateString())
            ->with('details')
            ->latest('id');

        if ($lock) {
            $query->lockForUpdate();
        }

        return $query->first();
    }

    private function scheduleFor(Group $group, Carbon $meetingDate): ?Schedule
    {
        $recurring = Schedule::query()
            ->recurring()
            ->where('schedules.group_id', $group->id)
            ->orderByDesc('schedules.id')
            ->first();

        if (
            $recurring
            && $recurring->status === UserStatus::Active
            && $recurring->occursOn($meetingDate)
        ) {
            return Schedule::query()
                ->with('sourceSchedule')
                ->occurrences()
                ->active()
                ->where('schedules.group_id', $group->id)
                ->whereDate('schedules.schedule_date', $meetingDate->toDateString())
                ->latest('schedules.id')
                ->first() ?: $recurring;
        }

        if ($recurring && ($meetingDate->isToday() || $meetingDate->isFuture())) {
            return null;
        }

        return Schedule::query()
            ->with('sourceSchedule')
            ->occurrences()
            ->active()
            ->where('schedules.group_id', $group->id)
            ->whereDate('schedules.schedule_date', $meetingDate->toDateString())
            ->latest('schedules.id')
            ->first();
    }

    /**
     * @return list<string>
     */
    private function meetingDays(Group $group, ?Schedule $schedule): array
    {
        $days = $schedule?->meetingDayLabels()
            ?: $schedule?->sourceSchedule?->meetingDayLabels();

        if ($days) {
            return $days;
        }

        return $group->day?->label() ? [$group->day->label()] : [];
    }

    private function meetingTime(Group $group, ?Schedule $schedule): string
    {
        $source = $schedule?->isRecurring() ? $schedule : $schedule?->sourceSchedule;
        $time = $source?->meeting_time ?: $schedule?->meeting_time;

        if ($time) {
            return $time;
        }

        $start = $source?->start_time ?: $group->start_time;
        $end = $source?->end_time ?: $group->end_time;

        return $this->formatTime($start).' - '.$this->formatTime($end);
    }

    private function formatTime(mixed $time): string
    {
        if ($time instanceof \DateTimeInterface) {
            return $time->format('H:i');
        }

        return substr((string) $time, 0, 5);
    }

    private function normalizeDate(string $date): Carbon
    {
        try {
            $parsed = Carbon::createFromFormat('Y-m-d', $date);
        } catch (\Throwable) {
            $parsed = false;
        }

        if (! $parsed || $parsed->format('Y-m-d') !== $date) {
            throw ValidationException::withMessages([
                'meeting_date' => 'Tanggal pertemuan tidak valid.',
            ]);
        }

        return $parsed->startOfDay();
    }

    private function ensureGuidedAccess(User $user): void
    {
        if (
            ! $user->isTeacher()
            || ! $user->can('absensi.create')
            || ! $user->can('jurnal.create')
        ) {
            throw new AuthorizationException;
        }
    }

    private function ensureGroupIsActive(Group $group): void
    {
        if ($group->trashed() || $group->status !== UserStatus::Active) {
            throw ValidationException::withMessages([
                'group' => 'Halaqoh tidak valid atau tidak aktif.',
            ]);
        }
    }

    private function ensureGroupAccess(Group $group, User $user): void
    {
        if ($user->isTeacher() && ! $this->guruAssignmentService->userCanAccessGroup($user, $group)) {
            throw new AuthorizationException;
        }
    }

    private function profileMatchesGroupGender(MemberProfile $profile, Group $group): bool
    {
        $audienceGender = $group->resolvedAudienceGender();

        return ! $audienceGender || $profile->gender === $audienceGender;
    }
}
