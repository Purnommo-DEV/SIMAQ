@props([
    'idPrefix',
    'groups',
    'statuses',
    'days',
    'teachers',
])

<input type="hidden" name="schedule_type" value="{{ \App\Enums\ScheduleType::Recurring->value }}">

<div class="grid gap-4 sm:grid-cols-2">
    <div>
        <x-label for="{{ $idPrefix }}-group-id" value="Halaqoh" required />
        <select id="{{ $idPrefix }}-group-id" name="group_id" required class="mt-2 block min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20">
            <option value="">Pilih halaqoh</option>
            @foreach ($groups as $group)
                <option value="{{ $group->id }}">{{ $group->name }}</option>
            @endforeach
        </select>
    </div>

    <div>
        <x-label for="{{ $idPrefix }}-teacher-user-id" value="Guru" required />
        <select id="{{ $idPrefix }}-teacher-user-id" name="teacher_user_id" required class="mt-2 block min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20">
            <option value="">Pilih guru</option>
            @foreach ($teachers as $teacher)
                <option value="{{ $teacher->id }}">{{ $teacher->name }}</option>
            @endforeach
        </select>
    </div>

    <fieldset class="sm:col-span-2">
        <legend class="text-sm font-semibold text-slate-700">
            Hari Pertemuan <span class="text-red-600" aria-hidden="true">*</span>
        </legend>
        <div class="mt-2 grid grid-cols-2 gap-2 min-[420px]:grid-cols-3 sm:grid-cols-4 lg:grid-cols-7">
            @foreach ($days as $day)
                <label class="relative flex min-h-12 cursor-pointer items-center justify-center rounded-lg border border-slate-200 bg-white px-2 text-center text-sm font-bold text-slate-700 transition has-[:checked]:border-emerald-600 has-[:checked]:bg-emerald-50 has-[:checked]:text-emerald-800">
                    <input type="checkbox" name="meeting_days[]" value="{{ $day->value }}" class="sr-only">
                    <span>{{ $day->label() }}</span>
                </label>
            @endforeach
        </div>
        <p class="mt-2 text-xs font-medium text-slate-500">Pilih satu atau beberapa hari dalam satu pekan.</p>
    </fieldset>

    <div>
        <x-label for="{{ $idPrefix }}-meeting-time" value="Waktu Pertemuan" required />
        <x-input id="{{ $idPrefix }}-meeting-time" class="mt-2" type="text" name="meeting_time" required maxlength="100" placeholder="Contoh: Ba'da Maghrib" />
    </div>

    <div>
        <x-label for="{{ $idPrefix }}-status" value="Status" required />
        <select id="{{ $idPrefix }}-status" name="status" required class="mt-2 block min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20">
            @foreach ($statuses as $status)
                <option value="{{ $status->value }}" @selected($status->value === \App\Enums\UserStatus::Active->value)>{{ $status->label() }}</option>
            @endforeach
        </select>
    </div>
</div>
