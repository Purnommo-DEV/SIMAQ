<x-modal id="peserta-show-modal" title="Detail Peserta" size="max-w-2xl">
    <div class="space-y-4">
        <div class="rounded-2xl bg-emerald-50 p-4">
            <p class="text-sm font-medium text-emerald-700">Nama Peserta</p>
            <p class="mt-1 text-lg font-semibold text-slate-900" data-peserta-show="full_name">-</p>
        </div>

        <dl class="grid gap-4 sm:grid-cols-2">
            <div>
                <dt class="text-sm font-medium text-slate-500">Jenis Kelamin</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-900" data-peserta-show="gender_label">-</dd>
            </div>
            <div>
                <dt class="text-sm font-medium text-slate-500">Tanggal Bergabung</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-900" data-peserta-show="joined_at_label">-</dd>
            </div>
            <div>
                <dt class="text-sm font-medium text-slate-500">Nomor HP</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-900" data-peserta-show="phone">-</dd>
            </div>
            <div>
                <dt class="text-sm font-medium text-slate-500">Status</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-900" data-peserta-show="status_label">-</dd>
            </div>
            <div class="sm:col-span-2">
                <dt class="text-sm font-medium text-slate-500">Alamat</dt>
                <dd class="mt-1 whitespace-pre-line text-sm font-semibold text-slate-900" data-peserta-show="address">-</dd>
            </div>
            <div>
                <dt class="text-sm font-medium text-slate-500">Diperbarui</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-900" data-peserta-show="updated_at">-</dd>
            </div>
        </dl>

        <div class="flex justify-end">
            <x-button type="button" variant="secondary" data-modal-close="peserta-show-modal">Tutup</x-button>
        </div>
    </div>
</x-modal>
