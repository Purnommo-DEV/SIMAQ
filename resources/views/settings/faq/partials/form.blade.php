@props([
    'idPrefix',
    'categories',
    'statuses',
])

<div class="space-y-5">
    <div>
        <x-label for="{{ $idPrefix }}-question" value="Pertanyaan" required />
        <x-input id="{{ $idPrefix }}-question" class="mt-2" type="text" name="question" required maxlength="255" placeholder="Tulis pertanyaan FAQ" />
        <x-input-error name="question" />
    </div>

    <div>
        <x-label for="{{ $idPrefix }}-answer" value="Jawaban" required />
        <textarea id="{{ $idPrefix }}-answer" name="answer" rows="6" required maxlength="5000" class="mt-2 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20" placeholder="Tulis jawaban resmi yang mudah dipahami"></textarea>
        <x-input-error name="answer" />
    </div>

    <div class="grid gap-4 md:grid-cols-3">
        <div class="md:col-span-1">
            <x-label for="{{ $idPrefix }}-category" value="Kategori" required />
            <input id="{{ $idPrefix }}-category" name="category" list="{{ $idPrefix }}-category-options" required maxlength="100" class="mt-2 block min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20" placeholder="Pilih atau tulis kategori">
            <datalist id="{{ $idPrefix }}-category-options">
                @foreach ($categories as $category)
                    <option value="{{ $category }}"></option>
                @endforeach
            </datalist>
            <x-input-error name="category" />
        </div>

        <div>
            <x-label for="{{ $idPrefix }}-sort-order" value="Urutan Tampil" />
            <x-input id="{{ $idPrefix }}-sort-order" class="mt-2" type="number" name="sort_order" min="0" max="999999" placeholder="Otomatis" />
            <x-input-error name="sort_order" />
        </div>

        <div>
            <x-label for="{{ $idPrefix }}-status" value="Status" required />
            <select id="{{ $idPrefix }}-status" name="status" required class="mt-2 block min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20">
                @foreach ($statuses as $status)
                    <option value="{{ $status->value }}">{{ $status->label() }}</option>
                @endforeach
            </select>
            <x-input-error name="status" />
        </div>
    </div>
</div>
