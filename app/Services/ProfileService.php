<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Log;

class ProfileService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function update(User $user, array $data): User
    {
        $user->update($data);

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
