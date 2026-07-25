<x-modal id="jadwal-halaqoh-show-modal" title="Detail Jadwal Halaqoh" size="max-w-2xl">
    <div class="space-y-5">
        <div>
            <p class="text-sm font-medium text-slate-500">Halaqoh</p>
            <p class="mt-1 text-lg font-semibold text-slate-900" data-jadwal-halaqoh-show="group_label">-</p>
        </div>

        <dl class="grid gap-4 sm:grid-cols-2">
            <div>
                <dt class="text-sm font-medium text-slate-500">Guru Pengampu</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-900" data-jadwal-halaqoh-show="teacher_label">-</dd>
            </div>

            <div>
                <dt class="text-sm font-medium text-slate-500">Hari Pertemuan</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-900" data-jadwal-halaqoh-show="meeting_days_label">-</dd>
            </div>

            <div>
                <dt class="text-sm font-medium text-slate-500">Waktu Pertemuan</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-900" data-jadwal-halaqoh-show="meeting_time">-</dd>
            </div>

            <div>
                <dt class="text-sm font-medium text-slate-500">Status</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-900" data-jadwal-halaqoh-show="status_label">-</dd>
            </div>

            <div>
                <dt class="text-sm font-medium text-slate-500">Terakhir Diperbarui</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-900" data-jadwal-halaqoh-show="updated_at">-</dd>
            </div>
        </dl>

        <div class="flex justify-end">
            <x-button type="button" variant="secondary" data-modal-close="jadwal-halaqoh-show-modal">Tutup</x-button>
        </div>
    </div>
</x-modal>
