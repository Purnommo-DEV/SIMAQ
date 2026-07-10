<x-modal id="jurnal-pembinaan-show-modal" title="Detail Catatan Belajar Peserta" size="max-w-3xl">
    <div class="space-y-5">
        <div>
            <p class="text-sm font-medium text-slate-500">Peserta</p>
            <p class="mt-1 text-lg font-semibold text-slate-900" data-jurnal-pembinaan-show="participant_label">-</p>
        </div>

        <dl class="grid gap-4 sm:grid-cols-2">
            <div>
                <dt class="text-sm font-medium text-slate-500">Halaqoh</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-900" data-jurnal-pembinaan-show="group_label">-</dd>
            </div>

            <div>
                <dt class="text-sm font-medium text-slate-500">Guru</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-900" data-jurnal-pembinaan-show="teacher_label">-</dd>
            </div>

            <div>
                <dt class="text-sm font-medium text-slate-500">Tanggal Catatan</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-900" data-jurnal-pembinaan-show="journal_date_label">-</dd>
            </div>

            <div>
                <dt class="text-sm font-medium text-slate-500">Materi</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-900" data-jurnal-pembinaan-show="topic">-</dd>
            </div>

            <div class="sm:col-span-2">
                <dt class="text-sm font-medium text-slate-500">Catatan</dt>
                <dd class="mt-1 whitespace-pre-line text-sm font-semibold text-slate-900" data-jurnal-pembinaan-show="note">-</dd>
            </div>

            <div class="sm:col-span-2">
                <dt class="text-sm font-medium text-slate-500">Target Berikutnya</dt>
                <dd class="mt-1 whitespace-pre-line text-sm font-semibold text-slate-900" data-jurnal-pembinaan-show="next_target">-</dd>
            </div>

            <div>
                <dt class="text-sm font-medium text-slate-500">Terakhir Diperbarui</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-900" data-jurnal-pembinaan-show="updated_at">-</dd>
            </div>
        </dl>

        <div class="flex justify-end">
            <x-button type="button" variant="secondary" data-modal-close="jurnal-pembinaan-show-modal">Tutup</x-button>
        </div>
    </div>
</x-modal>
