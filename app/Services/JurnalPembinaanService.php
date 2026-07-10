<?php

namespace App\Services;

use App\Models\Group;
use App\Models\GroupMember;
use App\Models\Participant;
use App\Models\ParticipantJournal;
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
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     * @return array{draw:int,recordsTotal:int,recordsFiltered:int,data:Collection<int,ParticipantJournal>}
     */
    public function datatable(array $payload, User $user): array
    {
        $query = ParticipantJournal::query()
            ->with([
                'participant:id,full_name',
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
    public function studentCardsFor(User $user): Collection
    {
        $visibleGroupIds = null;
        $participantQuery = Participant::query()
            ->active()
            ->orderBy('full_name');

        if ($user->isTeacher()) {
            $participantIds = $this->guruAssignmentService->visibleParticipantIds($user);
            $visibleGroupIds = $this->guruAssignmentService->visibleGroupIds($user);

            if ($participantIds === []) {
                return collect();
            }

            $participantQuery->whereIn('id', $participantIds);
        }

        $participants = $participantQuery
            ->with([
                'memberships' => function ($query) use ($visibleGroupIds) {
                    $query->active()
                        ->with(['group:id,teacher_id,teacher_user_id,name', 'group.teacher:id,full_name', 'group.teacherUser:id,name'])
                        ->whereHas('group', fn (Builder $query) => $query->active());

                    if (is_array($visibleGroupIds)) {
                        $query->whereIn('group_id', $visibleGroupIds);
                    }
                },
            ])
            ->get(['id', 'full_name', 'gender', 'status']);

        if ($participants->isEmpty()) {
            return collect();
        }

        $participantIds = $participants->pluck('id')->all();
        $journals = ParticipantJournal::query()
            ->with(['group:id,teacher_id,teacher_user_id,name', 'group.teacherUser:id,name', 'teacher:id,full_name', 'teacherUser:id,name'])
            ->whereIn('participant_id', $participantIds)
            ->orderByDesc('journal_date')
            ->orderByDesc('id')
            ->get();
        $latestJournals = $journals->unique('participant_id')->keyBy('participant_id');
        $journalCounts = $journals->countBy('participant_id');

        return $participants
            ->map(function (Participant $participant) use ($latestJournals, $journalCounts) {
                /** @var ParticipantJournal|null $latestJournal */
                $latestJournal = $latestJournals->get($participant->id);
                $memberships = $participant->memberships
                    ->filter(fn (GroupMember $membership) => $membership->group !== null)
                    ->values();
                $defaultMembership = $memberships->first();
                $status = $this->coachingStatusFor($latestJournal?->journal_date);
                $groupLabels = $memberships
                    ->map(fn (GroupMember $membership) => $membership->group?->name)
                    ->filter()
                    ->unique()
                    ->values();

                return [
                    'id' => $participant->id,
                    'full_name' => $participant->full_name,
                    'initial' => mb_strtoupper(mb_substr($participant->full_name, 0, 1)),
                    'gender_label' => $participant->gender?->label() ?? '-',
                    'status_label' => $participant->status?->label() ?? '-',
                    'group_ids' => $memberships->pluck('group_id')->filter()->values()->all(),
                    'group_labels' => $groupLabels->all(),
                    'group_display' => $groupLabels->isNotEmpty() ? $groupLabels->implode(', ') : 'Belum ada halaqoh aktif',
                    'default_group_id' => $defaultMembership?->group_id,
                    'default_group_label' => $defaultMembership?->group?->name,
                    'default_teacher_label' => $defaultMembership?->group?->teacherLabel(),
                    'current_progress' => $latestJournal?->topic ?: 'Belum ada progress pembinaan',
                    'current_target' => $latestJournal?->next_target ?: 'Target berikutnya belum ditentukan',
                    'last_coaching_label' => $this->lastCoachingLabel($latestJournal?->journal_date),
                    'coaching_status_label' => $status['label'],
                    'coaching_status_class' => $status['class'],
                    'journals_count' => (int) ($journalCounts->get($participant->id) ?? 0),
                ];
            })
            ->values();
    }

    /**
     * @return Collection<int, Participant>
     */
    public function participantsForFilter(User $user): Collection
    {
        if (! $user->isTeacher()) {
            return Participant::query()->active()->orderBy('full_name')->get(['id', 'full_name']);
        }

        $participantIds = $this->guruAssignmentService->visibleParticipantIds($user);

        return Participant::query()
            ->active()
            ->whereIn('id', $participantIds)
            ->orderBy('full_name')
            ->get(['id', 'full_name']);
    }

    /**
     * @return Collection<int, Participant>
     */
    public function participantsForGroup(Group $group, User $user, ?string $journalDate = null): Collection
    {
        $this->ensureGroupAccessible($group, $user);

        return $this->eligibleParticipants($group, $journalDate ?: now()->toDateString());
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function store(array $data, User $user): ParticipantJournal
    {
        $group = Group::query()->with(['teacher', 'teacherUser'])->findOrFail($data['group_id']);
        $teacherUserId = $this->guruAssignmentService->teacherUserIdForWork($group, $user);
        $teacherId = $this->guruAssignmentService->legacyTeacherIdForWork($group, $user);

        $this->ensureParticipantBelongsToGroup($group, (int) $data['participant_id'], $data['journal_date']);

        $data['teacher_id'] = $teacherId;
        $data['teacher_user_id'] = $teacherUserId;
        $journal = ParticipantJournal::query()->create($data);

        Log::info('Tambah Jurnal Pembinaan.', [
            'participant_journal_id' => $journal->id,
            'participant_id' => $journal->participant_id,
            'group_id' => $journal->group_id,
            'teacher_id' => $journal->teacher_id,
            'teacher_user_id' => $journal->teacher_user_id,
            'journal_date' => $journal->journal_date?->toDateString(),
        ]);

        return $journal->loadMissing('participant', 'group.teacher', 'group.teacherUser', 'teacher', 'teacherUser');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(ParticipantJournal $journal, array $data, User $user): ParticipantJournal
    {
        $group = Group::query()->with(['teacher', 'teacherUser'])->findOrFail($data['group_id']);

        $this->ensureParticipantBelongsToGroup($group, (int) $data['participant_id'], $data['journal_date']);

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

        Log::info('Edit Jurnal Pembinaan.', [
            'participant_journal_id' => $journal->id,
            'participant_id' => $journal->participant_id,
            'group_id' => $journal->group_id,
            'teacher_id' => $journal->teacher_id,
            'teacher_user_id' => $journal->teacher_user_id,
            'journal_date' => $journal->journal_date?->toDateString(),
        ]);

        return $journal->refresh()->loadMissing('participant', 'group.teacher', 'group.teacherUser', 'teacher', 'teacherUser');
    }

    private function applyVisibility(Builder $query, User $user): void
    {
        if (! $user->isTeacher()) {
            return;
        }

        $participantIds = $this->guruAssignmentService->visibleParticipantIds($user);

        if ($participantIds === []) {
            $query->whereRaw('1 = 0');

            return;
        }

        $query->whereIn('participant_id', $participantIds);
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
                    ->orWhereHas('participant', fn (Builder $query) => $query->where('full_name', 'like', "%{$search}%"))
                    ->orWhereHas('group', fn (Builder $query) => $query->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('teacher', fn (Builder $query) => $query->where('full_name', 'like', "%{$search}%"))
                    ->orWhereHas('teacherUser', fn (Builder $query) => $query->where('name', 'like', "%{$search}%"));
            });
        }

        $groupId = $payload['group_id'] ?? null;

        if (is_numeric($groupId)) {
            $query->where('group_id', (int) $groupId);
        }

        $participantId = $payload['participant_id'] ?? null;

        if (is_numeric($participantId)) {
            $query->where('participant_id', (int) $participantId);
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

    private function ensureParticipantBelongsToGroup(Group $group, int $participantId, string $journalDate): void
    {
        $exists = GroupMember::query()
            ->where('group_id', $group->id)
            ->where('participant_id', $participantId)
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
            'participant_id' => 'Peserta harus menjadi anggota halaqoh pada tanggal jurnal.',
        ]);
    }

    /**
     * @return Collection<int, Participant>
     */
    private function eligibleParticipants(Group $group, string $journalDate): Collection
    {
        return GroupMember::query()
            ->with('participant:id,full_name')
            ->where('group_id', $group->id)
            ->whereDate('joined_at', '<=', $journalDate)
            ->where(function (Builder $query) use ($journalDate) {
                $query->whereNull('left_at')
                    ->orWhereDate('left_at', '>=', $journalDate);
            })
            ->whereHas('participant', fn (Builder $query) => $query->active())
            ->get()
            ->pluck('participant')
            ->filter()
            ->sortBy('full_name')
            ->values();
    }

    private function lastCoachingLabel(?Carbon $date): string
    {
        if (! $date) {
            return 'Belum pernah dibina';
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
    private function coachingStatusFor(?Carbon $date): array
    {
        if (! $date) {
            return [
                'label' => 'Belum Dibina',
                'class' => 'bg-amber-50 text-amber-800 ring-amber-600/15',
            ];
        }

        $days = (int) $date->copy()->startOfDay()->diffInDays(now()->startOfDay());

        if ($days === 0) {
            return [
                'label' => 'Dibina Hari Ini',
                'class' => 'bg-emerald-50 text-emerald-800 ring-emerald-600/15',
            ];
        }

        if ($days <= 7) {
            return [
                'label' => 'Aktif Dibina',
                'class' => 'bg-sky-50 text-sky-800 ring-sky-600/15',
            ];
        }

        return [
            'label' => 'Perlu Follow Up',
            'class' => 'bg-amber-50 text-amber-800 ring-amber-600/15',
        ];
    }
}
