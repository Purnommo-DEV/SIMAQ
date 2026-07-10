@props([
    'idPrefix',
    'groups',
])

<div class="space-y-5">
    <div class="rounded-3xl border border-amber-200 bg-amber-50/70 p-4">
        <div class="flex gap-3">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl bg-amber-500 text-white shadow-lg shadow-amber-700/16">
                <i data-lucide="notebook-pen" class="h-4 w-4"></i>
            </span>
            <div class="min-w-0">
                <p class="text-sm font-black text-amber-950">Langkah 2 - Catatan Belajar Peserta</p>
                <p class="mt-1 text-sm font-medium leading-6 text-amber-900/80">Catatan ini menjadi bagian dari timeline permanen peserta. Tulis singkat, jelas, dan mudah dilanjutkan pada pertemuan berikutnya.</p>
            </div>
        </div>
    </div>

    <section data-jurnal-student-context class="overflow-hidden rounded-3xl border border-emerald-100 bg-gradient-to-br from-emerald-50 via-white to-sky-50 shadow-sm">
        <div class="flex flex-col gap-4 p-4 sm:flex-row sm:items-start sm:p-5">
            <div data-jurnal-student-avatar class="flex h-16 w-16 shrink-0 items-center justify-center rounded-3xl bg-gradient-to-br from-emerald-600 to-teal-600 text-2xl font-black text-white shadow-lg shadow-emerald-900/20">
                ?
            </div>
            <div class="min-w-0 flex-1">
                <p class="text-xs font-black uppercase text-emerald-700">Informasi Peserta</p>
                <h3 data-jurnal-student-name class="mt-1 break-words text-xl font-black text-slate-950">Pilih peserta untuk memulai catatan.</h3>
                <p data-jurnal-student-group class="mt-1 break-words text-sm font-semibold leading-5 text-slate-500">Halaqoh akan tampil setelah peserta dipilih.</p>

                <dl class="mt-4 grid gap-2 sm:grid-cols-2">
                    <div class="rounded-2xl bg-white/80 p-3 ring-1 ring-emerald-100">
                        <dt class="text-xs font-black uppercase text-slate-400">Progress Saat Ini</dt>
                        <dd data-jurnal-student-progress class="mt-1 break-words text-sm font-bold leading-5 text-slate-900">-</dd>
                    </div>
                    <div class="rounded-2xl bg-white/80 p-3 ring-1 ring-amber-100">
                        <dt class="text-xs font-black uppercase text-slate-400">Target Saat Ini</dt>
                        <dd data-jurnal-student-target class="mt-1 break-words text-sm font-bold leading-5 text-slate-900">-</dd>
                    </div>
                    <div class="rounded-2xl bg-white/80 p-3 ring-1 ring-slate-100">
                        <dt class="text-xs font-black uppercase text-slate-400">Terakhir Dicatat</dt>
                        <dd data-jurnal-student-last class="mt-1 break-words text-sm font-bold leading-5 text-slate-900">-</dd>
                    </div>
                    <div class="rounded-2xl bg-white/80 p-3 ring-1 ring-slate-100">
                        <dt class="text-xs font-black uppercase text-slate-400">Status</dt>
                        <dd data-jurnal-student-status class="mt-1 break-words text-sm font-bold leading-5 text-slate-900">-</dd>
                    </div>
                </dl>
            </div>
        </div>
    </section>

    <section class="rounded-3xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
        <div class="mb-4">
            <p class="text-sm font-black text-slate-950">Pilih Peserta dan Pertemuan</p>
            <p class="mt-1 text-xs font-semibold leading-5 text-slate-500">Field ini tetap memakai alur CRUD lama agar data catatan belajar tersimpan konsisten.</p>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <x-label for="{{ $idPrefix }}-group-id" value="Halaqoh" required />
                <select id="{{ $idPrefix }}-group-id" name="group_id" required data-jurnal-pembinaan-group-input class="mt-2 block min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20">
                    <option value="">Pilih halaqoh</option>
                    @foreach ($groups as $group)
                        <option value="{{ $group->id }}">{{ $group->name }} - {{ $group->teacherLabel() }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <x-label for="{{ $idPrefix }}-journal-date" value="Tanggal Catatan" required />
                <x-input id="{{ $idPrefix }}-journal-date" class="mt-2" type="date" name="journal_date" required data-jurnal-pembinaan-date-input />
            </div>

            <div class="sm:col-span-2">
                <x-label for="{{ $idPrefix }}-participant-id" value="Peserta" required />
                <select id="{{ $idPrefix }}-participant-id" name="participant_id" required data-jurnal-pembinaan-participant-input class="mt-2 block min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20">
                    <option value="">Pilih peserta</option>
                </select>
            </div>
        </div>
    </section>

    <section class="overflow-hidden rounded-3xl border border-sky-200 bg-sky-50/70">
        <div class="flex items-start gap-3 border-b border-sky-100 bg-white/70 px-4 py-3">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl bg-sky-100 text-sky-700">
                <i data-lucide="clock-3" class="h-4 w-4"></i>
            </span>
            <div class="min-w-0">
                <p class="text-sm font-black text-slate-950">Riwayat Belajar</p>
                <p class="mt-1 text-xs font-semibold leading-5 text-slate-500">Riwayat dikelompokkan per guru dan bersifat read-only. Buka salah satu guru untuk melihat catatan terbaru lebih dulu.</p>
            </div>
        </div>
        <div data-jurnal-learning-history class="grid gap-3 px-4 py-4">
            <div data-jurnal-learning-empty class="rounded-2xl border border-dashed border-sky-200 bg-white/80 p-4 text-center text-sm font-semibold text-sky-700">
                Pilih peserta untuk memuat riwayat belajar.
            </div>
        </div>
    </section>

    <section class="rounded-3xl border border-emerald-100 bg-white p-4 shadow-sm sm:p-5">
        <div class="mb-4">
            <p class="text-sm font-black text-slate-950">Catatan Belajar Hari Ini</p>
            <p class="mt-1 text-xs font-semibold leading-5 text-slate-500">Simpan satu catatan baru untuk menambah riwayat belajar peserta.</p>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div class="sm:col-span-2">
                <x-label for="{{ $idPrefix }}-topic" value="Materi Catatan Belajar" required />
                <x-input id="{{ $idPrefix }}-topic" class="mt-2" type="text" name="topic" required maxlength="150" placeholder="Contoh: Murajaah Al-Baqarah ayat 1-5" />
            </div>

            <div class="sm:col-span-2">
                <x-label for="{{ $idPrefix }}-note" value="Catatan Belajar" required />
                <textarea id="{{ $idPrefix }}-note" name="note" rows="4" required maxlength="2000" placeholder="Catatan guru tentang bacaan, adab, konsistensi, atau hal yang perlu dilatih" class="mt-2 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm placeholder:text-slate-400 focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20"></textarea>
            </div>

            <div class="sm:col-span-2">
                <x-label for="{{ $idPrefix }}-next-target" value="Target Berikutnya" />
                <textarea id="{{ $idPrefix }}-next-target" name="next_target" rows="3" maxlength="1000" placeholder="Target konkret untuk pertemuan berikutnya" class="mt-2 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm placeholder:text-slate-400 focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20"></textarea>
            </div>
        </div>
    </section>
</div>
