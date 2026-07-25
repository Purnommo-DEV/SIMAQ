<x-modal id="halaqoh-show-modal" title="Detail Halaqoh" size="max-w-4xl">
    <div class="space-y-5">
        <div class="relative overflow-hidden rounded-3xl border border-emerald-200 bg-gradient-to-br from-emerald-700 via-teal-700 to-slate-950 p-4 text-white shadow-xl shadow-emerald-900/16 sm:p-5">
            <div class="simaq-pattern pointer-events-none absolute inset-0 opacity-10"></div>
            <div class="relative flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                <div class="min-w-0">
                    <p class="text-xs font-black uppercase text-emerald-100/75">Halaqoh Parent Module</p>
                    <h3 class="mt-2 break-words text-2xl font-black" data-halaqoh-show="name">-</h3>
                    <p class="mt-2 text-sm font-semibold text-emerald-50/80">Kelola informasi, guru, jadwal, anggota, dan statistik dalam satu konteks.</p>
                </div>
                <span class="inline-flex w-fit items-center gap-2 rounded-2xl bg-white/12 px-3 py-2 text-xs font-black text-emerald-50 ring-1 ring-white/15">
                    <i data-lucide="book-open-check" class="h-4 w-4"></i>
                    <span data-halaqoh-show="program_label">-</span>
                </span>
            </div>
        </div>

        <div class="grid gap-2 sm:grid-cols-5">
            @foreach ([
                ['label' => 'Informasi', 'icon' => 'info'],
                ['label' => 'Guru Pengampu', 'icon' => 'user-check'],
                ['label' => 'Jadwal', 'icon' => 'calendar-days'],
                ['label' => 'Anggota', 'icon' => 'users'],
                ['label' => 'Statistik', 'icon' => 'bar-chart-3'],
            ] as $tab)
                <div class="flex min-h-12 items-center justify-center gap-2 rounded-2xl border border-emerald-100 bg-emerald-50 px-3 text-center text-xs font-black text-emerald-800">
                    <i data-lucide="{{ $tab['icon'] }}" class="h-4 w-4"></i>
                    {{ $tab['label'] }}
                </div>
            @endforeach
        </div>

        <div class="grid gap-4 lg:grid-cols-2">
            <section class="rounded-3xl border border-slate-200 bg-white p-4">
                <div class="mb-4 flex items-center gap-3">
                    <span class="flex h-10 w-10 items-center justify-center rounded-2xl bg-emerald-100 text-emerald-700">
                        <i data-lucide="info" class="h-4 w-4"></i>
                    </span>
                    <div>
                        <h4 class="text-sm font-black text-slate-950">Informasi</h4>
                        <p class="text-xs font-semibold text-slate-500">Identitas utama Halaqoh.</p>
                    </div>
                </div>
                <dl class="grid gap-3 sm:grid-cols-2">
                    <div class="rounded-2xl bg-slate-50 p-3">
                        <dt class="text-xs font-black uppercase text-slate-500">Lokasi</dt>
                        <dd class="mt-1 break-words text-sm font-bold text-slate-900" data-halaqoh-show="location">-</dd>
                    </div>
                    <div class="rounded-2xl bg-slate-50 p-3">
                        <dt class="text-xs font-black uppercase text-slate-500">Status</dt>
                        <dd class="mt-1 text-sm font-bold text-slate-900" data-halaqoh-show="status_label">-</dd>
                    </div>
                    <div class="rounded-2xl bg-slate-50 p-3">
                        <dt class="text-xs font-black uppercase text-slate-500">Kategori Jamaah</dt>
                        <dd class="mt-1 text-sm font-bold text-slate-900" data-halaqoh-show="audience_gender_label">-</dd>
                    </div>
                    <div class="rounded-2xl bg-slate-50 p-3">
                        <dt class="text-xs font-black uppercase text-slate-500">Diperbarui</dt>
                        <dd class="mt-1 text-sm font-bold text-slate-900" data-halaqoh-show="updated_at">-</dd>
                    </div>
                </dl>
            </section>

            <section class="rounded-3xl border border-slate-200 bg-white p-4">
                <div class="mb-4 flex items-center gap-3">
                    <span class="flex h-10 w-10 items-center justify-center rounded-2xl bg-amber-100 text-amber-700">
                        <i data-lucide="user-check" class="h-4 w-4"></i>
                    </span>
                    <div>
                        <h4 class="text-sm font-black text-slate-950">Guru Pengampu</h4>
                        <p class="text-xs font-semibold text-slate-500">Halaqoh di-assign ke User role Guru.</p>
                    </div>
                </div>
                <div class="rounded-2xl bg-amber-50 p-4 ring-1 ring-amber-100">
                    <p class="text-xs font-black uppercase text-amber-700">Pengampu Aktif</p>
                    <p class="mt-2 break-words text-lg font-black text-amber-950" data-halaqoh-show="teacher_label">-</p>
                </div>
            </section>

            <section class="rounded-3xl border border-slate-200 bg-white p-4">
                <div class="mb-4 flex items-center gap-3">
                    <span class="flex h-10 w-10 items-center justify-center rounded-2xl bg-sky-100 text-sky-700">
                        <i data-lucide="calendar-days" class="h-4 w-4"></i>
                    </span>
                    <div>
                        <h4 class="text-sm font-black text-slate-950">Jadwal</h4>
                        <p class="text-xs font-semibold text-slate-500">Jadwal melekat pada Halaqoh.</p>
                    </div>
                </div>
                <dl class="grid gap-3 sm:grid-cols-2">
                    <div class="rounded-2xl bg-sky-50 p-3">
                        <dt class="text-xs font-black uppercase text-sky-700">Hari</dt>
                        <dd class="mt-1 text-sm font-bold text-slate-900" data-halaqoh-show="day_label">-</dd>
                    </div>
                    <div class="rounded-2xl bg-sky-50 p-3">
                        <dt class="text-xs font-black uppercase text-sky-700">Jam</dt>
                        <dd class="mt-1 text-sm font-bold text-slate-900" data-halaqoh-show="time">-</dd>
                    </div>
                </dl>
                @can('viewAny', \App\Models\Schedule::class)
                    <a href="{{ route('jadwal-halaqoh.index') }}" class="mt-4 inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-2xl border border-sky-200 bg-sky-50 px-4 text-sm font-black text-sky-800 transition hover:bg-sky-100 focus:outline-none focus:ring-2 focus:ring-sky-500">
                        <i data-lucide="calendar-plus" class="h-4 w-4"></i>
                        Kelola Jadwal Halaqoh
                    </a>
                @endcan
            </section>

            <section class="rounded-3xl border border-slate-200 bg-white p-4">
                <div class="mb-4 flex items-center gap-3">
                    <span class="flex h-10 w-10 items-center justify-center rounded-2xl bg-emerald-100 text-emerald-700">
                        <i data-lucide="users" class="h-4 w-4"></i>
                    </span>
                    <div>
                        <h4 class="text-sm font-black text-slate-950">Anggota & Statistik</h4>
                        <p class="text-xs font-semibold text-slate-500">Keanggotaan menjadi riwayat User.</p>
                    </div>
                </div>
                <div class="grid gap-3 sm:grid-cols-2">
                    <div class="rounded-2xl bg-emerald-50 p-3">
                        <p class="text-xs font-black uppercase text-emerald-700">Anggota</p>
                        <p class="mt-1 text-sm font-semibold leading-6 text-emerald-950">Kelola User dari konteks Halaqoh.</p>
                    </div>
                    <div class="rounded-2xl bg-slate-50 p-3">
                        <p class="text-xs font-black uppercase text-slate-500">Statistik</p>
                        <p class="mt-1 text-sm font-semibold leading-6 text-slate-700">Ringkasan mengikuti data operasional.</p>
                    </div>
                </div>
                @can('viewAny', \App\Models\GroupMember::class)
                    <a href="{{ route('keanggotaan-halaqoh.index') }}" class="mt-4 inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 text-sm font-black text-emerald-800 transition hover:bg-emerald-100 focus:outline-none focus:ring-2 focus:ring-emerald-500">
                        <i data-lucide="user-plus" class="h-4 w-4"></i>
                        Kelola Anggota Halaqoh
                    </a>
                @endcan
            </section>
        </div>

        <div class="flex justify-end">
            <x-button type="button" variant="secondary" data-modal-close="halaqoh-show-modal">Tutup</x-button>
        </div>
    </div>
</x-modal>
