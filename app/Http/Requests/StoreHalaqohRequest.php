<?php

namespace App\Http\Requests;

use App\Enums\LearningDay;
use App\Enums\MemberGender;
use App\Enums\UserStatus;
use App\Models\Group;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreHalaqohRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Group::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'teacher_user_id' => [
                'required_without:teacher_id',
                'nullable',
                'integer',
                Rule::exists('users', 'id')
                    ->where('status', UserStatus::Active->value),
            ],
            'teacher_id' => [
                'required_without:teacher_user_id',
                'nullable',
                'integer',
                Rule::exists('teachers', 'id')
                    ->whereNull('deleted_at')
                    ->where('status', UserStatus::Active->value),
            ],
            'name' => ['required', 'string', 'max:150'],
            'audience_gender' => ['nullable', Rule::enum(MemberGender::class)],
            'location' => ['nullable', 'string', 'max:150'],
            'day' => ['required', Rule::enum(LearningDay::class)],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'status' => ['required', Rule::enum(UserStatus::class)],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                $teacherUserId = $this->input('teacher_user_id');

                if (! $teacherUserId) {
                    return;
                }

                $teacherUser = User::query()->find($teacherUserId);

                if (! $teacherUser?->isTeacher()) {
                    $validator->errors()->add('teacher_user_id', 'Guru pengampu harus user dengan role Guru.');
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
            'teacher_user_id.required_without' => 'Guru pengampu wajib dipilih.',
            'teacher_user_id.exists' => 'Guru pengampu tidak valid atau tidak aktif.',
            'teacher_id.required' => 'Guru pengampu wajib dipilih.',
            'teacher_id.required_without' => 'Guru pengampu wajib dipilih.',
            'teacher_id.exists' => 'Guru pengampu tidak valid atau tidak aktif.',
            'name.required' => 'Nama halaqoh wajib diisi.',
            'name.max' => 'Nama halaqoh maksimal 150 karakter.',
            'audience_gender.enum' => 'Kategori jamaah halaqoh tidak valid.',
            'location.max' => 'Lokasi maksimal 150 karakter.',
            'day.required' => 'Hari halaqoh wajib dipilih.',
            'start_time.required' => 'Jam mulai wajib diisi.',
            'start_time.date_format' => 'Format jam mulai tidak valid.',
            'end_time.required' => 'Jam selesai wajib diisi.',
            'end_time.date_format' => 'Format jam selesai tidak valid.',
            'end_time.after' => 'Jam selesai harus setelah jam mulai.',
            'status.required' => 'Status wajib dipilih.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'teacher_user_id' => 'Guru Pengampu',
            'teacher_id' => 'Guru Pengampu',
            'name' => 'Nama Halaqoh',
            'audience_gender' => 'Kategori Jamaah',
            'location' => 'Lokasi',
            'day' => 'Hari',
            'start_time' => 'Jam Mulai',
            'end_time' => 'Jam Selesai',
            'status' => 'Status',
        ];
    }
}
