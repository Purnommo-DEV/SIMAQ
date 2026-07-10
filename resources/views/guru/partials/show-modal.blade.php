<x-modal id="guru-show-modal" title="Detail Guru">
    <div class="space-y-4">
        <div class="rounded-2xl bg-emerald-50 p-4">
            <p class="text-sm font-medium text-emerald-700">Nama Guru</p>
            <p class="mt-1 text-lg font-semibold text-slate-900" data-guru-show="full_name">-</p>
        </div>

        <dl class="grid gap-4 sm:grid-cols-2">
            <div>
                <dt class="text-sm font-medium text-slate-500">Nomor HP</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-900" data-guru-show="phone">-</dd>
            </div>
            <div>
                <dt class="text-sm font-medium text-slate-500">Email</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-900" data-guru-show="email">-</dd>
            </div>
            <div>
                <dt class="text-sm font-medium text-slate-500">Status</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-900" data-guru-show="status_label">-</dd>
            </div>
            <div>
                <dt class="text-sm font-medium text-slate-500">Diperbarui</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-900" data-guru-show="updated_at">-</dd>
            </div>
        </dl>

        <div class="flex justify-end">
            <x-button type="button" variant="secondary" data-modal-close="guru-show-modal">Tutup</x-button>
        </div>
    </div>
</x-modal>
