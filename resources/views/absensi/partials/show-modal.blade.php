<x-modal id="absensi-show-modal" title="Detail Absensi" size="max-w-4xl">
    <div class="space-y-5">
        <div>
            <p class="text-sm font-medium text-slate-500">Halaqoh</p>
            <p class="mt-1 text-lg font-semibold text-slate-900" data-absensi-show="group_label">-</p>
        </div>

        <dl class="grid gap-4 sm:grid-cols-2">
            <div>
                <dt class="text-sm font-medium text-slate-500">Guru Pengampu</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-900" data-absensi-show="teacher_label">-</dd>
            </div>

            <div>
                <dt class="text-sm font-medium text-slate-500">Tanggal Pertemuan</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-900" data-absensi-show="meeting_date_label">-</dd>
            </div>

            <div>
                <dt class="text-sm font-medium text-slate-500">Materi</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-900" data-absensi-show="topic">-</dd>
            </div>

            <div>
                <dt class="text-sm font-medium text-slate-500">Terakhir Diperbarui</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-900" data-absensi-show="updated_at">-</dd>
            </div>

            <div class="sm:col-span-2">
                <dt class="text-sm font-medium text-slate-500">Catatan</dt>
                <dd class="mt-1 whitespace-pre-line text-sm font-semibold text-slate-900" data-absensi-show="notes">-</dd>
            </div>
        </dl>

        <div>
            <h3 class="mb-3 text-sm font-semibold text-slate-900">Detail Peserta</h3>
            <div data-absensi-show-details class="space-y-3"></div>
        </div>

        <div class="flex justify-end">
            <x-button type="button" variant="secondary" data-modal-close="absensi-show-modal">Tutup</x-button>
        </div>
    </div>
</x-modal>
