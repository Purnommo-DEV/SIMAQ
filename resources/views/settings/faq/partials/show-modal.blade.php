<x-modal id="faq-show-modal" title="Detail FAQ" size="max-w-2xl">
    <div class="space-y-5">
        <div>
            <x-badge variant="gold">
                <span data-faq-show="category">-</span>
            </x-badge>
            <h3 class="mt-3 break-words text-xl font-black leading-8 text-slate-950" data-faq-show="question">-</h3>
        </div>

        <div class="rounded-3xl border border-slate-200 bg-slate-50 p-4">
            <p class="text-xs font-black uppercase text-slate-500">Jawaban</p>
            <p class="mt-2 whitespace-pre-line break-words text-sm font-medium leading-7 text-slate-700" data-faq-show="answer">-</p>
        </div>

        <dl class="grid gap-3 sm:grid-cols-2">
            <div class="rounded-2xl bg-white p-4 ring-1 ring-slate-200">
                <dt class="text-xs font-black uppercase text-slate-500">Status</dt>
                <dd class="mt-1 text-sm font-bold text-slate-900" data-faq-show="status_label">-</dd>
            </div>
            <div class="rounded-2xl bg-white p-4 ring-1 ring-slate-200">
                <dt class="text-xs font-black uppercase text-slate-500">Urutan</dt>
                <dd class="mt-1 text-sm font-bold text-slate-900" data-faq-show="sort_order">-</dd>
            </div>
            <div class="rounded-2xl bg-white p-4 ring-1 ring-slate-200">
                <dt class="text-xs font-black uppercase text-slate-500">Dibuat Oleh</dt>
                <dd class="mt-1 text-sm font-bold text-slate-900" data-faq-show="created_by_name">-</dd>
            </div>
            <div class="rounded-2xl bg-white p-4 ring-1 ring-slate-200">
                <dt class="text-xs font-black uppercase text-slate-500">Diubah Oleh</dt>
                <dd class="mt-1 text-sm font-bold text-slate-900" data-faq-show="updated_by_name">-</dd>
            </div>
            <div class="rounded-2xl bg-white p-4 ring-1 ring-slate-200">
                <dt class="text-xs font-black uppercase text-slate-500">Dibuat</dt>
                <dd class="mt-1 text-sm font-bold text-slate-900" data-faq-show="created_at">-</dd>
            </div>
            <div class="rounded-2xl bg-white p-4 ring-1 ring-slate-200">
                <dt class="text-xs font-black uppercase text-slate-500">Diubah</dt>
                <dd class="mt-1 text-sm font-bold text-slate-900" data-faq-show="updated_at">-</dd>
            </div>
        </dl>
    </div>
</x-modal>
