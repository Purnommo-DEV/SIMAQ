<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ProfileService
{
    public function __construct(
        private readonly ParticipantAccountService $participantAccountService,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(User $user, array $data): User
    {
        DB::transaction(function () use ($user, $data) {
            $user->update($data);

            if ($user->isParticipant()) {
                $this->participantAccountService->profileFor($user)?->update([
                    'full_name' => $user->name,
                ]);
            }
        });

        Log::info('Ubah Profile.', [
            'user_id' => $user->id,
        ]);

        return $user->refresh();
    }

    public function updatePassword(User $user, string $password): void
    {
        $user->update(['password' => $password]);

        Log::info('Ubah Password Profile.', [
            'user_id' => $user->id,
        ]);
    }
}
