<?php

namespace App\Http\Requests;

use App\Enums\ParticipantGender;
use App\Enums\UserStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePublicRegistrationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'full_name' => ['required', 'string', 'min:3', 'max:150'],
            'gender' => ['required', Rule::enum(ParticipantGender::class)],
            'phone' => ['required', 'string', 'max:20', 'regex:/^[0-9+() .-]+$/'],
            'address' => ['nullable', 'string', 'max:1000'],
            'group_id' => [
                'required',
                'integer',
                Rule::exists('groups', 'id')
                    ->whereNull('deleted_at')
                    ->where('status', UserStatus::Active->value),
            ],
            'consent' => ['accepted'],
            'website' => ['prohibited'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'full_name.required' => 'Nama lengkap wajib diisi.',
            'full_name.min' => 'Nama lengkap minimal 3 karakter.',
            'gender.required' => 'Jenis kelamin wajib dipilih.',
            'phone.required' => 'Nomor WhatsApp wajib diisi.',
            'phone.regex' => 'Format nomor WhatsApp tidak valid.',
            'group_id.required' => 'Jadwal halaqah wajib dipilih.',
            'group_id.exists' => 'Halaqah tidak tersedia untuk pendaftaran.',
            'consent.accepted' => 'Persetujuan pengelolaan data wajib diberikan.',
            'website.prohibited' => 'Pendaftaran tidak dapat diproses.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'full_name' => 'Nama Lengkap',
            'gender' => 'Jenis Kelamin',
            'phone' => 'Nomor WhatsApp',
            'address' => 'Alamat',
            'group_id' => 'Jadwal Halaqah',
            'consent' => 'Persetujuan',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'full_name' => trim((string) $this->input('full_name')),
            'phone' => trim((string) $this->input('phone')),
        ]);
    }
}
