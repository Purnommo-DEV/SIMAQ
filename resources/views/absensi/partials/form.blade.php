@props([
    'idPrefix',
    'groups',
])

<div class="space-y-5">
    <div class="rounded-3xl border border-emerald-200 bg-emerald-50/70 p-4">
        <div class="flex gap-3">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl bg-emerald-600 text-white shadow-lg shadow-emerald-700/18">
                <i data-lucide="clipboard-check" class="h-4 w-4"></i>
            </span>
            <div class="min-w-0">
                <p class="text-sm font-black text-emerald-950">Langkah 1 - Absensi Pertemuan</p>
                <p class="mt-1 text-sm font-medium leading-6 text-emerald-900/80">Anggota otomatis disiapkan sebagai hadir. Ubah hanya anggota yang izin, sakit, atau alpa dengan satu tap.</p>
            </div>
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <x-label for="{{ $idPrefix }}-group-id" value="Halaqoh" required />
            <select id="{{ $idPrefix }}-group-id" name="group_id" required data-absensi-group-input class="mt-2 block min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20">
                <option value="">Pilih halaqoh</option>
                @foreach ($groups as $group)
                    <option value="{{ $group->id }}">{{ $group->name }} - {{ $group->teacherLabel() }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <x-label for="{{ $idPrefix }}-meeting-date" value="Tanggal Pertemuan" required />
            <x-input id="{{ $idPrefix }}-meeting-date" class="mt-2" type="date" name="meeting_date" required data-absensi-meeting-date-input />
        </div>

        <div class="sm:col-span-2">
            <x-label for="{{ $idPrefix }}-topic" value="Materi Pertemuan" required />
            <x-input id="{{ $idPrefix }}-topic" class="mt-2" type="text" name="topic" required maxlength="150" placeholder="Materi pertemuan" />
        </div>

        <div class="sm:col-span-2">
            <x-label for="{{ $idPrefix }}-notes" value="Catatan" />
            <textarea id="{{ $idPrefix }}-notes" name="notes" rows="3" maxlength="1000" placeholder="Catatan umum pertemuan" class="mt-2 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm placeholder:text-slate-400 focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20"></textarea>
        </div>
    </div>

    <div>
        <div class="mb-3 flex flex-col gap-3 lg:flex-row lg:items-end lg:justify-between">
            <div>
                <h3 class="text-sm font-black text-slate-900">Kartu Kehadiran Anggota</h3>
                <p class="mt-1 text-xs font-medium text-slate-500">Gunakan tombol status agar nyaman dipakai di layar mobile.</p>
            </div>
            <div class="grid grid-cols-2 gap-2 sm:grid-cols-5 lg:flex">
                <span class="inline-flex min-h-9 items-center justify-center rounded-full bg-slate-100 px-3 text-xs font-black text-slate-700">
                    <span data-absensi-detail-count>0</span>&nbsp;Anggota
                </span>
                <span class="inline-flex min-h-9 items-center justify-center rounded-full bg-emerald-50 px-3 text-xs font-black text-emerald-700 ring-1 ring-emerald-600/10">
                    Hadir&nbsp;<span data-absensi-summary="present">0</span>
                </span>
                <span class="inline-flex min-h-9 items-center justify-center rounded-full bg-amber-50 px-3 text-xs font-black text-amber-700 ring-1 ring-amber-600/10">
                    Izin&nbsp;<span data-absensi-summary="permission">0</span>
                </span>
                <span class="inline-flex min-h-9 items-center justify-center rounded-full bg-sky-50 px-3 text-xs font-black text-sky-700 ring-1 ring-sky-600/10">
                    Sakit&nbsp;<span data-absensi-summary="sick">0</span>
                </span>
                <span class="inline-flex min-h-9 items-center justify-center rounded-full bg-red-50 px-3 text-xs font-black text-red-700 ring-1 ring-red-600/10">
                    Alpa&nbsp;<span data-absensi-summary="absent">0</span>
                </span>
            </div>
        </div>
        <div data-absensi-detail-container class="space-y-3"></div>
        <div data-absensi-detail-empty class="rounded-3xl border border-dashed border-emerald-200 bg-emerald-50/60 p-5 text-center text-sm font-semibold text-emerald-700">
            Pilih halaqoh untuk memuat anggota aktif.
        </div>
    </div>
</div>
