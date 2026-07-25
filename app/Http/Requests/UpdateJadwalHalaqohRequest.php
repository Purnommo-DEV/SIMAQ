<?php

namespace App\Http\Requests;

use App\Enums\LearningDay;
use App\Enums\ProgramCode;
use App\Enums\ScheduleType;
use App\Enums\UserStatus;
use App\Models\Program;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateJadwalHalaqohRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('schedule')) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $recurring = $this->isRecurringRequest();

        return [
            'schedule_type' => ['nullable', Rule::enum(ScheduleType::class)],
            'group_id' => [
                'required',
                Rule::exists('groups', 'id')
                    ->whereNull('deleted_at')
                    ->where('status', UserStatus::Active->value)
                    ->whereIn(
                        'program_id',
                        Program::query()
                            ->where('code', ProgramCode::Halaqoh->value)
                            ->select('id'),
                    ),
            ],
            'teacher_user_id' => [
                Rule::requiredIf($recurring),
                'nullable',
                'integer',
                Rule::exists('users', 'id')
                    ->whereNull('deleted_at')
                    ->where('status', UserStatus::Active->value),
            ],
            'meeting_days' => [
                Rule::requiredIf($recurring),
                'nullable',
                'array',
                'min:1',
                'max:7',
            ],
            'meeting_days.*' => ['distinct', Rule::enum(LearningDay::class)],
            'meeting_time' => [
                Rule::requiredIf($recurring),
                'nullable',
                'string',
                'max:100',
            ],
            'schedule_date' => [
                Rule::requiredIf(! $recurring),
                'nullable',
                'date',
            ],
            'start_time' => [
                Rule::requiredIf(! $recurring),
                'nullable',
                'date_format:H:i',
            ],
            'end_time' => [
                Rule::requiredIf(! $recurring),
                'nullable',
                'date_format:H:i',
                'after:start_time',
            ],
            'location' => ['nullable', 'string', 'max:150'],
            'topic' => ['nullable', 'string', 'max:150'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'status' => ['required', Rule::enum(UserStatus::class)],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if (! $this->isRecurringRequest() || ! $this->filled('teacher_user_id')) {
                    return;
                }

                $teacher = User::query()->find($this->integer('teacher_user_id'));

                if (! $teacher?->isTeacher()) {
                    $validator->errors()->add('teacher_user_id', 'Guru harus menggunakan User dengan role Guru.');
                }
            },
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
            'teacher_user_id.required' => 'Guru wajib dipilih.',
            'teacher_user_id.exists' => 'Guru tidak valid atau tidak aktif.',
            'meeting_days.required' => 'Minimal satu hari pertemuan wajib dipilih.',
            'meeting_days.min' => 'Minimal satu hari pertemuan wajib dipilih.',
            'meeting_days.*.distinct' => 'Hari pertemuan tidak boleh duplikat.',
            'meeting_time.required' => 'Waktu pertemuan wajib diisi.',
            'meeting_time.max' => 'Waktu pertemuan maksimal 100 karakter.',
            'schedule_date.required' => 'Tanggal jadwal wajib diisi.',
            'schedule_date.date' => 'Tanggal jadwal tidak valid.',
            'start_time.required' => 'Jam mulai wajib diisi.',
            'start_time.date_format' => 'Format jam mulai tidak valid.',
            'end_time.required' => 'Jam selesai wajib diisi.',
            'end_time.date_format' => 'Format jam selesai tidak valid.',
            'end_time.after' => 'Jam selesai harus setelah jam mulai.',
            'location.max' => 'Lokasi maksimal 150 karakter.',
            'topic.max' => 'Materi maksimal 150 karakter.',
            'notes.max' => 'Catatan maksimal 1000 karakter.',
            'status.required' => 'Status wajib dipilih.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'group_id' => 'Halaqoh',
            'teacher_user_id' => 'Guru',
            'meeting_days' => 'Hari Pertemuan',
            'meeting_time' => 'Waktu Pertemuan',
            'schedule_date' => 'Tanggal Jadwal',
            'start_time' => 'Jam Mulai',
            'end_time' => 'Jam Selesai',
            'location' => 'Lokasi',
            'topic' => 'Materi',
            'notes' => 'Catatan',
            'status' => 'Status',
        ];
    }

    private function isRecurringRequest(): bool
    {
        $schedule = $this->route('schedule');

        return $this->input('schedule_type') === ScheduleType::Recurring->value
            || is_array($this->input('meeting_days'))
            || ($schedule instanceof Schedule && $schedule->isRecurring());
    }
}
