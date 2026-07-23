<?php

namespace App\Services;

use App\Enums\ParticipantGender;
use App\Enums\RoleCode;
use App\Enums\UserStatus;
use App\Models\Participant;
use App\Models\ParticipantAccountLink;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class ParticipantAccountService
{
    public function __construct(
        private readonly PesertaService $pesertaService,
    ) {}

    public function profileFor(User $user, bool $activeLinkOnly = true): ?Participant
    {
        if (! $user->isParticipant()) {
            return null;
        }

        $query = $user->participantProfiles()
            ->orderByPivot('id', 'desc');

        if ($activeLinkOnly) {
            $query->wherePivot('status', UserStatus::Active->value);
        }

        return $query->first();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function syncForRole(User $user, Role $role, array $data, bool $wasParticipant = false): ?Participant
    {
        if ($role->code !== RoleCode::Participant->value) {
            if ($wasParticipant) {
                $this->deactivateProfileLink($user);
            }

            return null;
        }

        if (! $wasParticipant) {
            $this->closeActiveLinks($user);
        }

        $existingLink = $wasParticipant
            ? ParticipantAccountLink::query()
                ->where('user_id', $user->id)
                ->with('participant')
                ->orderByDesc('id')
                ->first()
            : null;

        $participant = null;

        if (! empty($data['participant_id'])) {
            $participant = Participant::query()
                ->lockForUpdate()
                ->find((int) $data['participant_id']);
        }

        $participant ??= $existingLink?->participant;

        if (! $participant && ! empty($data['phone'])) {
            $participant = Participant::query()
                ->where('full_name', $user->name)
                ->where('phone', $data['phone'])
                ->lockForUpdate()
                ->first();
        }

        $profileData = $this->profileData($user, $data, $participant);

        if ($participant) {
            $this->ensureProfileHasNoOtherAccount($participant, $user);
            $participant = $this->pesertaService->update($participant, $profileData);
        } else {
            $participant = $this->pesertaService->store($profileData);
        }

        $linkData = [
            'assigned_at' => $existingLink?->assigned_at?->toDateString() ?? Carbon::today()->toDateString(),
            'ended_at' => null,
            'status' => UserStatus::Active->value,
        ];

        if ($existingLink && $existingLink->participant_id === $participant->id) {
            $existingLink->update($linkData);
        } else {
            ParticipantAccountLink::query()->create([
                'participant_id' => $participant->id,
                'user_id' => $user->id,
                ...$linkData,
            ]);
        }

        if ($existingLink && $existingLink->participant_id !== $participant->id) {
            $existingLink->update([
                'ended_at' => Carbon::today()->toDateString(),
                'status' => UserStatus::Inactive->value,
            ]);
        }

        Log::info('Sinkronisasi akun Peserta.', [
            'user_id' => $user->id,
            'participant_id' => $participant->id,
        ]);

        return $participant;
    }

    public function userOwnsParticipant(User $user, Participant $participant): bool
    {
        if (! $user->isParticipant()) {
            return false;
        }

        return ParticipantAccountLink::query()
            ->active()
            ->where('user_id', $user->id)
            ->where('participant_id', $participant->id)
            ->exists();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function profileData(User $user, array $data, ?Participant $participant): array
    {
        $phone = trim((string) ($data['phone'] ?? $participant?->phone ?? ''));
        $gender = $data['gender'] ?? $participant?->gender?->value;

        $errors = [];

        if (! is_string($gender) || ParticipantGender::tryFrom($gender) === null) {
            $errors['gender'] = 'Jenis kelamin wajib dipilih untuk akun Peserta.';
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return [
            'full_name' => $user->name,
            'gender' => $gender,
            'phone' => $phone !== '' ? $phone : null,
            'address' => $data['address'] ?? $participant?->address,
            'joined_at' => $participant?->joined_at?->toDateString() ?? Carbon::today()->toDateString(),
            'status' => $participant?->status?->value ?? $user->status?->value ?? UserStatus::Active->value,
        ];
    }

    private function ensureProfileHasNoOtherAccount(Participant $participant, User $user): void
    {
        $linkedUserIds = ParticipantAccountLink::query()
            ->active()
            ->where('participant_id', $participant->id)
            ->where('user_id', '!=', $user->id)
            ->pluck('user_id');

        if ($linkedUserIds->isEmpty()) {
            return;
        }

        $hasOtherParticipantAccount = User::withTrashed()
            ->whereIn('id', $linkedUserIds)
            ->whereHas('role', fn ($query) => $query->where('code', RoleCode::Participant->value))
            ->exists();

        if (! $hasOtherParticipantAccount) {
            return;
        }

        throw ValidationException::withMessages([
            'participant_id' => 'Peserta tersebut sudah memiliki akun. Gunakan akun yang sudah tersedia.',
        ]);
    }

    private function deactivateProfileLink(User $user): void
    {
        $links = ParticipantAccountLink::query()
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
        ParticipantAccountLink::query()
            ->active()
            ->where('user_id', $user->id)
            ->update([
                'ended_at' => Carbon::today()->toDateString(),
                'status' => UserStatus::Inactive->value,
            ]);
    }
}
