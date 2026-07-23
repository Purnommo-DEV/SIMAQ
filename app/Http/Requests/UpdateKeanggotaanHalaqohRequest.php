<?php

namespace App\Http\Requests;

use App\Enums\UserStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateKeanggotaanHalaqohRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('groupMember')) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'user_id' => [
                'required_without:participant_id',
                'nullable',
                Rule::exists('users', 'id')
                    ->whereNull('deleted_at')
                    ->where('status', UserStatus::Active->value),
            ],
            'participant_id' => [
                'required_without:user_id',
                'nullable',
                Rule::exists('participants', 'id')
                    ->whereNull('deleted_at')
                    ->where('status', UserStatus::Active->value),
            ],
            'group_id' => [
                'required',
                Rule::exists('groups', 'id')
                    ->whereNull('deleted_at')
                    ->where('status', UserStatus::Active->value),
            ],
            'joined_at' => ['required', 'date'],
            'left_at' => ['nullable', 'date', 'after_or_equal:joined_at'],
            'status' => ['required', Rule::enum(UserStatus::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'user_id.required_without' => 'User wajib dipilih.',
            'user_id.exists' => 'User tidak valid atau tidak aktif.',
            'participant_id.required_without' => 'User wajib dipilih.',
            'participant_id.exists' => 'Profil operasional User tidak valid.',
            'group_id.required' => 'Halaqoh wajib dipilih.',
            'group_id.exists' => 'Halaqoh tidak valid atau tidak aktif.',
            'joined_at.required' => 'Tanggal bergabung wajib diisi.',
            'joined_at.date' => 'Tanggal bergabung tidak valid.',
            'left_at.date' => 'Tanggal keluar tidak valid.',
            'left_at.after_or_equal' => 'Tanggal keluar tidak boleh sebelum tanggal bergabung.',
            'status.required' => 'Status wajib dipilih.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'user_id' => 'User',
            'participant_id' => 'Profil Operasional',
            'group_id' => 'Halaqoh',
            'joined_at' => 'Tanggal Bergabung',
            'left_at' => 'Tanggal Keluar',
            'status' => 'Status',
        ];
    }
}
