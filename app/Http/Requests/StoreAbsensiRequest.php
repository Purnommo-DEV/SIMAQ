<?php

namespace App\Http\Requests;

use App\Enums\AttendanceStatus;
use App\Enums\UserStatus;
use App\Models\AttendanceSession;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAbsensiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', AttendanceSession::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'group_id' => [
                'required',
                Rule::exists('groups', 'id')
                    ->whereNull('deleted_at')
                    ->where('status', UserStatus::Active->value),
            ],
            'meeting_date' => ['required', 'date'],
            'topic' => ['required', 'string', 'max:150'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'details' => ['required', 'array', 'min:1'],
            'details.*.participant_id' => [
                'required',
                'distinct',
                Rule::exists('participants', 'id')
                    ->whereNull('deleted_at')
                    ->where('status', UserStatus::Active->value),
            ],
            'details.*.status' => ['required', Rule::enum(AttendanceStatus::class)],
            'details.*.remark' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'group_id.required' => 'Halaqoh wajib dipilih.',
            'group_id.exists' => 'Halaqoh tidak valid atau tidak aktif.',
            'meeting_date.required' => 'Tanggal pertemuan wajib diisi.',
            'meeting_date.date' => 'Tanggal pertemuan tidak valid.',
            'topic.required' => 'Materi pertemuan wajib diisi.',
            'topic.max' => 'Materi pertemuan maksimal 150 karakter.',
            'notes.max' => 'Catatan maksimal 1000 karakter.',
            'details.required' => 'Detail absensi peserta wajib diisi.',
            'details.min' => 'Detail absensi peserta wajib diisi.',
            'details.*.participant_id.required' => 'Peserta wajib dipilih.',
            'details.*.participant_id.distinct' => 'Peserta tidak boleh duplikat.',
            'details.*.participant_id.exists' => 'Peserta tidak valid atau tidak aktif.',
            'details.*.status.required' => 'Status kehadiran wajib dipilih.',
            'details.*.remark.max' => 'Keterangan maksimal 255 karakter.',
        ];
    }
}
