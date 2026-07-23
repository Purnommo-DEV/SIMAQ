<?php

namespace App\Http\Requests;

use App\Enums\ParticipantGender;
use App\Enums\RoleCode;
use App\Enums\UserStatus;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->route('user');

        return $user instanceof User && ($this->user()?->can('update', $user) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var User $user */
        $user = $this->route('user');

        return [
            'name' => ['required', 'string', 'max:150'],
            'username' => ['required', 'string', 'max:100', 'alpha_dash:ascii', Rule::unique('users', 'username')->ignore($user->id)],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'role_id' => ['required', 'integer', Rule::exists('roles', 'id')],
            'teacher_id' => ['nullable', 'integer', Rule::exists('teachers', 'id')],
            'participant_id' => ['nullable', 'integer', Rule::exists('participants', 'id')->whereNull('deleted_at')],
            'phone' => ['nullable', 'string', 'max:20'],
            'gender' => [$this->participantRoleSelected() ? 'required' : 'nullable', Rule::enum(ParticipantGender::class)],
            'address' => ['nullable', 'string', 'max:1000'],
            'status' => ['required', Rule::enum(UserStatus::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'participant_id.exists' => 'Profil peserta tidak valid.',
            'phone.max' => 'Nomor HP maksimal 20 karakter.',
            'gender.required' => 'Jenis kelamin wajib dipilih untuk akun Peserta.',
            'address.max' => 'Alamat maksimal 1000 karakter.',
        ];
    }

    private function participantRoleSelected(): bool
    {
        return Role::query()
            ->whereKey($this->integer('role_id'))
            ->where('code', RoleCode::Participant->value)
            ->exists();
    }
}
