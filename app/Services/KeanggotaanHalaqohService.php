<?php

namespace App\Services;

use App\Enums\RoleCode;
use App\Enums\UserStatus;
use App\Models\GroupMember;
use App\Models\Participant;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class KeanggotaanHalaqohService
{
    public function __construct(
        private readonly GuruAssignmentService $guruAssignmentService,
    ) {}

    /**
     * User is the management source while Participant remains the operational
     * profile required by memberships, attendance, journals, and reports.
     *
     * @return Collection<int, array{
     *     user_id:int|null,
     *     participant_id:int,
     *     name:string,
     *     username:string|null,
     *     email:string|null,
     *     phone:string|null,
     *     gender:string|null,
     *     gender_label:string,
     *     latest_topic:string|null,
     *     group_labels:list<string>,
     *     assignable:bool
     * }>
     */
    public function membershipCandidates(): Collection
    {
        $participantUsers = User::query()
            ->active()
            ->whereHas('role', fn (Builder $query) => $query
                ->where('code', RoleCode::Participant->value))
            ->whereHas('participantProfiles', fn (Builder $query) => $query
                ->where('participant_teacher_user.status', UserStatus::Active->value)
                ->where('participants.status', UserStatus::Active->value))
            ->with([
                'participantProfiles' => fn ($query) => $query
                    ->wherePivot('status', UserStatus::Active->value)
                    ->where('participants.status', UserStatus::Active->value)
                    ->with($this->candidateProfileRelations()),
            ])
            ->orderBy('name')
            ->get(['id', 'name', 'username', 'email', 'status']);

        $accountCandidates = $participantUsers
            ->map(fn (User $user) => $this->candidateFromProfile(
                $user->participantProfiles->first(),
                $user,
            ))
            ->filter()
            ->values();

        $accountProfileIds = $accountCandidates->pluck('participant_id');

        $legacyCandidates = Participant::query()
            ->active()
            ->whereHas('memberships', fn (Builder $query) => $query->active())
            ->when(
                $accountProfileIds->isNotEmpty(),
                fn (Builder $query) => $query->whereNotIn('id', $accountProfileIds),
            )
            ->with($this->candidateProfileRelations())
            ->orderBy('full_name')
            ->get(['id', 'full_name', 'gender', 'phone', 'status'])
            ->map(fn (Participant $participant) => $this->candidateFromProfile($participant))
            ->filter()
            ->values();

        return $accountCandidates
            ->concat($legacyCandidates)
            ->sortBy(fn (array $candidate) => mb_strtolower($candidate['name']))
            ->values();
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{draw:int,recordsTotal:int,recordsFiltered:int,data:Collection<int,GroupMember>}
     */
    public function datatable(array $payload): array
    {
        $query = GroupMember::query()
            ->with([
                'participant:id,full_name',
                'group:id,teacher_id,teacher_user_id,name',
                'group.teacher:id,full_name',
                'group.teacherUser:id,name',
            ])
            ->select(['id', 'participant_id', 'group_id', 'joined_at', 'left_at', 'status', 'created_at']);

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
     * @param  array<string, mixed>  $data
     */
    public function store(array $data): GroupMember
    {
        $data = $this->normalizeLifecycleDates($data);

        $this->ensureActiveMembershipIsUnique($data);

        $groupMember = GroupMember::query()->create($data);
        $this->guruAssignmentService->syncMembershipAssignment($groupMember);

        Log::info('Tambah Keanggotaan Halaqoh.', [
            'group_member_id' => $groupMember->id,
            'participant_id' => $groupMember->participant_id,
            'group_id' => $groupMember->group_id,
        ]);

        return $groupMember->loadMissing('participant', 'group.teacher', 'group.teacherUser');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(GroupMember $groupMember, array $data): GroupMember
    {
        $data = $this->normalizeLifecycleDates($data);

        $this->ensureActiveMembershipIsUnique($data, $groupMember);

        $groupMember->update($data);
        $this->guruAssignmentService->syncMembershipAssignment($groupMember);

        if (($data['status'] ?? null) === UserStatus::Inactive->value) {
            $this->guruAssignmentService->deactivateMembershipAssignment($groupMember);
        }

        Log::info('Ubah Keanggotaan Halaqoh.', [
            'group_member_id' => $groupMember->id,
            'participant_id' => $groupMember->participant_id,
            'group_id' => $groupMember->group_id,
        ]);

        return $groupMember->refresh()->loadMissing('participant', 'group.teacher', 'group.teacherUser');
    }

    public function destroy(GroupMember $groupMember): GroupMember
    {
        $groupMember->update([
            'left_at' => $groupMember->left_at ?? Carbon::today()->toDateString(),
            'status' => UserStatus::Inactive->value,
        ]);
        $this->guruAssignmentService->deactivateMembershipAssignment($groupMember);

        Log::info('Nonaktifkan Keanggotaan Halaqoh.', [
            'group_member_id' => $groupMember->id,
            'participant_id' => $groupMember->participant_id,
            'group_id' => $groupMember->group_id,
        ]);

        return $groupMember->refresh()->loadMissing('participant', 'group.teacher', 'group.teacherUser');
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function applyFilter(Builder $query, array $payload): void
    {
        $search = $payload['search']['value'] ?? null;

        if (is_string($search) && $search !== '') {
            $query->where(function (Builder $query) use ($search) {
                $query->whereHas('participant', fn (Builder $query) => $query->where('full_name', 'like', "%{$search}%"))
                    ->orWhereHas('group', fn (Builder $query) => $query->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('group.teacherUser', fn (Builder $query) => $query->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('group.teacher', fn (Builder $query) => $query->where('full_name', 'like', "%{$search}%"));
            });
        }

        $participantId = $payload['participant_id'] ?? null;

        if (is_numeric($participantId)) {
            $query->where('participant_id', (int) $participantId);
        }

        $groupId = $payload['group_id'] ?? null;

        if (is_numeric($groupId)) {
            $query->where('group_id', (int) $groupId);
        }

        $status = $payload['status'] ?? null;

        if (is_string($status) && in_array($status, array_column(UserStatus::cases(), 'value'), true)) {
            $query->where('status', $status);
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function applyOrder(Builder $query, array $payload): void
    {
        $columns = [
            3 => 'joined_at',
            4 => 'left_at',
            5 => 'status',
            6 => 'created_at',
        ];

        $columnIndex = (int) ($payload['order'][0]['column'] ?? 3);
        $direction = ($payload['order'][0]['dir'] ?? 'desc') === 'asc' ? 'asc' : 'desc';
        $column = $columns[$columnIndex] ?? 'joined_at';

        $query->orderBy($column, $direction)->orderBy('id');
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function normalizeLifecycleDates(array $data): array
    {
        if (($data['status'] ?? null) === UserStatus::Inactive->value && empty($data['left_at'])) {
            $data['left_at'] = Carbon::today()->toDateString();
        }

        if (($data['status'] ?? null) === UserStatus::Active->value) {
            $data['left_at'] = null;
        }

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function ensureActiveMembershipIsUnique(array $data, ?GroupMember $currentMembership = null): void
    {
        if (($data['status'] ?? null) !== UserStatus::Active->value) {
            return;
        }

        $query = GroupMember::query()
            ->active()
            ->where('participant_id', $data['participant_id'])
            ->where('group_id', $data['group_id']);

        if ($currentMembership) {
            $query->whereKeyNot($currentMembership->id);
        }

        if (! $query->exists()) {
            return;
        }

        throw ValidationException::withMessages([
            'participant_id' => 'Peserta sudah aktif pada halaqoh tersebut.',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function candidateProfileRelations(): array
    {
        return [
            'latestJournal' => fn ($query) => $query->select([
                'participant_journals.id',
                'participant_journals.participant_id',
                'participant_journals.journal_date',
                'participant_journals.topic',
            ]),
            'memberships' => fn ($query) => $query
                ->active()
                ->with('group:id,name')
                ->select(['id', 'participant_id', 'group_id', 'status']),
        ];
    }

    /**
     * @return array{
     *     user_id:int|null,
     *     participant_id:int,
     *     name:string,
     *     username:string|null,
     *     email:string|null,
     *     phone:string|null,
     *     gender:string|null,
     *     gender_label:string,
     *     latest_topic:string|null,
     *     group_labels:list<string>,
     *     assignable:bool
     * }|null
     */
    private function candidateFromProfile(?Participant $participant, ?User $user = null): ?array
    {
        if (! $participant) {
            return null;
        }

        return [
            'user_id' => $user?->id,
            'participant_id' => $participant->id,
            'name' => $user?->name ?? $participant->full_name,
            'username' => $user?->username,
            'email' => $user?->email,
            'phone' => $participant->phone,
            'gender' => $participant->gender?->value,
            'gender_label' => $participant->gender?->label() ?? 'Tidak tersedia',
            'latest_topic' => $participant->latestJournal?->topic,
            'group_labels' => $participant->memberships
                ->pluck('group.name')
                ->filter()
                ->unique()
                ->values()
                ->all(),
            'assignable' => $user !== null,
        ];
    }
}
