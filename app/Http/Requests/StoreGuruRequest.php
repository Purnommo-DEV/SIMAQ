<?php

namespace App\Http\Requests;

use App\Enums\UserStatus;
use App\Models\Teacher;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreGuruRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Teacher::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'full_name' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:20'],
            'email' => [
                'nullable',
                'email',
                'max:150',
                Rule::unique('teachers', 'email')->whereNull('deleted_at'),
            ],
            'status' => ['required', Rule::enum(UserStatus::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'full_name.required' => 'Nama guru wajib diisi.',
            'full_name.max' => 'Nama guru maksimal 150 karakter.',
            'phone.max' => 'Nomor HP maksimal 20 karakter.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email guru sudah digunakan.',
            'status.required' => 'Status wajib dipilih.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'full_name' => 'Nama Guru',
            'phone' => 'Nomor HP',
            'email' => 'Email',
            'status' => 'Status',
        ];
    }
}
