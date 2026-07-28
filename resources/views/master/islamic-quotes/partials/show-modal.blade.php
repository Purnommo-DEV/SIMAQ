<x-modal id="islamic-quote-show-modal" title="Preview Kutipan Islami" size="max-w-2xl">
    <div class="space-y-5">
        <div class="rounded-3xl border border-emerald-200/80 bg-gradient-to-br from-emerald-50 via-white to-amber-50 p-5">
            <div class="flex min-w-0 flex-wrap items-center gap-2">
                <span class="inline-flex min-h-8 items-center gap-2 rounded-full bg-amber-100 px-3 text-xs font-black text-amber-800 ring-1 ring-amber-500/20">
                    <i data-lucide="quote" class="h-4 w-4"></i>
                    <span data-islamic-quote-show="category_label">-</span>
                </span>
                <span class="text-xs font-bold text-slate-500" data-islamic-quote-show="status_label">-</span>
            </div>
            <h3 class="mt-4 break-words text-xl font-black leading-8 text-slate-950" data-islamic-quote-show="title">Inspirasi Hari Ini</h3>
            <blockquote class="mt-3 whitespace-pre-line break-words text-base font-semibold leading-8 text-slate-800" data-islamic-quote-show="quote_text">-</blockquote>
            <p class="mt-4 break-words text-sm font-black text-emerald-700" data-islamic-quote-show="reference">-</p>
        </div>

        <dl class="grid gap-3 sm:grid-cols-2">
            <div class="rounded-2xl bg-white p-4 ring-1 ring-slate-200">
                <dt class="text-xs font-black uppercase text-slate-500">Urutan Tampil</dt>
                <dd class="mt-1 text-sm font-bold text-slate-900" data-islamic-quote-show="display_order">-</dd>
            </div>
            <div class="rounded-2xl bg-white p-4 ring-1 ring-slate-200">
                <dt class="text-xs font-black uppercase text-slate-500">Publikasi Mulai</dt>
                <dd class="mt-1 text-sm font-bold text-slate-900" data-islamic-quote-show="published_at_label">-</dd>
            </div>
            <div class="rounded-2xl bg-white p-4 ring-1 ring-slate-200">
                <dt class="text-xs font-black uppercase text-slate-500">Dibuat Oleh</dt>
                <dd class="mt-1 text-sm font-bold text-slate-900" data-islamic-quote-show="created_by_name">-</dd>
            </div>
            <div class="rounded-2xl bg-white p-4 ring-1 ring-slate-200">
                <dt class="text-xs font-black uppercase text-slate-500">Diubah Oleh</dt>
                <dd class="mt-1 text-sm font-bold text-slate-900" data-islamic-quote-show="updated_by_name">-</dd>
            </div>
            <div class="rounded-2xl bg-white p-4 ring-1 ring-slate-200">
                <dt class="text-xs font-black uppercase text-slate-500">Dibuat</dt>
                <dd class="mt-1 text-sm font-bold text-slate-900" data-islamic-quote-show="created_at">-</dd>
            </div>
            <div class="rounded-2xl bg-white p-4 ring-1 ring-slate-200">
                <dt class="text-xs font-black uppercase text-slate-500">Diubah</dt>
                <dd class="mt-1 text-sm font-bold text-slate-900" data-islamic-quote-show="updated_at">-</dd>
            </div>
        </dl>
    </div>
</x-modal>
