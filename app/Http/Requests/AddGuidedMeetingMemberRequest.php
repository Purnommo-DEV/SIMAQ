<?php

namespace App\Http\Requests;

use App\Enums\UserStatus;
use App\Models\LearningJournal;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AddGuidedMeetingMemberRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isTeacher()
            && $this->user()->can('absensi.create')
            && $this->user()->can('jurnal.create');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'meeting_date' => ['required', 'date_format:Y-m-d'],
            'user_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')
                    ->whereNull('deleted_at')
                    ->where('status', UserStatus::Active->value),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'meeting_date.required' => 'Tanggal pertemuan wajib diisi.',
            'meeting_date.date_format' => 'Tanggal pertemuan tidak valid.',
            'user_id.required' => 'Peserta wajib dipilih.',
            'user_id.exists' => 'Peserta tidak aktif atau tidak ditemukan.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'meeting_date' => 'Tanggal Pertemuan',
            'user_id' => 'Peserta',
        ];
    }
}
