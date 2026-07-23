<?php

namespace App\Services;

use App\Models\MemberProfile;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class MemberProfileService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function store(array $data): MemberProfile
    {
        $this->ensureMemberProfileIsUnique($data);

        $memberProfile = MemberProfile::query()->create($data);

        Log::info('Tambah profil kompatibilitas anggota.', [
            'participant_id' => $memberProfile->id,
        ]);

        return $memberProfile;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(MemberProfile $memberProfile, array $data): MemberProfile
    {
        $this->ensureMemberProfileIsUnique($data, $memberProfile);

        $memberProfile->update($data);

        Log::info('Ubah profil kompatibilitas anggota.', [
            'participant_id' => $memberProfile->id,
        ]);

        return $memberProfile->refresh();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function ensureMemberProfileIsUnique(array $data, ?MemberProfile $currentMemberProfile = null): void
    {
        $query = MemberProfile::withTrashed()
            ->where('full_name', $data['full_name']);

        if (! empty($data['phone'])) {
            $query->where('phone', $data['phone']);
        } else {
            $query->where('gender', $data['gender'])
                ->whereDate('joined_at', $data['joined_at']);
        }

        if ($currentMemberProfile) {
            $query->whereKeyNot($currentMemberProfile->id);
        }

        if (! $query->exists()) {
            return;
        }

        throw ValidationException::withMessages([
            'full_name' => 'Data user dengan identitas yang sama sudah tersedia.',
        ]);
    }
}
