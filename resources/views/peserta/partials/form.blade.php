@props([
    'idPrefix',
    'genders',
    'statuses',
])

<div class="grid gap-4 sm:grid-cols-2">
    <div class="sm:col-span-2">
        <x-label for="{{ $idPrefix }}-full-name" value="Nama Peserta" required />
        <x-input id="{{ $idPrefix }}-full-name" class="mt-2" type="text" name="full_name" required maxlength="150" placeholder="Nama lengkap peserta" />
    </div>

    <div>
        <x-label for="{{ $idPrefix }}-gender" value="Jenis Kelamin" required />
        <select id="{{ $idPrefix }}-gender" name="gender" required class="mt-2 block min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20">
            <option value="">Pilih jenis kelamin</option>
            @foreach ($genders as $gender)
                <option value="{{ $gender->value }}">{{ $gender->label() }}</option>
            @endforeach
        </select>
    </div>

    <div>
        <x-label for="{{ $idPrefix }}-joined-at" value="Tanggal Bergabung" required />
        <x-input id="{{ $idPrefix }}-joined-at" class="mt-2" type="date" name="joined_at" required />
    </div>

    <div>
        <x-label for="{{ $idPrefix }}-phone" value="Nomor HP" />
        <x-input id="{{ $idPrefix }}-phone" class="mt-2" type="text" name="phone" maxlength="20" placeholder="08xxxxxxxxxx" />
    </div>

    <div>
        <x-label for="{{ $idPrefix }}-status" value="Status" required />
        <select id="{{ $idPrefix }}-status" name="status" required class="mt-2 block min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20">
            @foreach ($statuses as $status)
                <option value="{{ $status->value }}" @selected($status->value === \App\Enums\UserStatus::Active->value)>{{ $status->label() }}</option>
            @endforeach
        </select>
    </div>

    <div class="sm:col-span-2">
        <x-label for="{{ $idPrefix }}-address" value="Alamat" />
        <textarea id="{{ $idPrefix }}-address" name="address" rows="3" maxlength="1000" placeholder="Alamat peserta" class="mt-2 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm placeholder:text-slate-400 focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20"></textarea>
    </div>
</div>
