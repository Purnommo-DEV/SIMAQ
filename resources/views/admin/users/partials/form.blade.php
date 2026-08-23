@props([
    'idPrefix',
    'roles',
    'teachers',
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
            <div class="relative mt-2">
                <x-input id="{{ $idPrefix }}-password" class="pr-12" type="password" name="password" required minlength="8" autocomplete="new-password" />
                <button type="button" data-password-toggle="{{ $idPrefix }}-password" class="absolute inset-y-0 right-0 inline-flex min-h-11 w-11 items-center justify-center text-slate-500 hover:text-slate-700 focus:outline-none focus:ring-2 focus:ring-inset focus:ring-emerald-600" aria-label="Tampilkan password" aria-pressed="false"><i data-lucide="eye" class="h-4 w-4"></i></button>
            </div>
        </div>

        <div>
            <x-label for="{{ $idPrefix }}-password-confirmation" value="Konfirmasi Password" required />
            <div class="relative mt-2">
                <x-input id="{{ $idPrefix }}-password-confirmation" class="pr-12" type="password" name="password_confirmation" required minlength="8" autocomplete="new-password" />
                <button type="button" data-password-toggle="{{ $idPrefix }}-password-confirmation" class="absolute inset-y-0 right-0 inline-flex min-h-11 w-11 items-center justify-center text-slate-500 hover:text-slate-700 focus:outline-none focus:ring-2 focus:ring-inset focus:ring-emerald-600" aria-label="Tampilkan password" aria-pressed="false"><i data-lucide="eye" class="h-4 w-4"></i></button>
            </div>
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

    <div data-user-role-section="member" class="hidden sm:col-span-2">
        <div class="border-y border-emerald-200 bg-emerald-50/65 px-3 py-4 sm:px-4">
            <div class="flex min-w-0 items-start gap-3">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-emerald-100 text-emerald-700">
                    <i data-lucide="contact-round" class="h-5 w-5"></i>
                </span>
                <div class="min-w-0">
                    <p class="text-sm font-black text-slate-950">Data Anggota Halaqoh</p>
                    <p class="mt-1 text-xs font-medium leading-5 text-slate-600">Data ini melengkapi akun User untuk keanggotaan, absensi, dan riwayat belajar.</p>
                </div>
            </div>

            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <div>
                    <x-label for="{{ $idPrefix }}-phone" value="Nomor HP" />
                    <x-input id="{{ $idPrefix }}-phone" class="mt-2" type="tel" name="phone" maxlength="20" placeholder="08xxxxxxxxxx" />
                </div>

                <div>
                    <x-label for="{{ $idPrefix }}-gender" value="Jenis Kelamin" required />
                    <select id="{{ $idPrefix }}-gender" name="gender" data-member-gender class="mt-2 block min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20">
                        <option value="">Pilih jenis kelamin</option>
                        @foreach ($genders as $gender)
                            <option value="{{ $gender->value }}">{{ $gender->label() }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="sm:col-span-2">
                    <x-label for="{{ $idPrefix }}-address" value="Alamat" />
                    <textarea id="{{ $idPrefix }}-address" name="address" rows="3" maxlength="1000" class="mt-2 block min-h-11 w-full resize-y rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20" placeholder="Alamat User"></textarea>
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
