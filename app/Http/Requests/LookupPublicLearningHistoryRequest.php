<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class LookupPublicLearningHistoryRequest extends FormRequest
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
            'participant_code' => ['required', 'string', 'max:40', 'regex:/^HAQ-[0-9A-Z]+-[A-F0-9]{12}$/'],
            'phone' => ['required', 'string', 'max:20', 'regex:/^[0-9+() .-]+$/'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'participant_code.required' => 'Kode peserta wajib diisi.',
            'participant_code.regex' => 'Format kode peserta tidak valid.',
            'phone.required' => 'Nomor WhatsApp wajib diisi.',
            'phone.regex' => 'Format nomor WhatsApp tidak valid.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'participant_code' => 'Kode Peserta',
            'phone' => 'Nomor WhatsApp',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'participant_code' => strtoupper(trim((string) $this->input('participant_code'))),
            'phone' => trim((string) $this->input('phone')),
        ]);
    }
}
