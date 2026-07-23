<x-modal id="jurnal-pembinaan-show-modal" title="Detail Catatan Belajar Peserta" size="max-w-3xl">
    <div class="space-y-5">
        <div class="overflow-hidden rounded-3xl border border-emerald-100 bg-gradient-to-br from-emerald-700 to-teal-700 p-5 text-white shadow-xl shadow-emerald-950/16">
            <p class="text-xs font-black uppercase text-emerald-100/80">Peserta</p>
            <p class="mt-1 break-words text-2xl font-black" data-jurnal-pembinaan-show="participant_label">-</p>
            <div class="mt-4 flex flex-wrap gap-2 text-xs font-black">
                <span class="inline-flex items-center gap-1.5 rounded-full bg-white/12 px-3 py-1 ring-1 ring-white/15">
                    <i data-lucide="calendar-days" class="h-3.5 w-3.5"></i>
                    <span data-jurnal-pembinaan-show="journal_date_label">-</span>
                </span>
                <span class="inline-flex items-center gap-1.5 rounded-full bg-white/12 px-3 py-1 ring-1 ring-white/15">
                    <i data-lucide="graduation-cap" class="h-3.5 w-3.5"></i>
                    <span data-jurnal-pembinaan-show="teacher_label">-</span>
                </span>
            </div>
        </div>

        <dl class="grid gap-3 sm:grid-cols-2">
            <div class="rounded-2xl bg-slate-50 p-3 ring-1 ring-slate-100">
                <dt class="flex items-center gap-2 text-xs font-black uppercase text-slate-500">
                    <i data-lucide="book-open-check" class="h-3.5 w-3.5 text-emerald-600"></i>
                    Pelajaran Hari Ini
                </dt>
                <dd class="mt-2 whitespace-pre-line break-words text-sm font-semibold leading-6 text-slate-900" data-jurnal-pembinaan-show="topic">-</dd>
            </div>

            <div class="rounded-2xl bg-emerald-50 p-3 ring-1 ring-emerald-100 sm:col-span-2">
                <dt class="flex items-center gap-2 text-xs font-black uppercase text-emerald-700">
                    <i data-lucide="notebook-pen" class="h-3.5 w-3.5"></i>
                    Catatan Guru
                </dt>
                <dd class="mt-2 whitespace-pre-line break-words text-sm font-semibold leading-6 text-emerald-950" data-jurnal-pembinaan-show="note">-</dd>
            </div>

            <div class="rounded-2xl bg-sky-50 p-3 ring-1 ring-sky-100">
                <dt class="flex items-center gap-2 text-xs font-black uppercase text-sky-700">
                    <i data-lucide="star" class="h-3.5 w-3.5"></i>
                    Evaluasi
                </dt>
                <dd class="mt-2 whitespace-pre-line break-words text-sm font-semibold leading-6 text-sky-950" data-jurnal-pembinaan-show="evaluation">Belum tersedia</dd>
            </div>

            <div class="rounded-2xl bg-teal-50 p-3 ring-1 ring-teal-100">
                <dt class="flex items-center gap-2 text-xs font-black uppercase text-teal-700">
                    <i data-lucide="badge-check" class="h-3.5 w-3.5"></i>
                    Status Belajar
                </dt>
                <dd class="mt-2 whitespace-pre-line break-words text-sm font-semibold leading-6 text-teal-950" data-jurnal-pembinaan-show="learning_status">Belum tersedia</dd>
            </div>

            <div class="rounded-2xl bg-slate-50 p-3 ring-1 ring-slate-100">
                <dt class="text-xs font-black uppercase text-slate-500">Halaqoh</dt>
                <dd class="mt-2 break-words text-sm font-semibold text-slate-900" data-jurnal-pembinaan-show="group_label">-</dd>
            </div>

            <div class="rounded-2xl bg-slate-50 p-3 ring-1 ring-slate-100 sm:col-span-2">
                <dt class="text-xs font-black uppercase text-slate-500">Terakhir Diperbarui</dt>
                <dd class="mt-2 break-words text-sm font-semibold text-slate-900" data-jurnal-pembinaan-show="updated_at">-</dd>
            </div>
        </dl>

        <div class="flex justify-end">
            <x-button type="button" variant="secondary" data-modal-close="jurnal-pembinaan-show-modal">Tutup</x-button>
        </div>
    </div>
</x-modal>
