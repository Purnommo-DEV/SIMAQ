<?php

namespace App\Http\Requests;

use App\Enums\ParticipantGender;
use App\Enums\RoleCode;
use App\Enums\UserStatus;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', User::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'username' => ['required', 'string', 'max:100', 'alpha_dash:ascii', Rule::unique('users', 'username')],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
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
            'name.required' => 'Nama user wajib diisi.',
            'username.required' => 'Username wajib diisi.',
            'username.alpha_dash' => 'Username hanya boleh berisi huruf, angka, strip, dan underscore.',
            'username.unique' => 'Username sudah digunakan.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah digunakan.',
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak sesuai.',
            'role_id.required' => 'Role wajib dipilih.',
            'teacher_id.exists' => 'Guru tidak valid.',
            'participant_id.exists' => 'Profil peserta tidak valid.',
            'phone.max' => 'Nomor HP maksimal 20 karakter.',
            'gender.required' => 'Jenis kelamin wajib dipilih untuk akun Peserta.',
            'address.max' => 'Alamat maksimal 1000 karakter.',
            'status.required' => 'Status wajib dipilih.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'Nama User',
            'username' => 'Username',
            'email' => 'Email',
            'password' => 'Password',
            'role_id' => 'Role',
            'teacher_id' => 'Guru',
            'participant_id' => 'Profil Peserta',
            'phone' => 'Nomor HP',
            'gender' => 'Jenis Kelamin',
            'address' => 'Alamat',
            'status' => 'Status',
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
