<?php

namespace App\Http\Requests;

use App\Enums\UserStatus;
use App\Models\ParticipantJournal;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreJurnalPembinaanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', ParticipantJournal::class) ?? false;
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
            'participant_id' => [
                'required',
                Rule::exists('participants', 'id')
                    ->whereNull('deleted_at')
                    ->where('status', UserStatus::Active->value),
            ],
            'journal_date' => ['required', 'date'],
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
            'participant_id.required' => 'Peserta wajib dipilih.',
            'participant_id.exists' => 'Peserta tidak valid atau tidak aktif.',
            'journal_date.required' => 'Tanggal jurnal wajib diisi.',
            'journal_date.date' => 'Tanggal jurnal tidak valid.',
            'topic.required' => 'Materi pembinaan wajib diisi.',
            'topic.max' => 'Materi pembinaan maksimal 150 karakter.',
            'note.required' => 'Catatan pembinaan wajib diisi.',
            'note.max' => 'Catatan pembinaan maksimal 2000 karakter.',
            'next_target.max' => 'Target berikutnya maksimal 1000 karakter.',
        ];
    }
}
