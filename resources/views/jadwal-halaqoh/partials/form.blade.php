@props([
    'idPrefix',
    'groups',
    'statuses',
])

@php
    $teacherOptions = $groups
        ->map(fn ($group) => [
            'key' => $group->teacher_user_id ? 'user-'.$group->teacher_user_id : 'legacy-'.$group->teacher_id,
            'label' => $group->teacherLabel(),
        ])
        ->unique('key')
        ->sortBy('label')
        ->values();
@endphp

<div class="grid gap-4 sm:grid-cols-2">
    <div>
        <x-label for="{{ $idPrefix }}-teacher" value="Guru" required />
        <select id="{{ $idPrefix }}-teacher" data-jadwal-halaqoh-teacher-select required class="mt-2 block min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20">
            <option value="">Pilih guru</option>
            @foreach ($teacherOptions as $teacher)
                <option value="{{ $teacher['key'] }}">{{ $teacher['label'] }}</option>
            @endforeach
        </select>
    </div>

    <div>
        <x-label for="{{ $idPrefix }}-group-id" value="Halaqoh" required />
        <select id="{{ $idPrefix }}-group-id" name="group_id" data-jadwal-halaqoh-group-select required class="mt-2 block min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20 disabled:cursor-not-allowed disabled:bg-slate-100">
            <option value="">Pilih halaqoh</option>
            @foreach ($groups as $group)
                <option value="{{ $group->id }}" data-teacher-key="{{ $group->teacher_user_id ? 'user-'.$group->teacher_user_id : 'legacy-'.$group->teacher_id }}">{{ $group->name }}</option>
            @endforeach
        </select>
    </div>

    <div>
        <x-label for="{{ $idPrefix }}-schedule-date" value="Tanggal Jadwal" required />
        <x-input id="{{ $idPrefix }}-schedule-date" class="mt-2" type="date" name="schedule_date" required />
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

    <div>
        <x-label for="{{ $idPrefix }}-location" value="Lokasi" />
        <x-input id="{{ $idPrefix }}-location" class="mt-2" type="text" name="location" maxlength="150" placeholder="Kosongkan jika sama dengan lokasi halaqoh" />
    </div>

    <div>
        <x-label for="{{ $idPrefix }}-topic" value="Materi" />
        <x-input id="{{ $idPrefix }}-topic" class="mt-2" type="text" name="topic" maxlength="150" placeholder="Materi pertemuan" />
    </div>

    <div class="sm:col-span-2">
        <x-label for="{{ $idPrefix }}-notes" value="Catatan" />
        <textarea id="{{ $idPrefix }}-notes" name="notes" rows="3" maxlength="1000" placeholder="Catatan jadwal" class="mt-2 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm placeholder:text-slate-400 focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20"></textarea>
    </div>
</div>
