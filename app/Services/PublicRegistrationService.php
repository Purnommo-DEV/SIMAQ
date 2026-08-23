<?php

namespace App\Services;

use App\Enums\MemberGender;
use App\Enums\ProgramCode;
use App\Enums\PublicRegistrationStatus;
use App\Enums\RoleCode;
use App\Enums\UserStatus;
use App\Models\Group;
use App\Models\GroupMember;
use App\Models\MemberProfile;
use App\Models\PublicRegistration;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class PublicRegistrationService
{
    public function __construct(
        private readonly UserManagementService $userManagementService,
        private readonly KeanggotaanHalaqohService $keanggotaanHalaqohService,
        private readonly GuruAssignmentService $guruAssignmentService,
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     * @return array{draw:int,recordsTotal:int,recordsFiltered:int,data:Collection<int,PublicRegistration>}
     */
    public function datatable(array $payload): array
    {
        $query = PublicRegistration::query()
            ->with([
                'group:id,name',
                'reviewer:id,name',
                'user:id,name,username,status',
            ])
            ->select([
                'id',
                'full_name',
                'username',
                'gender',
                'phone',
                'address',
                'group_id',
                'status',
                'reviewed_by',
                'reviewed_at',
                'user_id',
                'created_at',
            ]);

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
    public function store(array $data): PublicRegistration
    {
        $data['username'] = strtolower(trim((string) $data['username']));

        return DB::transaction(function () use ($data) {
            $groupIds = $data['group_ids'] ?? [];
            $groupIds = is_array($groupIds) ? array_values(array_unique(array_map('intval', $groupIds))) : [];

            if ($groupIds === [] && ! empty($data['group_id'])) {
                $groupIds = [(int) $data['group_id']];
            }

            if ($groupIds === []) {
                throw ValidationException::withMessages([
                    'group_ids' => 'Pilih minimal satu halaqoh.',
                ]);
            }

            $groups = Group::query()
                ->active()
                ->whereHas('program', fn (Builder $query) => $query
                    ->where('code', ProgramCode::Halaqoh->value))
                ->lockForUpdate()
                ->whereIn('id', $groupIds)
                ->get()
                ->keyBy('id');

            if ($groups->count() !== count($groupIds)) {
                throw ValidationException::withMessages([
                    'group_ids' => 'Satu atau lebih halaqoh tidak tersedia untuk pendaftaran.',
                ]);
            }

            foreach ($groups as $group) {
                $this->ensureGenderMatchesGroup($data['gender'], $group, 'group_ids');
            }

            $this->ensureUsernameIsAvailable($data['username']);
            $this->ensureIdentityIsAvailable($data['full_name'], $data['phone']);

            $role = Role::query()
                ->active()
                ->where('code', RoleCode::Member->value)
                ->lockForUpdate()
                ->firstOrFail();
            $user = $this->userManagementService->store([
                'name' => $data['full_name'],
                'username' => $data['username'],
                'email' => $this->availableEmail($data['username']),
                'password' => $data['password'],
                'role_id' => $role->id,
                'teacher_id' => null,
                'gender' => $data['gender'],
                'phone' => $data['phone'],
                'address' => $data['address'] ?? null,
                'status' => UserStatus::Active->value,
            ]);

            foreach ($groups as $group) {
                $this->activateMembership($user, $group);
            }

            $firstGroupId = $groupIds[0];

            $registration = PublicRegistration::query()->create([
                'full_name' => $data['full_name'],
                'username' => $data['username'],
                'gender' => $data['gender'],
                'phone' => $data['phone'],
                'address' => $data['address'] ?? null,
                'birth_date' => $data['birth_date'] ?? null,
                'group_id' => $firstGroupId,
                'group_ids' => $groupIds,
                'notes' => $data['notes'] ?? null,
                'status' => PublicRegistrationStatus::Approved->value,
                'user_id' => $user->id,
            ]);

            $registration->setRelation('selectedGroups', $groups->values());

            Log::info('Pendaftaran publik membuat akun aktif.', [
                'public_registration_id' => $registration->id,
                'group_ids' => $groupIds,
                'user_id' => $user->id,
                'username' => $registration->username,
            ]);

            return $registration->loadMissing('group', 'user');
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function approve(PublicRegistration $registration, array $data, User $reviewer): PublicRegistration
    {
        return DB::transaction(function () use ($registration, $data, $reviewer) {
            $registration = PublicRegistration::query()
                ->lockForUpdate()
                ->findOrFail($registration->id);

            $this->ensurePending($registration);

            $group = Group::query()
                ->active()
                ->whereHas('program', fn (Builder $query) => $query
                    ->where('code', ProgramCode::Halaqoh->value))
                ->lockForUpdate()
                ->find($registration->group_id);

            if (! $group) {
                throw ValidationException::withMessages([
                    'group_id' => 'Halaqah sudah tidak aktif. Pilih halaqah aktif sebelum menyetujui.',
                ]);
            }

            $this->guruAssignmentService->ensureUsersForActiveLegacyTeachers();
            $group->refresh();
            $this->ensureGenderMatchesGroup($registration->gender->value, $group);

            $role = Role::query()
                ->active()
                ->where('code', RoleCode::Member->value)
                ->lockForUpdate()
                ->firstOrFail();
            $user = User::withTrashed()
                ->whereRaw('LOWER(username) = ?', [strtolower($registration->username)])
                ->lockForUpdate()
                ->first();

            if ($user && ! $user->loadMissing('role')->isMember()) {
                throw ValidationException::withMessages([
                    'username' => 'Username sudah digunakan oleh akun dengan role lain.',
                ]);
            }

            if ($user?->status === UserStatus::Active && ! $user->trashed()) {
                throw ValidationException::withMessages([
                    'username' => 'Username sudah digunakan oleh User aktif.',
                ]);
            }

            if ($user?->trashed()) {
                $user->restore();
            }

            $userData = [
                'name' => $registration->full_name,
                'username' => $registration->username,
                'email' => $user?->email ?: $this->availableEmail($registration->username),
                'password' => $data['password'],
                'role_id' => $role->id,
                'teacher_id' => null,
                'gender' => $registration->gender->value,
                'phone' => $registration->phone,
                'address' => $registration->address,
                'status' => UserStatus::Active->value,
            ];

            $user = $user
                ? $this->userManagementService->update($user, $userData)
                : $this->userManagementService->store($userData);

            $this->activateMembership($user, $group);

            $registration->update([
                'status' => PublicRegistrationStatus::Approved->value,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
                'user_id' => $user->id,
                'decision_notes' => null,
            ]);

            Log::info('Pendaftaran publik disetujui.', [
                'public_registration_id' => $registration->id,
                'user_id' => $user->id,
                'group_id' => $group->id,
                'reviewed_by' => $reviewer->id,
            ]);

            return $registration->refresh()->loadMissing('group', 'reviewer', 'user');
        });
    }

    public function reject(PublicRegistration $registration, ?string $decisionNotes, User $reviewer): PublicRegistration
    {
        return DB::transaction(function () use ($registration, $decisionNotes, $reviewer) {
            $registration = PublicRegistration::query()
                ->lockForUpdate()
                ->findOrFail($registration->id);

            $this->ensurePending($registration);

            $registration->update([
                'status' => PublicRegistrationStatus::Rejected->value,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
                'decision_notes' => $decisionNotes,
            ]);

            Log::info('Pendaftaran publik ditolak.', [
                'public_registration_id' => $registration->id,
                'reviewed_by' => $reviewer->id,
            ]);

            return $registration->refresh()->loadMissing('group', 'reviewer');
        });
    }

    public function usernameAvailable(string $username): bool
    {
        $normalized = strtolower(trim($username));

        return ! User::withTrashed()
            ->whereRaw('LOWER(username) = ?', [$normalized])
            ->exists()
            && ! PublicRegistration::query()
                ->whereRaw('LOWER(username) = ?', [$normalized])
                ->exists();
    }

    /**
     * @return Collection<int, Group>
     */
    public function groupOptions(): Collection
    {
        return Group::query()
            ->active()
            ->whereHas('program', fn (Builder $query) => $query
                ->where('code', ProgramCode::Halaqoh->value))
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    /**
     * @return array<string, int>
     */
    public function statusCounts(): array
    {
        $counts = PublicRegistration::query()
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        return collect(PublicRegistrationStatus::cases())
            ->mapWithKeys(fn (PublicRegistrationStatus $status) => [
                $status->value => (int) $counts->get($status->value, 0),
            ])
            ->all();
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function applyFilter(Builder $query, array $payload): void
    {
        $search = $payload['search']['value'] ?? null;

        if (is_string($search) && $search !== '') {
            $query->where(function (Builder $query) use ($search) {
                $query->where('full_name', 'like', "%{$search}%")
                    ->orWhere('username', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhereHas('group', fn (Builder $groupQuery) => $groupQuery
                        ->where('name', 'like', "%{$search}%"));
            });
        }

        $status = $payload['status'] ?? null;

        if (is_string($status) && PublicRegistrationStatus::tryFrom($status)) {
            $query->where('status', $status);
        }

        $gender = $payload['gender'] ?? null;

        if (is_string($gender) && MemberGender::tryFrom($gender)) {
            $query->where('gender', $gender);
        }

        if (is_numeric($payload['group_id'] ?? null)) {
            $query->where('group_id', (int) $payload['group_id']);
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function applyOrder(Builder $query, array $payload): void
    {
        $columns = [
            1 => 'full_name',
            3 => 'gender',
            4 => 'phone',
            6 => 'status',
            7 => 'created_at',
        ];
        $columnIndex = (int) ($payload['order'][0]['column'] ?? 7);
        $direction = ($payload['order'][0]['dir'] ?? 'desc') === 'asc' ? 'asc' : 'desc';

        $query
            ->orderBy($columns[$columnIndex] ?? 'created_at', $direction)
            ->orderByDesc('id');
    }

    private function ensureUsernameIsAvailable(string $username): void
    {
        if ($this->usernameAvailable($username)) {
            return;
        }

        throw ValidationException::withMessages([
            'username' => 'Username sudah digunakan.',
        ]);
    }

    private function ensureIdentityIsAvailable(string $fullName, string $phone): void
    {
        $profileExists = MemberProfile::withTrashed()
            ->where('full_name', $fullName)
            ->where('phone', $phone)
            ->exists();
        $pendingExists = PublicRegistration::query()
            ->where('full_name', $fullName)
            ->where('phone', $phone)
            ->where('status', PublicRegistrationStatus::Pending->value)
            ->exists();

        if (! $profileExists && ! $pendingExists) {
            return;
        }

        throw ValidationException::withMessages([
            'full_name' => 'Identitas tersebut sudah terdaftar atau sedang menunggu review.',
        ]);
    }

    private function ensureGenderMatchesGroup(string $gender, Group $group, string $errorKey = 'group_id'): void
    {
        $audience = $group->resolvedAudienceGender();

        if (! $audience || $audience->value === $gender) {
            return;
        }

        throw ValidationException::withMessages([
            $errorKey => 'Halaqah tidak sesuai dengan jenis kelamin yang dipilih.',
        ]);
    }

    private function ensurePending(PublicRegistration $registration): void
    {
        if ($registration->status === PublicRegistrationStatus::Pending) {
            return;
        }

        throw ValidationException::withMessages([
            'registration' => 'Pendaftaran tersebut sudah diproses.',
        ]);
    }

    private function activateMembership(User $user, Group $group): void
    {
        $memberProfile = $user->memberProfiles()
            ->wherePivot('status', UserStatus::Active->value)
            ->firstOrFail();
        $memberProfile->update([
            'status' => UserStatus::Active->value,
        ]);
        $membership = GroupMember::query()
            ->where('participant_id', $memberProfile->id)
            ->where('group_id', $group->id)
            ->latest('id')
            ->first();

        $membershipData = [
            'user_id' => $user->id,
            'group_id' => $group->id,
            'joined_at' => $membership?->joined_at?->toDateString() ?? today()->toDateString(),
            'left_at' => null,
            'status' => UserStatus::Active->value,
        ];

        if ($membership) {
            $this->keanggotaanHalaqohService->update($membership, $membershipData);

            return;
        }

        $this->keanggotaanHalaqohService->store($membershipData);
    }

    private function availableEmail(string $username): string
    {
        $base = $username;
        $email = "{$base}@haqu.local";
        $counter = 2;

        while (User::withTrashed()->where('email', $email)->exists()) {
            $email = "{$base}.{$counter}@haqu.local";
            $counter++;
        }

        return $email;
    }
}
