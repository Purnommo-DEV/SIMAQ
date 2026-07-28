<?php

namespace App\Http\Requests;

use App\Enums\AttendanceStatus;
use App\Enums\UserStatus;
use App\Models\AttendanceSession;
use App\Models\LearningJournal;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveGuidedMeetingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isTeacher()
            && $this->user()->can('create', AttendanceSession::class)
            && $this->user()->can('create', LearningJournal::class);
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
            'status' => ['required', Rule::enum(AttendanceStatus::class)],
            'absence_reason' => [
                'nullable',
                'string',
                'max:255',
                'required_if:status,'.implode(',', [
                    AttendanceStatus::Permission->value,
                    AttendanceStatus::Sick->value,
                    AttendanceStatus::Absent->value,
                ]),
            ],
            'topic' => [
                'nullable',
                'string',
                'max:150',
                'required_if:status,'.AttendanceStatus::Present->value,
            ],
            'note' => [
                'nullable',
                'string',
                'max:2000',
                'required_if:status,'.AttendanceStatus::Present->value,
            ],
            'action' => ['nullable', Rule::in(['continue', 'finish'])],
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
            'user_id.required' => 'Anggota wajib dipilih.',
            'user_id.exists' => 'Anggota tidak aktif atau tidak ditemukan.',
            'status.required' => 'Status kehadiran wajib dipilih.',
            'absence_reason.required_if' => 'Alasan tidak hadir wajib diisi.',
            'absence_reason.max' => 'Alasan tidak hadir maksimal 255 karakter.',
            'topic.required_if' => 'Materi hari ini wajib diisi untuk anggota yang hadir.',
            'topic.max' => 'Materi hari ini maksimal 150 karakter.',
            'note.required_if' => 'Catatan guru wajib diisi untuk anggota yang hadir.',
            'note.max' => 'Catatan guru maksimal 2000 karakter.',
            'action.in' => 'Aksi pertemuan tidak valid.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'meeting_date' => 'Tanggal Pertemuan',
            'user_id' => 'Anggota',
            'status' => 'Status Kehadiran',
            'absence_reason' => 'Alasan Tidak Hadir',
            'topic' => 'Materi Hari Ini',
            'note' => 'Catatan Guru',
        ];
    }
}
