<?php

namespace App\Http\Requests;

use App\Enums\MemberGender;
use App\Enums\ProgramCode;
use App\Enums\UserStatus;
use App\Models\Group;
use App\Models\Program;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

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
            'username' => [
                'required',
                'string',
                'min:3',
                'max:100',
                'alpha_dash:ascii',
                Rule::unique('users', 'username'),
                Rule::unique('public_registrations', 'username'),
            ],
            'gender' => ['required', Rule::enum(MemberGender::class)],
            'phone' => ['required', 'string', 'max:20', 'regex:/^[0-9+() .-]+$/'],
            'address' => ['nullable', 'string', 'max:1000'],
            'birth_date' => ['nullable', 'date', 'before_or_equal:today'],
            'group_id' => [
                'required_without:group_ids',
                'nullable',
                'integer',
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
            'group_ids' => ['required_without:group_id', 'nullable', 'array', 'min:1'],
            'group_ids.*' => [
                'integer',
                'distinct',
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
            'notes' => ['nullable', 'string', 'max:1000'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'consent' => ['accepted'],
            'website' => ['prohibited'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                $gender = MemberGender::tryFrom((string) $this->input('gender'));
                $groupIds = $this->input('group_ids', []);
                $groupIds = is_array($groupIds) ? array_values(array_unique(array_map('intval', $groupIds))) : [];

                if ($groupIds === [] && $this->filled('group_id')) {
                    $groupIds = [$this->integer('group_id')];
                }

                if (! $gender || $groupIds === []) {
                    return;
                }

                $groups = Group::query()->whereIn('id', $groupIds)->get();
                $errorKey = $this->filled('group_ids') ? 'group_ids' : 'group_id';

                foreach ($groups as $group) {
                    $audience = $group->resolvedAudienceGender();

                    if ($audience && $gender !== $audience) {
                        $validator->errors()->add($errorKey, 'Halaqah tidak sesuai dengan jenis kelamin yang dipilih.');
                        break;
                    }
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
            'full_name.required' => 'Nama lengkap wajib diisi.',
            'full_name.min' => 'Nama lengkap minimal 3 karakter.',
            'username.required' => 'Username wajib diisi.',
            'username.min' => 'Username minimal 3 karakter.',
            'username.alpha_dash' => 'Username hanya boleh berisi huruf, angka, strip, dan underscore.',
            'username.unique' => 'Username sudah digunakan.',
            'gender.required' => 'Jenis kelamin wajib dipilih.',
            'phone.required' => 'Nomor WhatsApp wajib diisi.',
            'phone.regex' => 'Format nomor WhatsApp tidak valid.',
            'group_id.required_without' => 'Pilih minimal satu halaqah.',
            'group_id.exists' => 'Halaqah tidak tersedia untuk pendaftaran.',
            'group_ids.required_without' => 'Pilih minimal satu halaqah.',
            'group_ids.min' => 'Pilih minimal satu halaqah.',
            'group_ids.*.exists' => 'Halaqah tidak tersedia untuk pendaftaran.',
            'group_ids.*.distinct' => 'Halaqah tidak boleh dipilih lebih dari satu kali.',
            'birth_date.before_or_equal' => 'Tanggal lahir tidak boleh melebihi hari ini.',
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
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
            'username' => 'Username',
            'gender' => 'Jenis Kelamin',
            'phone' => 'Nomor WhatsApp',
            'address' => 'Alamat',
            'birth_date' => 'Tanggal Lahir',
            'group_id' => 'Halaqoh',
            'group_ids' => 'Halaqoh',
            'notes' => 'Catatan',
            'password' => 'Password',
            'consent' => 'Persetujuan',
        ];
    }

    protected function prepareForValidation(): void
    {
        $payload = [
            'full_name' => trim((string) $this->input('full_name')),
            'username' => Str::lower(trim((string) $this->input('username'))),
            'phone' => trim((string) $this->input('phone')),
        ];

        if ($this->has('group_ids') && ! is_array($this->input('group_ids'))) {
            $payload['group_ids'] = [$this->input('group_ids')];
        }

        $this->merge($payload);
    }
}
