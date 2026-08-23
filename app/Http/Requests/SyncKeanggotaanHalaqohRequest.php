<?php

namespace App\Http\Requests;

use App\Enums\UserStatus;
use App\Models\GroupMember;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SyncKeanggotaanHalaqohRequest extends FormRequest
{
    public function authorize(): bool
    {
        return ($this->user()?->can('create', GroupMember::class) ?? false)
            || ($this->user()?->can('keanggotaan.delete') ?? false);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'user_ids' => $this->input('user_ids', []),
            'remove_protected_membership_ids' => $this->input('remove_protected_membership_ids', []),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'joined_at' => ['required', 'date'],
            'user_ids' => ['present', 'array'],
            'user_ids.*' => [
                'integer',
                'distinct',
                Rule::exists('users', 'id')
                    ->whereNull('deleted_at')
                    ->where('status', UserStatus::Active->value),
            ],
            'remove_protected_membership_ids' => ['present', 'array'],
            'remove_protected_membership_ids.*' => ['integer', 'distinct'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'joined_at.required' => 'Tanggal bergabung wajib diisi.',
            'joined_at.date' => 'Tanggal bergabung tidak valid.',
            'user_ids.array' => 'Daftar peserta tidak valid.',
            'user_ids.*.exists' => 'Peserta tidak aktif atau tidak ditemukan.',
            'remove_protected_membership_ids.array' => 'Daftar keanggotaan yang akan dinonaktifkan tidak valid.',
        ];
    }
}
