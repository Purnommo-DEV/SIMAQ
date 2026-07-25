@props([
    'idPrefix',
    'days',
    'statuses',
    'teachers',
    'genders',
])

<div class="grid gap-4 sm:grid-cols-2">
    <div class="sm:col-span-2">
        <x-label for="{{ $idPrefix }}-name" value="Nama Halaqoh" required />
        <x-input id="{{ $idPrefix }}-name" class="mt-2" type="text" name="name" required maxlength="150" placeholder="Contoh: Halaqoh Ikhwan A" />
    </div>

    <div>
        <x-label for="{{ $idPrefix }}-audience-gender" value="Kategori Jamaah" required />
        <select id="{{ $idPrefix }}-audience-gender" name="audience_gender" required class="mt-2 block min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20">
            <option value="">Pilih kategori</option>
            @foreach ($genders as $gender)
                <option value="{{ $gender->value }}">{{ $gender === \App\Enums\MemberGender::Male ? 'Ikhwan' : 'Akhwat' }}</option>
            @endforeach
        </select>
    </div>

    <div>
        <x-label for="{{ $idPrefix }}-teacher-user-id" value="Guru Pengampu" required />
        <select id="{{ $idPrefix }}-teacher-user-id" name="teacher_user_id" required class="mt-2 block min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20">
            <option value="">Pilih guru</option>
            @foreach ($teachers as $teacher)
                <option value="{{ $teacher->id }}">{{ $teacher->name }}</option>
            @endforeach
        </select>
    </div>

    <div>
        <x-label for="{{ $idPrefix }}-location" value="Lokasi" />
        <x-input id="{{ $idPrefix }}-location" class="mt-2" type="text" name="location" maxlength="150" placeholder="Masjid, kelas, atau alamat" />
    </div>

    <div>
        <x-label for="{{ $idPrefix }}-day" value="Hari" required />
        <select id="{{ $idPrefix }}-day" name="day" required class="mt-2 block min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20">
            <option value="">Pilih hari</option>
            @foreach ($days as $day)
                <option value="{{ $day->value }}">{{ $day->label() }}</option>
            @endforeach
        </select>
    </div>

    <div>
        <x-label for="{{ $idPrefix }}-status" value="Status" required />
        <select id="{{ $idPrefix }}-status" name="status" required class="mt-2 block min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20">
            @foreach ($statuses as $status)
                <option value="{{ $status->value }}" @selected($status->value === \App\Enums\UserStatus::Active->value)>{{ $status->label() }}</option>
            @endforeach
        </select>
    </div>

    <div>
        <x-label for="{{ $idPrefix }}-start-time" value="Jam Mulai" required />
        <x-input id="{{ $idPrefix }}-start-time" class="mt-2" type="time" name="start_time" required />
    </div>

    <div>
        <x-label for="{{ $idPrefix }}-end-time" value="Jam Selesai" required />
        <x-input id="{{ $idPrefix }}-end-time" class="mt-2" type="time" name="end_time" required />
    </div>
</div>
