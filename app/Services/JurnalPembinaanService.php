<?php

namespace App\Services;

use App\Enums\RoleCode;
use App\Enums\UserStatus;
use App\Models\Group;
use App\Models\GroupMember;
use App\Models\LearningJournal;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class JurnalPembinaanService
{
    public function __construct(
        private readonly GuruAssignmentService $guruAssignmentService,
        private readonly MemberAccountService $memberAccountService,
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     * @return array{draw:int,recordsTotal:int,recordsFiltered:int,data:Collection<int,LearningJournal>}
     */
    public function datatable(array $payload, User $user): array
    {
        $query = LearningJournal::query()
            ->with([
                'memberProfile:id,full_name',
                'memberProfile.accountUsers:id,name,username,email,status',
                'group:id,teacher_id,teacher_user_id,name',
                'group.teacherUser:id,name',
                'teacher:id,full_name',
                'teacherUser:id,name',
            ])
            ->select(['id', 'participant_id', 'group_id', 'teacher_id', 'teacher_user_id', 'journal_date', 'topic', 'next_target', 'created_at']);

        $this->applyVisibility($query, $user);

        $recordsTotal = (clone $query)->count();

        $this->applyFilter($query, $payload);
        $recordsFiltered = (clone $query)->count();
        $this->applyOrder($query, $payload);

        $length = max(1, min((int) ($payload['length'] ?? 10), 100));
        $start = max(0, (int) ($payload['start'] ?? 0));

        return [
            'draw' => (int) ($payload['draw'] ?? 1),
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data' => $query->skip($start)->take($length)->get(),
        ];
    }

    /**
     * @return Collection<int, Group>
     */
    public function groupsForFilter(User $user): Collection
    {
        $query = Group::query()
            ->with(['teacher:id,full_name', 'teacherUser:id,name'])
            ->active()
            ->orderBy('name');

        if ($user->isTeacher()) {
            $groupIds = $this->guruAssignmentService->visibleGroupIds($user);

            if ($groupIds === []) {
                return collect();
            }

            $query->whereIn('id', $groupIds);
        }

        return $query->get(['id', 'teacher_id', 'teacher_user_id', 'name']);
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function memberCardsFor(User $user): Collection
    {
        $visibleGroupIds = $user->isTeacher()
            ? $this->guruAssignmentService->visibleGroupIds($user)
            : null;
        $members = $this->memberUsersQuery($user)
            ->with([
                'memberProfiles' => fn ($profileQuery) => $profileQuery
                    ->wherePivot('status', UserStatus::Active->value)
                    ->where('participants.status', UserStatus::Active->value)
                    ->with([
                        'memberships' => function ($membershipQuery) use ($visibleGroupIds) {
                            $membershipQuery->active()
                                ->with(['group:id,teacher_id,teacher_user_id,name', 'group.teacher:id,full_name', 'group.teacherUser:id,name'])
                                ->whereHas('group', fn (Builder $groupQuery) => $groupQuery->active());

                            if (is_array($visibleGroupIds)) {
                                $membershipQuery->whereIn('group_id', $visibleGroupIds);
                            }
                        },
                    ]),
            ])
            ->orderBy('name')
            ->get(['id', 'role_id', 'name', 'username', 'email', 'status']);

        if ($members->isEmpty()) {
            return collect();
        }

        $memberProfileIds = $members
            ->map(fn (User $member) => $member->memberProfiles->first()?->id)
            ->filter()
            ->values()
            ->all();
        $journals = LearningJournal::query()
            ->with(['group:id,teacher_id,teacher_user_id,name', 'group.teacherUser:id,name', 'teacher:id,full_name', 'teacherUser:id,name'])
            ->whereIn('participant_id', $memberProfileIds)
            ->orderByDesc('journal_date')
            ->orderByDesc('id')
            ->get();
        $latestJournals = $journals->unique('participant_id')->keyBy('participant_id');
        $journalCounts = $journals->countBy('participant_id');

        return $members
            ->map(function (User $member) use ($latestJournals, $journalCounts) {
                $memberProfile = $member->memberProfiles->first();

                if (! $memberProfile) {
                    return null;
                }

                /** @var LearningJournal|null $latestJournal */
                $latestJournal = $latestJournals->get($memberProfile->id);
                $memberships = $memberProfile->memberships
                    ->filter(fn (GroupMember $membership) => $membership->group !== null)
                    ->values();
                $defaultMembership = $memberships->first();
                $status = $this->learningNoteStatusFor($latestJournal?->journal_date);
                $groupLabels = $memberships
                    ->map(fn (GroupMember $membership) => $membership->group?->name)
                    ->filter()
                    ->unique()
                    ->values();

                return [
                    'id' => $member->id,
                    'member_profile_id' => $memberProfile->id,
                    'full_name' => $member->name,
                    'username' => $member->username,
                    'initial' => mb_strtoupper(mb_substr($member->name, 0, 1)),
                    'gender_label' => $memberProfile->gender?->label() ?? '-',
                    'status_label' => $member->status?->label() ?? '-',
                    'group_ids' => $memberships->pluck('group_id')->filter()->values()->all(),
                    'group_labels' => $groupLabels->all(),
                    'group_display' => $groupLabels->isNotEmpty() ? $groupLabels->implode(', ') : 'Belum ada halaqoh aktif',
                    'default_group_id' => $defaultMembership?->group_id,
                    'default_group_label' => $defaultMembership?->group?->name,
                    'default_teacher_label' => $defaultMembership?->group?->teacherLabel(),
                    'current_progress' => $latestJournal?->topic ?: 'Belum ada progress catatan belajar',
                    'last_note_label' => $this->lastLearningNoteLabel($latestJournal?->journal_date),
                    'learning_note_status_label' => $status['label'],
                    'learning_note_status_class' => $status['class'],
                    'journals_count' => (int) ($journalCounts->get($memberProfile->id) ?? 0),
                ];
            })
            ->filter()
            ->values();
    }

    /**
     * @return Collection<int, User>
     */
    public function membersForFilter(User $user): Collection
    {
        return $this->memberUsersQuery($user)
            ->orderBy('name')
            ->get(['id', 'role_id', 'name', 'username', 'email', 'status']);
    }

    /**
     * @return Collection<int, User>
     */
    public function membersForGroup(Group $group, User $user, ?string $journalDate = null): Collection
    {
        $this->ensureGroupAccessible($group, $user);

        return $this->eligibleMembers($group, $journalDate ?: now()->toDateString());
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function store(array $data, User $user): LearningJournal
    {
        $this->ensureJournalDateIsAllowed((string) $data['journal_date'], $user);
        $memberReferenceField = $this->memberReferenceField($data);
        $data = $this->normalizeMemberReference($data);
        $group = Group::query()->with(['teacher', 'teacherUser'])->findOrFail($data['group_id']);
        $teacherUserId = $this->guruAssignmentService->teacherUserIdForWork($group, $user);
        $teacherId = $this->guruAssignmentService->legacyTeacherIdForWork($group, $user);

        $this->ensureMemberBelongsToGroup(
            $group,
            (int) $data['participant_id'],
            $data['journal_date'],
            $memberReferenceField,
        );

        $data['teacher_id'] = $teacherId;
        $data['teacher_user_id'] = $teacherUserId;
        $journal = LearningJournal::query()->create($data);

        Log::info('Tambah Catatan Belajar.', [
            'participant_journal_id' => $journal->id,
            'participant_id' => $journal->participant_id,
            'group_id' => $journal->group_id,
            'teacher_id' => $journal->teacher_id,
            'teacher_user_id' => $journal->teacher_user_id,
            'journal_date' => $journal->journal_date?->toDateString(),
        ]);

        return $journal->loadMissing('memberProfile.accountUsers', 'group.teacher', 'group.teacherUser', 'teacher', 'teacherUser');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(LearningJournal $journal, array $data, User $user): LearningJournal
    {
        $this->ensureJournalDateIsAllowed((string) $data['journal_date'], $user);
        $memberReferenceField = $this->memberReferenceField($data);
        $data = $this->normalizeMemberReference($data);
        $group = Group::query()->with(['teacher', 'teacherUser'])->findOrFail($data['group_id']);

        $this->ensureMemberBelongsToGroup(
            $group,
            (int) $data['participant_id'],
            $data['journal_date'],
            $memberReferenceField,
        );

        if ($user->isTeacher()) {
            $data['teacher_user_id'] = $this->guruAssignmentService->teacherUserIdForWork($group, $user);
            $data['teacher_id'] = $this->guruAssignmentService->legacyTeacherIdForWork($group, $user);
        } else {
            $data['teacher_id'] = $journal->teacher_id ?: $group->teacher_id;
            $data['teacher_user_id'] = $journal->teacher_user_id
                ?: $this->guruAssignmentService->teacherUserIdForLegacyTeacher($journal->teacher_id)
                ?: $group->teacher_user_id;
        }

        $journal->update($data);

        Log::info('Edit Catatan Belajar.', [
            'participant_journal_id' => $journal->id,
            'participant_id' => $journal->participant_id,
            'group_id' => $journal->group_id,
            'teacher_id' => $journal->teacher_id,
            'teacher_user_id' => $journal->teacher_user_id,
            'journal_date' => $journal->journal_date?->toDateString(),
        ]);

        return $journal->refresh()->loadMissing('memberProfile.accountUsers', 'group.teacher', 'group.teacherUser', 'teacher', 'teacherUser');
    }

    public function destroy(LearningJournal $journal, User $user): void
    {
        Log::info('Hapus Catatan Belajar milik Guru.', [
            'participant_journal_id' => $journal->id,
            'participant_id' => $journal->participant_id,
            'group_id' => $journal->group_id,
            'teacher_id' => $journal->teacher_id,
            'teacher_user_id' => $journal->teacher_user_id,
            'deleted_by' => $user->id,
        ]);

        $journal->delete();
    }

    private function applyVisibility(Builder $query, User $user): void
    {
        if (! $user->isTeacher()) {
            return;
        }

        $memberProfileIds = $this->guruAssignmentService->visibleMemberProfileIds($user);

        if ($memberProfileIds === []) {
            $query->whereRaw('1 = 0');

            return;
        }

        $query->whereIn('participant_id', $memberProfileIds);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function applyFilter(Builder $query, array $payload): void
    {
        $search = $payload['search']['value'] ?? null;

        if (is_string($search) && $search !== '') {
            $query->where(function (Builder $query) use ($search) {
                $query->where('topic', 'like', "%{$search}%")
                    ->orWhere('next_target', 'like', "%{$search}%")
                    ->orWhereHas('memberProfile.accountUsers', fn (Builder $memberQuery) => $memberQuery
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('username', 'like', "%{$search}%"))
                    ->orWhereHas('memberProfile', fn (Builder $profileQuery) => $profileQuery
                        ->where('full_name', 'like', "%{$search}%"))
                    ->orWhereHas('group', fn (Builder $query) => $query->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('teacher', fn (Builder $query) => $query->where('full_name', 'like', "%{$search}%"))
                    ->orWhereHas('teacherUser', fn (Builder $query) => $query->where('name', 'like', "%{$search}%"));
            });
        }

        $groupId = $payload['group_id'] ?? null;

        if (is_numeric($groupId)) {
            $query->where('group_id', (int) $groupId);
        }

        $userId = $payload['user_id'] ?? null;

        if (is_numeric($userId)) {
            $query->whereHas('memberProfile.accountUsers', fn (Builder $memberQuery) => $memberQuery
                ->whereKey((int) $userId));
        } elseif (is_numeric($payload['participant_id'] ?? null)) {
            $query->where('participant_id', (int) $payload['participant_id']);
        }

        $dateFrom = $payload['date_from'] ?? null;

        if (is_string($dateFrom) && $dateFrom !== '') {
            $query->whereDate('journal_date', '>=', $dateFrom);
        }

        $dateTo = $payload['date_to'] ?? null;

        if (is_string($dateTo) && $dateTo !== '') {
            $query->whereDate('journal_date', '<=', $dateTo);
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function applyOrder(Builder $query, array $payload): void
    {
        $columns = [
            1 => 'journal_date',
            5 => 'topic',
            7 => 'created_at',
        ];

        $columnIndex = (int) ($payload['order'][0]['column'] ?? 1);
        $direction = ($payload['order'][0]['dir'] ?? 'desc') === 'asc' ? 'asc' : 'desc';
        $column = $columns[$columnIndex] ?? 'journal_date';

        $query->orderBy($column, $direction)->orderBy('id');
    }

    private function ensureGroupAccessible(Group $group, User $user): void
    {
        if (! $user->isTeacher()) {
            return;
        }

        if (! $this->guruAssignmentService->userCanAccessGroup($user, $group)) {
            throw new AuthorizationException;
        }
    }

    private function ensureJournalDateIsAllowed(string $journalDate, User $user): void
    {
        if (! $user->isTeacher()) {
            return;
        }

        try {
            $date = Carbon::createFromFormat('Y-m-d', $journalDate);

            if ($date instanceof Carbon) {
                $date->startOfDay();
            }
        } catch (\Throwable) {
            $date = false;
        }

        if (! $date || $date->format('Y-m-d') !== $journalDate || $date->isAfter(today())) {
            throw ValidationException::withMessages([
                'journal_date' => 'Tanggal pertemuan tidak boleh melebihi hari ini.',
            ]);
        }
    }

    private function ensureMemberBelongsToGroup(
        Group $group,
        int $memberProfileId,
        string $journalDate,
        string $memberReferenceField,
    ): void
    {
        $exists = GroupMember::query()
            ->where('group_id', $group->id)
            ->where('participant_id', $memberProfileId)
            ->whereDate('joined_at', '<=', $journalDate)
            ->where(function (Builder $query) use ($journalDate) {
                $query->whereNull('left_at')
                    ->orWhereDate('left_at', '>=', $journalDate);
            })
            ->exists();

        if ($exists) {
            return;
        }

        throw ValidationException::withMessages([
            $memberReferenceField => 'User harus menjadi anggota halaqoh pada tanggal catatan.',
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function memberReferenceField(array $data): string
    {
        return ! empty($data['user_id']) ? 'user_id' : 'participant_id';
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function normalizeMemberReference(array $data): array
    {
        if (! empty($data['user_id'])) {
            $member = User::query()
                ->active()
                ->whereHas('role', fn (Builder $roleQuery) => $roleQuery
                    ->where('code', RoleCode::Member->value))
                ->find((int) $data['user_id']);
            $memberProfile = $member ? $this->memberAccountService->profileFor($member) : null;

            if (! $memberProfile) {
                throw ValidationException::withMessages([
                    'user_id' => 'User tidak valid atau belum memiliki profil operasional.',
                ]);
            }

            $data['participant_id'] = $memberProfile->id;
        }

        unset($data['user_id']);

        return $data;
    }

    /**
     * @return Builder<User>
     */
    private function memberUsersQuery(User $user): Builder
    {
        $query = User::query()
            ->active()
            ->whereHas('role', fn (Builder $roleQuery) => $roleQuery
                ->where('code', RoleCode::Member->value))
            ->whereHas('memberProfiles', fn (Builder $profileQuery) => $profileQuery
                ->where('participant_teacher_user.status', UserStatus::Active->value)
                ->where('participants.status', UserStatus::Active->value));

        if (! $user->isTeacher()) {
            return $query;
        }

        $memberProfileIds = $this->guruAssignmentService->visibleMemberProfileIds($user);

        if ($memberProfileIds === []) {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereHas('memberProfiles', fn (Builder $profileQuery) => $profileQuery
            ->whereIn('participants.id', $memberProfileIds)
            ->where('participant_teacher_user.status', UserStatus::Active->value));
    }

    /**
     * @return Collection<int, User>
     */
    private function eligibleMembers(Group $group, string $journalDate): Collection
    {
        $memberProfileIds = $this->eligibleMemberProfileIds($group, $journalDate);

        if ($memberProfileIds->isEmpty()) {
            return collect();
        }

        return User::query()
            ->active()
            ->whereHas('role', fn (Builder $roleQuery) => $roleQuery
                ->where('code', RoleCode::Member->value))
            ->whereHas('memberProfiles', fn (Builder $profileQuery) => $profileQuery
                ->whereIn('participants.id', $memberProfileIds)
                ->where('participant_teacher_user.status', UserStatus::Active->value))
            ->with([
                'memberProfiles' => fn ($profileQuery) => $profileQuery
                    ->whereIn('participants.id', $memberProfileIds)
                    ->wherePivot('status', UserStatus::Active->value),
            ])
            ->orderBy('name')
            ->get(['id', 'role_id', 'name', 'username', 'email', 'status']);
    }

    /**
     * @return Collection<int, int>
     */
    private function eligibleMemberProfileIds(Group $group, string $journalDate): Collection
    {
        return $group->memberships()
            ->whereDate('joined_at', '<=', $journalDate)
            ->where(function (Builder $query) use ($journalDate) {
                $query->whereNull('left_at')
                    ->orWhereDate('left_at', '>=', $journalDate);
            })
            ->whereHas('memberProfile', fn (Builder $profileQuery) => $profileQuery->active())
            ->pluck('participant_id')
            ->map(fn (int $id) => (int) $id)
            ->unique()
            ->values();
    }

    private function lastLearningNoteLabel(?Carbon $date): string
    {
        if (! $date) {
            return 'Belum pernah dicatat';
        }

        $days = (int) $date->copy()->startOfDay()->diffInDays(now()->startOfDay());

        return match (true) {
            $days === 0 => 'Hari ini',
            $days === 1 => 'Kemarin',
            default => "{$days} hari lalu",
        };
    }

    /**
     * @return array{label:string,class:string}
     */
    private function learningNoteStatusFor(?Carbon $date): array
    {
        if (! $date) {
            return [
                'label' => 'Belum Dicatat',
                'class' => 'bg-amber-50 text-amber-800 ring-amber-600/15',
            ];
        }

        $days = (int) $date->copy()->startOfDay()->diffInDays(now()->startOfDay());

        if ($days === 0) {
            return [
                'label' => 'Dicatat Hari Ini',
                'class' => 'bg-emerald-50 text-emerald-800 ring-emerald-600/15',
            ];
        }

        if ($days <= 7) {
            return [
                'label' => 'Aktif Dicatat',
                'class' => 'bg-sky-50 text-sky-800 ring-sky-600/15',
            ];
        }

        return [
            'label' => 'Perlu Follow Up',
            'class' => 'bg-amber-50 text-amber-800 ring-amber-600/15',
        ];
    }
}
