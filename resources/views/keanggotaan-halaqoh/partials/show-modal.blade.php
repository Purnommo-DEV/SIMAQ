<x-modal id="keanggotaan-halaqoh-show-modal" title="Detail Keanggotaan Halaqoh" size="max-w-2xl">
    <div class="space-y-5">
        <div>
            <p class="text-sm font-medium text-slate-500">Peserta</p>
            <p class="mt-1 text-lg font-semibold text-slate-900" data-keanggotaan-halaqoh-show="participant_label">-</p>
        </div>

        <dl class="grid gap-4 sm:grid-cols-2">
            <div>
                <dt class="text-sm font-medium text-slate-500">Halaqoh</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-900" data-keanggotaan-halaqoh-show="group_label">-</dd>
            </div>

            <div>
                <dt class="text-sm font-medium text-slate-500">Guru Pengampu</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-900" data-keanggotaan-halaqoh-show="teacher_label">-</dd>
            </div>

            <div>
                <dt class="text-sm font-medium text-slate-500">Tanggal Bergabung</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-900" data-keanggotaan-halaqoh-show="joined_at_label">-</dd>
            </div>

            <div>
                <dt class="text-sm font-medium text-slate-500">Tanggal Keluar</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-900" data-keanggotaan-halaqoh-show="left_at_label">-</dd>
            </div>

            <div>
                <dt class="text-sm font-medium text-slate-500">Status</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-900" data-keanggotaan-halaqoh-show="status_label">-</dd>
            </div>

            <div>
                <dt class="text-sm font-medium text-slate-500">Terakhir Diperbarui</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-900" data-keanggotaan-halaqoh-show="updated_at">-</dd>
            </div>
        </dl>

        <div class="flex justify-end">
            <x-button type="button" variant="secondary" data-modal-close="keanggotaan-halaqoh-show-modal">Tutup</x-button>
        </div>
    </div>
</x-modal>
