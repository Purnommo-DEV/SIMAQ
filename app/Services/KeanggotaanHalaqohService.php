<?php

namespace App\Services;

use App\Enums\RoleCode;
use App\Enums\UserStatus;
use App\Models\Group;
use App\Models\GroupMember;
use App\Models\MemberProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class KeanggotaanHalaqohService
{
    public function __construct(
        private readonly GuruAssignmentService $guruAssignmentService,
        private readonly MemberAccountService $memberAccountService,
    ) {}

    /**
     * MemberProfile is only a compatibility adapter for immutable legacy
     * foreign keys. User remains the source for every selectable person.
     *
     * @return Collection<int, array{
     *     user_id:int,
     *     member_profile_id:int,
     *     name:string,
     *     username:string|null,
     *     email:string|null,
     *     phone:string|null,
     *     gender:string|null,
     *     gender_label:string,
     *     latest_topic:string|null,
     *     group_labels:list<string>,
     * }>
     */
    public function memberCandidates(): Collection
    {
        return $this->memberCandidateQuery()
            ->orderBy('name')
            ->get(['id', 'name', 'username', 'email', 'status'])
            ->map(fn (User $user) => $this->candidateFromUser($user))
            ->filter()
            ->values();
    }

    /**
     * @return array{
     *     audience_gender:string|null,
     *     audience_gender_label:string|null,
     *     candidates:Collection<int, array<string, mixed>>,
     *     active_member_user_ids:list<int>,
     *     protected_memberships:list<array<string, mixed>>,
     * }
     */
    public function membershipManagerData(Group $group): array
    {
        $audienceGender = $group->resolvedAudienceGender();
        $candidates = $this->memberCandidateQuery($group)
            ->orderBy('name')
            ->get(['id', 'name', 'username', 'email', 'status'])
            ->map(fn (User $user) => $this->candidateFromUser($user))
            ->filter()
            ->values();
        $candidateProfileIds = $candidates
            ->pluck('member_profile_id', 'user_id')
            ->map(fn ($profileId) => (int) $profileId)
            ->all();
        $memberships = $this->activeMembershipsForGroup($group);
        $activeMemberUserIds = [];
        $protectedMemberships = [];

        foreach ($memberships as $membership) {
            $profile = $membership->memberProfile;
            $member = $profile?->accountUsers->first();
            $userId = $member?->id;
            $profileMatchesAudience = ! $audienceGender || $profile?->gender === $audienceGender;
            $isSelectable = $userId
                && isset($candidateProfileIds[$userId])
                && $candidateProfileIds[$userId] === $membership->participant_id
                && $profileMatchesAudience;

            if ($isSelectable) {
                $activeMemberUserIds[] = (int) $userId;

                continue;
            }

            $protectedMemberships[] = [
                'id' => $membership->id,
                'user_id' => $userId,
                'name' => $member?->name ?? $profile?->full_name ?? 'Peserta lama',
                'gender_label' => $profile?->gender?->label() ?? 'Tidak tersedia',
                'reason' => $profileMatchesAudience
                    ? 'Akun peserta tidak lagi memenuhi syarat kandidat aktif.'
                    : 'Jenis kelamin peserta tidak sesuai dengan halaqoh ini.',
            ];
        }

        return [
            'audience_gender' => $audienceGender?->value,
            'audience_gender_label' => $audienceGender?->label(),
            'candidates' => $candidates,
            'active_member_user_ids' => array_values(array_unique($activeMemberUserIds)),
            'protected_memberships' => $protectedMemberships,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function synchronize(
        Group $group,
        array $data,
        bool $canCreate,
        bool $canDelete,
    ): array {
        $desiredUserIds = collect($data['user_ids'] ?? [])
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->unique()
            ->values();
        $protectedMembershipIds = collect($data['remove_protected_membership_ids'] ?? [])
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->unique()
            ->values();

        DB::transaction(function () use ($group, $data, $desiredUserIds, $protectedMembershipIds, $canCreate, $canDelete): void {
            $lockedGroup = Group::query()
                ->active()
                ->whereKey($group->id)
                ->lockForUpdate()
                ->first();

            if (! $lockedGroup) {
                throw ValidationException::withMessages([
                    'group' => 'Halaqoh tidak valid atau tidak aktif.',
                ]);
            }

            $candidates = $this->memberCandidateQuery($lockedGroup)
                ->orderBy('name')
                ->get(['id', 'name', 'username', 'email', 'status']);
            $candidateProfiles = $candidates
                ->mapWithKeys(function (User $member): array {
                    $profile = $member->memberProfiles->first();

                    return $profile ? [$member->id => $profile] : [];
                });
            $submittedMembers = User::query()
                ->with(['memberProfiles' => fn ($query) => $query
                    ->wherePivot('status', UserStatus::Active->value)
                    ->where('participants.status', UserStatus::Active->value)])
                ->whereIn('id', $desiredUserIds)
                ->get()
                ->keyBy('id');

            foreach ($desiredUserIds as $userId) {
                if ($candidateProfiles->has($userId)) {
                    continue;
                }

                $profile = $submittedMembers->get($userId)?->memberProfiles->first();

                if ($profile && ! $this->profileMatchesGroupGender($profile, $lockedGroup)) {
                    throw ValidationException::withMessages([
                        'user_ids' => 'Peserta tidak sesuai dengan jenis kelamin Halaqoh.',
                    ]);
                }

                throw ValidationException::withMessages([
                    'user_ids' => 'Peserta tidak aktif atau profil operasionalnya belum siap digunakan.',
                ]);
            }

            $memberships = GroupMember::query()
                ->where('group_id', $lockedGroup->id)
                ->lockForUpdate()
                ->get()
                ->groupBy('participant_id');
            $desiredProfileIds = $desiredUserIds
                ->map(fn (int $userId) => (int) $candidateProfiles->get($userId)->id)
                ->all();
            $currentActiveProfileIds = $memberships
                ->filter(fn (Collection $rows, int $profileId) => in_array($profileId, $candidateProfiles->pluck('id')->all(), true))
                ->filter(fn (Collection $rows) => $rows->contains(fn (GroupMember $membership) => $membership->status === UserStatus::Active))
                ->keys()
                ->map(fn ($profileId) => (int) $profileId)
                ->values();
            $hasAdditions = collect($desiredProfileIds)->diff($currentActiveProfileIds)->isNotEmpty();
            $hasRemovals = $currentActiveProfileIds->diff($desiredProfileIds)->isNotEmpty()
                || $protectedMembershipIds->isNotEmpty();

            if ($hasAdditions && ! $canCreate) {
                throw ValidationException::withMessages([
                    'user_ids' => 'Anda tidak memiliki izin menambah keanggotaan.',
                ]);
            }

            if ($hasRemovals && ! $canDelete) {
                throw ValidationException::withMessages([
                    'user_ids' => 'Anda tidak memiliki izin menonaktifkan keanggotaan.',
                ]);
            }

            foreach ($currentActiveProfileIds->diff($desiredProfileIds) as $profileId) {
                foreach ($memberships->get($profileId, collect())->where('status', UserStatus::Active) as $membership) {
                    $this->deactivateMembership($membership);
                }
            }

            foreach ($desiredProfileIds as $profileId) {
                $rows = $memberships->get($profileId, collect());
                $activeRows = $rows->where('status', UserStatus::Active)->sortBy('id')->values();
                $membership = $activeRows->last();

                foreach ($activeRows->slice(0, -1) as $duplicateMembership) {
                    $this->deactivateMembership($duplicateMembership);
                }

                if (! $membership) {
                    $membership = GroupMember::query()->create([
                        'participant_id' => $profileId,
                        'group_id' => $lockedGroup->id,
                        'joined_at' => $data['joined_at'],
                        'left_at' => null,
                        'status' => UserStatus::Active->value,
                    ]);
                } elseif ($membership->left_at) {
                    $membership->update(['left_at' => null]);
                }

                $this->guruAssignmentService->syncMembershipAssignment($membership->refresh());
            }

            $protectedRows = $memberships
                ->flatten()
                ->whereIn('id', $protectedMembershipIds)
                ->filter(fn (GroupMember $membership) => $membership->status === UserStatus::Active);

            if ($protectedRows->count() !== $protectedMembershipIds->count()) {
                throw ValidationException::withMessages([
                    'remove_protected_membership_ids' => 'Keanggotaan yang dipilih tidak dapat dinonaktifkan.',
                ]);
            }

            foreach ($protectedRows as $membership) {
                $this->deactivateMembership($membership);
            }
        });

        Log::info('Sinkronisasi Keanggotaan Halaqoh.', [
            'group_id' => $group->id,
            'user_ids' => $desiredUserIds->all(),
        ]);

        return $this->membershipManagerData($group->fresh());
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{draw:int,recordsTotal:int,recordsFiltered:int,data:Collection<int,GroupMember>}
     */
    public function datatable(array $payload): array
    {
        $query = GroupMember::query()
            ->with([
                'memberProfile:id,full_name',
                'memberProfile.accountUsers:id,name,username,email,status',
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
        $memberReferenceField = $this->memberReferenceField($data);
        $data = $this->normalizeMemberReference($data);
        $data = $this->normalizeLifecycleDates($data);

        $this->ensureMemberGenderMatchesGroup($data, $memberReferenceField);

        $this->ensureActiveMembershipIsUnique($data, memberReferenceField: $memberReferenceField);

        $groupMember = GroupMember::query()->create($data);
        $this->guruAssignmentService->syncMembershipAssignment($groupMember);

        Log::info('Tambah Keanggotaan Halaqoh.', [
            'group_member_id' => $groupMember->id,
            'participant_id' => $groupMember->participant_id,
            'group_id' => $groupMember->group_id,
        ]);

        return $groupMember->loadMissing('memberProfile.accountUsers', 'group.teacher', 'group.teacherUser');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(GroupMember $groupMember, array $data): GroupMember
    {
        $memberReferenceField = $this->memberReferenceField($data);
        $data = $this->normalizeMemberReference($data);
        $data = $this->normalizeLifecycleDates($data);

        if (($data['status'] ?? null) === UserStatus::Active->value) {
            $this->ensureMemberGenderMatchesGroup($data, $memberReferenceField);
        }

        $this->ensureActiveMembershipIsUnique($data, $groupMember, $memberReferenceField);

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

        return $groupMember->refresh()->loadMissing('memberProfile.accountUsers', 'group.teacher', 'group.teacherUser');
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

        return $groupMember->refresh()->loadMissing('memberProfile.accountUsers', 'group.teacher', 'group.teacherUser');
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function applyFilter(Builder $query, array $payload): void
    {
        $search = $payload['search']['value'] ?? null;

        if (is_string($search) && $search !== '') {
            $query->where(function (Builder $query) use ($search) {
                $query->whereHas('memberProfile.accountUsers', fn (Builder $userQuery) => $userQuery
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('username', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%"))
                    ->orWhereHas('memberProfile', fn (Builder $profileQuery) => $profileQuery
                        ->where('full_name', 'like', "%{$search}%"))
                    ->orWhereHas('group', fn (Builder $query) => $query->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('group.teacherUser', fn (Builder $query) => $query->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('group.teacher', fn (Builder $query) => $query->where('full_name', 'like', "%{$search}%"));
            });
        }

        $userId = $payload['user_id'] ?? null;

        if (is_numeric($userId)) {
            $query->whereHas('memberProfile.accountUsers', fn (Builder $userQuery) => $userQuery
                ->whereKey((int) $userId));
        } elseif (is_numeric($payload['participant_id'] ?? null)) {
            $query->where('participant_id', (int) $payload['participant_id']);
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
     * @return array<string, mixed>
     */
    private function normalizeMemberReference(array $data): array
    {
        if (! empty($data['user_id'])) {
            $member = User::query()
                ->active()
                ->whereHas('role', fn (Builder $query) => $query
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
     * @param  array<string, mixed>  $data
     */
    private function ensureMemberGenderMatchesGroup(array $data, string $memberReferenceField): void
    {
        $group = Group::query()->find($data['group_id'] ?? null);
        $profile = MemberProfile::query()->find($data['participant_id'] ?? null);

        if (! $group || ! $profile || $this->profileMatchesGroupGender($profile, $group)) {
            return;
        }

        throw ValidationException::withMessages([
            $memberReferenceField => 'Peserta tidak sesuai dengan jenis kelamin Halaqoh.',
        ]);
    }

    private function profileMatchesGroupGender(MemberProfile $profile, Group $group): bool
    {
        $audienceGender = $group->resolvedAudienceGender();

        return ! $audienceGender || $profile->gender === $audienceGender;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function ensureActiveMembershipIsUnique(
        array $data,
        ?GroupMember $currentMembership = null,
        string $memberReferenceField = 'user_id',
    ): void {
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
            $memberReferenceField => 'User sudah aktif pada halaqoh tersebut.',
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
     * @return array<string, mixed>
     */
    private function memberCandidateQuery(?Group $group = null): Builder
    {
        $audienceGender = $group?->resolvedAudienceGender();

        return User::query()
            ->active()
            ->whereHas('role', fn (Builder $query) => $query
                ->where('code', RoleCode::Member->value))
            ->whereHas('memberProfiles', function (Builder $query) use ($audienceGender): void {
                $query->where('participant_teacher_user.status', UserStatus::Active->value)
                    ->where('participants.status', UserStatus::Active->value);

                if ($audienceGender) {
                    $query->where('participants.gender', $audienceGender->value);
                }
            })
            ->with([
                'memberProfiles' => function ($query) use ($audienceGender): void {
                    $query->wherePivot('status', UserStatus::Active->value)
                        ->where('participants.status', UserStatus::Active->value);

                    if ($audienceGender) {
                        $query->where('participants.gender', $audienceGender->value);
                    }

                    $query->with($this->candidateProfileRelations());
                },
            ]);
    }

    /**
     * @return Collection<int, GroupMember>
     */
    private function activeMembershipsForGroup(Group $group): Collection
    {
        return GroupMember::query()
            ->active()
            ->where('group_id', $group->id)
            ->with(['memberProfile.accountUsers'])
            ->orderBy('id')
            ->get();
    }

    private function deactivateMembership(GroupMember $membership): void
    {
        $membership->update([
            'left_at' => $membership->left_at ?? Carbon::today()->toDateString(),
            'status' => UserStatus::Inactive->value,
        ]);
        $this->guruAssignmentService->deactivateMembershipAssignment($membership);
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
     *     user_id:int,
     *     member_profile_id:int,
     *     name:string,
     *     username:string|null,
     *     email:string|null,
     *     phone:string|null,
     *     gender:string|null,
     *     gender_label:string,
     *     latest_topic:string|null,
     *     group_labels:list<string>,
     * }|null
     */
    private function candidateFromUser(User $user): ?array
    {
        $memberProfile = $user->memberProfiles->first();

        if (! $memberProfile) {
            return null;
        }

        return [
            'user_id' => $user->id,
            'member_profile_id' => $memberProfile->id,
            'name' => $user->name,
            'username' => $user->username,
            'email' => $user->email,
            'phone' => $memberProfile->phone,
            'gender' => $memberProfile->gender?->value,
            'gender_label' => $memberProfile->gender?->label() ?? 'Tidak tersedia',
            'latest_topic' => $memberProfile->latestJournal?->topic,
            'group_labels' => $memberProfile->memberships
                ->pluck('group.name')
                ->filter()
                ->unique()
                ->values()
                ->all(),
        ];
    }
}
