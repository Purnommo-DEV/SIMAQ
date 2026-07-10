@props([
    'idPrefix',
    'roles',
    'teachers',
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
                <option value="{{ $role->id }}">{{ $role->name }}</option>
            @endforeach
        </select>
    </div>

    <div>
        <x-label for="{{ $idPrefix }}-teacher-id" value="Guru" />
        <select id="{{ $idPrefix }}-teacher-id" name="teacher_id" class="mt-2 block min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20">
            <option value="">Tidak terhubung guru</option>
            @foreach ($teachers as $teacher)
                <option value="{{ $teacher->id }}">{{ $teacher->full_name }}</option>
            @endforeach
        </select>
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
