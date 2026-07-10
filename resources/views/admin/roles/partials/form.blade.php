@props([
    'idPrefix',
    'permissionGroups',
])

<div class="space-y-5">
    <div>
        <x-label for="{{ $idPrefix }}-name" value="Nama Role" required />
        <x-input id="{{ $idPrefix }}-name" class="mt-2" type="text" name="name" required maxlength="100" placeholder="Nama role" />
    </div>

    <div>
        <x-label for="{{ $idPrefix }}-description" value="Deskripsi" />
        <textarea id="{{ $idPrefix }}-description" name="description" rows="3" maxlength="255" class="mt-2 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20" placeholder="Deskripsi singkat role"></textarea>
    </div>

    <div>
        <div class="flex items-center justify-between gap-3">
            <x-label value="Permission" />
            <button type="button" data-role-check-all class="inline-flex min-h-10 items-center justify-center rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 shadow-sm hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-emerald-600">
                <i data-lucide="list-checks" class="h-4 w-4"></i>
                Pilih Semua
            </button>
        </div>

        <div class="mt-3 grid gap-3 lg:grid-cols-2">
            @foreach ($permissionGroups as $group => $permissions)
                <fieldset class="rounded-xl border border-slate-200 p-4">
                    <legend class="px-1 text-sm font-semibold text-slate-900">{{ $group }}</legend>
                    <div class="mt-3 space-y-2">
                        @foreach ($permissions as $permission => $label)
                            <label class="flex min-h-10 items-start gap-3 text-sm text-slate-700">
                                <input type="checkbox" name="permissions[]" value="{{ $permission }}" class="mt-1 h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-600">
                                <span>
                                    <span class="block font-medium text-slate-800">{{ $label }}</span>
                                    <span class="block text-xs text-slate-500">{{ $permission }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
            @endforeach
        </div>
    </div>
</div>
