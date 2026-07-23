@props([
    'idPrefix',
    'memberUsers',
    'groups',
    'statuses',
    'withLeftAt' => false,
])

<div class="grid gap-4 sm:grid-cols-2">
    <div>
        <x-label for="{{ $idPrefix }}-user-id" value="User" required />
        <select id="{{ $idPrefix }}-user-id" name="user_id" required class="mt-2 block min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20">
            <option value="">Pilih User</option>
            @foreach ($memberUsers as $member)
                <option value="{{ $member['user_id'] }}">
                    {{ $member['name'] }}{{ $member['username'] ? ' (@'.$member['username'].')' : '' }}
                </option>
            @endforeach
        </select>
        <input type="hidden" name="participant_id" value="">
        <x-input-error field="user_id" />
    </div>

    <div>
        <x-label for="{{ $idPrefix }}-group-id" value="Halaqoh" required />
        <select id="{{ $idPrefix }}-group-id" name="group_id" required class="mt-2 block min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20">
            <option value="">Pilih halaqoh</option>
            @foreach ($groups as $group)
                <option value="{{ $group->id }}">{{ $group->name }} - {{ $group->teacherLabel() }}</option>
            @endforeach
        </select>
    </div>

    <div>
        <x-label for="{{ $idPrefix }}-joined-at" value="Tanggal Bergabung" required />
        <x-input id="{{ $idPrefix }}-joined-at" class="mt-2" type="date" name="joined_at" required />
    </div>

    @if ($withLeftAt)
        <div>
            <x-label for="{{ $idPrefix }}-left-at" value="Tanggal Keluar" />
            <x-input id="{{ $idPrefix }}-left-at" class="mt-2" type="date" name="left_at" data-keanggotaan-halaqoh-left-at />
        </div>
    @endif

    <div>
        <x-label for="{{ $idPrefix }}-status" value="Status" required />
        <select id="{{ $idPrefix }}-status" name="status" required data-keanggotaan-halaqoh-status class="mt-2 block min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20">
            @foreach ($statuses as $status)
                <option value="{{ $status->value }}" @selected($status->value === \App\Enums\UserStatus::Active->value)>{{ $status->label() }}</option>
            @endforeach
        </select>
    </div>
</div>
