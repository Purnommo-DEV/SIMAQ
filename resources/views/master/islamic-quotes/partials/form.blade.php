@props([
    'idPrefix',
    'categories',
    'statuses',
])

<div class="space-y-5">
    <div>
        <x-label for="{{ $idPrefix }}-title" value="Judul" />
        <x-input id="{{ $idPrefix }}-title" class="mt-2" type="text" name="title" maxlength="255" placeholder="Opsional, misalnya: Menuntut Ilmu" />
        <x-input-error name="title" />
    </div>

    <div>
        <x-label for="{{ $idPrefix }}-quote-text" value="Teks Kutipan" required />
        <textarea id="{{ $idPrefix }}-quote-text" name="quote_text" rows="5" required maxlength="10000" class="mt-2 block w-full rounded-2xl border border-slate-300 bg-white px-3 py-2 text-sm leading-6 text-slate-900 shadow-sm focus:border-emerald-600 focus:outline-none focus:ring-4 focus:ring-emerald-500/15" placeholder="Tulis kutipan yang akan dibaca pada dashboard"></textarea>
        <x-input-error name="quote_text" />
    </div>

    <div>
        <x-label for="{{ $idPrefix }}-reference" value="Referensi" required />
        <x-input id="{{ $idPrefix }}-reference" class="mt-2" type="text" name="reference" required maxlength="255" placeholder="Contoh: QS. Al-Baqarah : 286 atau HR. Muslim No. 2699" />
        <x-input-error name="reference" />
    </div>

    <div class="grid min-w-0 gap-4 sm:grid-cols-2">
        <div>
            <x-label for="{{ $idPrefix }}-category" value="Kategori" required />
            <select id="{{ $idPrefix }}-category" name="category" required class="mt-2 block min-h-11 w-full rounded-2xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm focus:border-emerald-600 focus:outline-none focus:ring-4 focus:ring-emerald-500/15">
                @foreach ($categories as $category)
                    <option value="{{ $category->value }}">{{ $category->label() }}</option>
                @endforeach
            </select>
            <x-input-error name="category" />
        </div>

        <div>
            <x-label for="{{ $idPrefix }}-status" value="Status" required />
            <select id="{{ $idPrefix }}-status" name="status" required class="mt-2 block min-h-11 w-full rounded-2xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm focus:border-emerald-600 focus:outline-none focus:ring-4 focus:ring-emerald-500/15">
                @foreach ($statuses as $status)
                    <option value="{{ $status->value }}">{{ $status->label() }}</option>
                @endforeach
            </select>
            <x-input-error name="status" />
        </div>

        <div>
            <x-label for="{{ $idPrefix }}-display-order" value="Urutan Tampil" />
            <x-input id="{{ $idPrefix }}-display-order" class="mt-2" type="number" name="display_order" min="0" max="999999" placeholder="Otomatis" />
            <x-input-error name="display_order" />
        </div>

        <div>
            <x-label for="{{ $idPrefix }}-published-at" value="Publikasi Mulai" />
            <x-input id="{{ $idPrefix }}-published-at" class="mt-2" type="datetime-local" name="published_at" />
            <x-input-error name="published_at" />
        </div>
    </div>
</div>
