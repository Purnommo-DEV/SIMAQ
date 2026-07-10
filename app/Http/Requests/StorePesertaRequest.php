<?php

namespace App\Http\Requests;

use App\Enums\ParticipantGender;
use App\Enums\UserStatus;
use App\Models\Participant;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePesertaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Participant::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'full_name' => ['required', 'string', 'max:150'],
            'gender' => ['required', Rule::enum(ParticipantGender::class)],
            'phone' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:1000'],
            'joined_at' => ['required', 'date'],
            'status' => ['required', Rule::enum(UserStatus::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'full_name.required' => 'Nama peserta wajib diisi.',
            'full_name.max' => 'Nama peserta maksimal 150 karakter.',
            'gender.required' => 'Jenis kelamin wajib dipilih.',
            'phone.max' => 'Nomor HP maksimal 20 karakter.',
            'address.max' => 'Alamat maksimal 1000 karakter.',
            'joined_at.required' => 'Tanggal bergabung wajib diisi.',
            'joined_at.date' => 'Tanggal bergabung tidak valid.',
            'status.required' => 'Status wajib dipilih.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'full_name' => 'Nama Peserta',
            'gender' => 'Jenis Kelamin',
            'phone' => 'Nomor HP',
            'address' => 'Alamat',
            'joined_at' => 'Tanggal Bergabung',
            'status' => 'Status',
        ];
    }
}
