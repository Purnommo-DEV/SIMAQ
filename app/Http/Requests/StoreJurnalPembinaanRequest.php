<?php

namespace App\Http\Requests;

use App\Enums\UserStatus;
use App\Models\LearningJournal;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreJurnalPembinaanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', LearningJournal::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $journalDateRules = ['required', 'date'];

        if ($this->user()?->isTeacher()) {
            $journalDateRules[] = 'before_or_equal:today';
        }

        return [
            'group_id' => [
                'required',
                Rule::exists('groups', 'id')
                    ->whereNull('deleted_at')
                    ->where('status', UserStatus::Active->value),
            ],
            'user_id' => [
                'required_without:participant_id',
                'nullable',
                Rule::exists('users', 'id')
                    ->whereNull('deleted_at')
                    ->where('status', UserStatus::Active->value),
            ],
            'participant_id' => [
                'required_without:user_id',
                'nullable',
                Rule::exists('participants', 'id')
                    ->whereNull('deleted_at')
                    ->where('status', UserStatus::Active->value),
            ],
            'journal_date' => $journalDateRules,
            'topic' => ['required', 'string', 'max:150'],
            'note' => ['required', 'string', 'max:2000'],
            'next_target' => ['nullable', 'string', 'max:1000'],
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
            'user_id.required_without' => 'Anggota wajib dipilih.',
            'user_id.exists' => 'User tidak valid atau tidak aktif.',
            'participant_id.required_without' => 'Anggota wajib dipilih.',
            'participant_id.exists' => 'Profil operasional anggota tidak valid.',
            'journal_date.required' => 'Tanggal jurnal wajib diisi.',
            'journal_date.date' => 'Tanggal jurnal tidak valid.',
            'journal_date.before_or_equal' => 'Tanggal pertemuan tidak boleh melebihi hari ini.',
            'topic.required' => 'Materi belajar wajib diisi.',
            'topic.max' => 'Materi belajar maksimal 150 karakter.',
            'note.required' => 'Catatan belajar wajib diisi.',
            'note.max' => 'Catatan belajar maksimal 2000 karakter.',
            'next_target.max' => 'Target berikutnya maksimal 1000 karakter.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'journal_date' => 'Tanggal Pertemuan',
        ];
    }
}
