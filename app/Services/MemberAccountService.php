<?php

namespace App\Services;

use App\Enums\MemberGender;
use App\Enums\RoleCode;
use App\Enums\UserStatus;
use App\Models\MemberProfile;
use App\Models\MemberAccountLink;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class MemberAccountService
{
    public function __construct(
        private readonly MemberProfileService $memberProfileService,
    ) {}

    public function profileFor(User $user, bool $activeLinkOnly = true): ?MemberProfile
    {
        if (! $user->isMember()) {
            return null;
        }

        $query = $user->memberProfiles()
            ->orderByPivot('id', 'desc');

        if ($activeLinkOnly) {
            $query->wherePivot('status', UserStatus::Active->value);
        }

        return $query->first();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function syncForRole(User $user, Role $role, array $data, bool $wasMember = false): ?MemberProfile
    {
        if ($role->code !== RoleCode::Member->value) {
            if ($wasMember) {
                $this->deactivateProfileLink($user);
            }

            return null;
        }

        if (! $wasMember) {
            $this->closeActiveLinks($user);
        }

        $existingLink = $wasMember
            ? MemberAccountLink::query()
                ->where('user_id', $user->id)
                ->with('memberProfile')
                ->orderByDesc('id')
                ->first()
            : null;

        $memberProfile = null;

        if (! empty($data['participant_id'])) {
            $memberProfile = MemberProfile::query()
                ->lockForUpdate()
                ->find((int) $data['participant_id']);
        }

        $memberProfile ??= $existingLink?->memberProfile;

        if (! $memberProfile && ! empty($data['phone'])) {
            $memberProfile = MemberProfile::query()
                ->where('full_name', $user->name)
                ->where('phone', $data['phone'])
                ->lockForUpdate()
                ->first();
        }

        $profileData = $this->profileData($user, $data, $memberProfile);

        if ($memberProfile) {
            $this->ensureProfileHasNoOtherAccount($memberProfile, $user);
            $memberProfile = $this->memberProfileService->update($memberProfile, $profileData);
        } else {
            $memberProfile = $this->memberProfileService->store($profileData);
        }

        $linkData = [
            'assigned_at' => $existingLink?->assigned_at?->toDateString() ?? Carbon::today()->toDateString(),
            'ended_at' => null,
            'status' => UserStatus::Active->value,
        ];

        if ($existingLink && $existingLink->participant_id === $memberProfile->id) {
            $existingLink->update($linkData);
        } else {
            MemberAccountLink::query()->create([
                'participant_id' => $memberProfile->id,
                'user_id' => $user->id,
                ...$linkData,
            ]);
        }

        if ($existingLink && $existingLink->participant_id !== $memberProfile->id) {
            $existingLink->update([
                'ended_at' => Carbon::today()->toDateString(),
                'status' => UserStatus::Inactive->value,
            ]);
        }

        Log::info('Sinkronisasi profil kompatibilitas akun User.', [
            'user_id' => $user->id,
            'participant_id' => $memberProfile->id,
        ]);

        return $memberProfile;
    }

    public function userOwnsProfile(User $user, MemberProfile $memberProfile): bool
    {
        if (! $user->isMember()) {
            return false;
        }

        return MemberAccountLink::query()
            ->active()
            ->where('user_id', $user->id)
            ->where('participant_id', $memberProfile->id)
            ->exists();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function profileData(User $user, array $data, ?MemberProfile $memberProfile): array
    {
        $phone = trim((string) ($data['phone'] ?? $memberProfile?->phone ?? ''));
        $gender = $data['gender'] ?? $memberProfile?->gender?->value;

        $errors = [];

        if (! is_string($gender) || MemberGender::tryFrom($gender) === null) {
            $errors['gender'] = 'Jenis kelamin wajib dipilih untuk akun User.';
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return [
            'full_name' => $user->name,
            'gender' => $gender,
            'phone' => $phone !== '' ? $phone : null,
            'address' => $data['address'] ?? $memberProfile?->address,
            'joined_at' => $memberProfile?->joined_at?->toDateString() ?? Carbon::today()->toDateString(),
            'status' => $memberProfile?->status?->value ?? $user->status?->value ?? UserStatus::Active->value,
        ];
    }

    private function ensureProfileHasNoOtherAccount(MemberProfile $memberProfile, User $user): void
    {
        $linkedUserIds = MemberAccountLink::query()
            ->active()
            ->where('participant_id', $memberProfile->id)
            ->where('user_id', '!=', $user->id)
            ->pluck('user_id');

        if ($linkedUserIds->isEmpty()) {
            return;
        }

        $hasOtherMemberAccount = User::withTrashed()
            ->whereIn('id', $linkedUserIds)
            ->whereHas('role', fn ($query) => $query->where('code', RoleCode::Member->value))
            ->exists();

        if (! $hasOtherMemberAccount) {
            return;
        }

        throw ValidationException::withMessages([
            'participant_id' => 'Profil kompatibilitas tersebut sudah terhubung ke User lain.',
        ]);
    }

    private function deactivateProfileLink(User $user): void
    {
        $links = MemberAccountLink::query()
            ->active()
            ->where('user_id', $user->id)
            ->get();

        foreach ($links as $link) {
            $link->update([
                'ended_at' => Carbon::today()->toDateString(),
                'status' => UserStatus::Inactive->value,
            ]);
        }
    }

    private function closeActiveLinks(User $user): void
    {
        MemberAccountLink::query()
            ->active()
            ->where('user_id', $user->id)
            ->update([
                'ended_at' => Carbon::today()->toDateString(),
                'status' => UserStatus::Inactive->value,
            ]);
    }
}
