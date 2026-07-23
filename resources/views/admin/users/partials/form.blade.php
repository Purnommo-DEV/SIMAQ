@props([
    'idPrefix',
    'roles',
    'teachers',
    'participants',
    'genders',
    'statuses',
    'withPassword' => false,
])

<div class="grid gap-4 sm:grid-cols-2">
    <div class="sm:col-span-2">
        <x-label for="{{ $idPrefix }}-name" value="Nama User" required />
        <x-input id="{{ $idPrefix }}-name" class="mt-2" type="text" name="name" required maxlength="150" placeholder="Nama lengkap user" />
    </div>

    <div>
        <x-label for="{{ $idPrefix }}-username" value="Username" required />
        <x-input id="{{ $idPrefix }}-username" class="mt-2" type="text" name="username" required maxlength="100" placeholder="username" />
    </div>

    <div>
        <x-label for="{{ $idPrefix }}-email" value="Email" required />
        <x-input id="{{ $idPrefix }}-email" class="mt-2" type="email" name="email" required maxlength="150" placeholder="user@email.com" />
    </div>

    @if ($withPassword)
        <div>
            <x-label for="{{ $idPrefix }}-password" value="Password" required />
            <x-input id="{{ $idPrefix }}-password" class="mt-2" type="password" name="password" required minlength="8" autocomplete="new-password" />
        </div>

        <div>
            <x-label for="{{ $idPrefix }}-password-confirmation" value="Konfirmasi Password" required />
            <x-input id="{{ $idPrefix }}-password-confirmation" class="mt-2" type="password" name="password_confirmation" required minlength="8" autocomplete="new-password" />
        </div>
    @endif

    <div>
        <x-label for="{{ $idPrefix }}-role-id" value="Role" required />
        <select id="{{ $idPrefix }}-role-id" name="role_id" required class="mt-2 block min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20">
            <option value="">Pilih role</option>
            @foreach ($roles as $role)
                <option value="{{ $role->id }}" data-role-code="{{ $role->code }}">{{ \App\Enums\RoleCode::tryFrom($role->code)?->managementLabel() ?? $role->name }}</option>
            @endforeach
        </select>
    </div>

    <div data-user-role-section="teacher" class="hidden">
        <x-label for="{{ $idPrefix }}-teacher-id" value="Profil Guru" />
        <select id="{{ $idPrefix }}-teacher-id" name="teacher_id" class="mt-2 block min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20">
            <option value="">Tidak terhubung guru</option>
            @foreach ($teachers as $teacher)
                <option value="{{ $teacher->id }}">{{ $teacher->full_name }}</option>
            @endforeach
        </select>
    </div>

    <div data-user-role-section="participant" class="hidden sm:col-span-2">
        <div class="border-y border-amber-200 bg-amber-50/65 px-3 py-4 sm:px-4">
            <div class="flex min-w-0 items-start gap-3">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-amber-100 text-amber-700">
                    <i data-lucide="contact-round" class="h-5 w-5"></i>
                </span>
                <div class="min-w-0">
                    <p class="text-sm font-black text-slate-950">Data Operasional Peserta</p>
                    <p class="mt-1 text-xs font-medium leading-5 text-slate-600">User tetap menjadi sumber data utama. Tautkan riwayat lama bila tersedia, atau biarkan sistem membuat profil operasional tersinkron.</p>
                </div>
            </div>

            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <x-label for="{{ $idPrefix }}-participant-id" value="Tautkan Riwayat Peserta (Opsional)" />
                    <select id="{{ $idPrefix }}-participant-id" name="participant_id" data-participant-profile-select class="mt-2 block min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20">
                        <option value="">Tidak ada riwayat lama</option>
                        @foreach ($participants as $participant)
                            <option
                                value="{{ $participant->id }}"
                                data-phone="{{ $participant->phone }}"
                                data-gender="{{ $participant->gender?->value }}"
                                data-address="{{ str_replace(["\r", "\n"], ' ', $participant->address ?? '') }}"
                            >
                                {{ $participant->full_name }}{{ $participant->phone ? ' - '.$participant->phone : '' }}{{ $participant->participant_account_count ? ' (sudah memiliki akun)' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <x-label for="{{ $idPrefix }}-phone" value="Nomor HP" />
                    <x-input id="{{ $idPrefix }}-phone" class="mt-2" type="tel" name="phone" maxlength="20" placeholder="08xxxxxxxxxx" />
                </div>

                <div>
                    <x-label for="{{ $idPrefix }}-gender" value="Jenis Kelamin" required />
                    <select id="{{ $idPrefix }}-gender" name="gender" data-participant-gender class="mt-2 block min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20">
                        <option value="">Pilih jenis kelamin</option>
                        @foreach ($genders as $gender)
                            <option value="{{ $gender->value }}">{{ $gender->label() }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="sm:col-span-2">
                    <x-label for="{{ $idPrefix }}-address" value="Alamat" />
                    <textarea id="{{ $idPrefix }}-address" name="address" rows="3" maxlength="1000" class="mt-2 block min-h-11 w-full resize-y rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20" placeholder="Alamat peserta"></textarea>
                </div>
            </div>
        </div>
    </div>

    <div class="sm:col-span-2">
        <x-label for="{{ $idPrefix }}-status" value="Status" required />
        <select id="{{ $idPrefix }}-status" name="status" required class="mt-2 block min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20">
            @foreach ($statuses as $status)
                <option value="{{ $status->value }}" @selected($status->value === \App\Enums\UserStatus::Active->value)>{{ $status->label() }}</option>
            @endforeach
        </select>
    </div>
</div>
