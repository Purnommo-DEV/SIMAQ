<x-modal id="learning-history-show-modal" title="Riwayat Belajar" size="max-w-4xl">
    <div class="space-y-5">
        <div class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-emerald-700 via-teal-700 to-slate-950 p-5 text-white shadow-xl shadow-emerald-900/15">
            <div class="simaq-pattern pointer-events-none absolute inset-0 opacity-20"></div>
            <div class="relative flex flex-col gap-4 sm:flex-row sm:items-center">
                <div class="flex h-16 w-16 items-center justify-center rounded-3xl bg-white/15 text-2xl font-black ring-1 ring-white/20" data-learning-history-avatar>
                    -
                </div>
                <div class="min-w-0">
                    <p class="text-xs font-bold uppercase text-emerald-50/70">Anggota Halaqoh</p>
                    <p class="mt-1 truncate text-2xl font-black" data-learning-history-show="name">-</p>
                    <p class="mt-2 max-w-2xl text-sm font-medium text-emerald-50/75">Riwayat catatan belajar permanen anggota dalam satu tampilan.</p>
                </div>
            </div>
        </div>

        <dl class="grid gap-4 sm:grid-cols-3">
            <div class="rounded-3xl border border-slate-200 bg-white p-4 shadow-sm">
                <dt class="text-xs font-bold uppercase text-slate-500">Gender</dt>
                <dd class="mt-2 text-sm font-black text-slate-950" data-learning-history-show="gender_label">-</dd>
            </div>

            <div class="rounded-3xl border border-slate-200 bg-white p-4 shadow-sm">
                <dt class="text-xs font-bold uppercase text-slate-500">HP</dt>
                <dd class="mt-2 text-sm font-black text-slate-950" data-learning-history-show="phone">-</dd>
            </div>

            <div class="rounded-3xl border border-slate-200 bg-white p-4 shadow-sm">
                <dt class="text-xs font-bold uppercase text-slate-500">Status</dt>
                <dd class="mt-2 text-sm font-black text-slate-950" data-learning-history-show="status_label">-</dd>
            </div>
        </dl>

        <div>
            <h3 class="mb-4 text-lg font-black text-slate-950">Riwayat Catatan Belajar</h3>
            <div data-learning-history-items class="space-y-4"></div>
            <div data-learning-history-empty class="rounded-3xl border border-dashed border-emerald-200 bg-emerald-50/70 p-5 text-center text-sm font-semibold text-emerald-700">
                Belum ada catatan belajar anggota.
            </div>
        </div>

        <div class="flex justify-end">
            <x-button type="button" variant="secondary" data-modal-close="learning-history-show-modal">Tutup</x-button>
        </div>
    </div>
</x-modal>
