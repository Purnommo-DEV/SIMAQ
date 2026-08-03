@php
    $context = $guidedContext;
    $contextMembers = collect($context['members'] ?? []);
    $progress = $context['progress'] ?? [
        'total' => 0,
        'completed' => 0,
        'remaining' => 0,
        'percent' => 0,
        'status' => 'empty',
        'status_label' => 'Belum ada anggota',
    ];
@endphp

<section
    data-guided-meeting
    data-guided-save-url-template="{{ $guidedSaveUrlTemplate }}"
    data-guided-history-url-template="{{ route('learning-history.show', ['member' => '__ID__']) }}"
    data-guided-history-delete-url-template="{{ route('jurnal-pembinaan.destroy', ['learningJournal' => '__ID__']) }}"
    data-guided-journal-edit-url="{{ route('jurnal-pembinaan.index') }}"
    data-guided-dashboard-url="{{ route('dashboard') }}"
    data-guided-member-search-url-template="{{ route('absensi.guided.members', ['group' => '__ID__']) }}"
    data-guided-member-add-url-template="{{ route('absensi.guided.member.store', ['group' => '__ID__']) }}"
    @if ($context)
        data-guided-group-id="{{ $context['group']['id'] }}"
        data-guided-group-name="{{ $context['group']['name'] }}"
        data-guided-meeting-date="{{ $context['meeting_date'] }}"
    @endif
    class="mb-6 min-w-0 space-y-5"
>
    @if (! $context)
        <x-card class="border-emerald-200 bg-gradient-to-br from-white via-emerald-50/70 to-teal-50/60">
            <div class="flex min-w-0 gap-4">
                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-emerald-600 text-white shadow-lg shadow-emerald-900/15">
                    <i data-lucide="calendar-check-2" class="h-6 w-6"></i>
                </span>
                <div class="min-w-0">
                    <p class="text-xs font-black uppercase text-emerald-700">Pertemuan Guru</p>
                    <h2 class="mt-1 break-words text-xl font-black text-slate-950">Pilih pertemuan dari Dashboard</h2>
                    <p class="mt-2 max-w-2xl text-sm font-medium leading-6 text-slate-600">Buka tombol Mulai Pertemuan pada jadwal hari ini agar daftar anggota dan catatan pertemuan terbuka dalam satu alur.</p>
                    <a href="{{ route('dashboard') }}" class="mt-4 inline-flex min-h-11 items-center justify-center gap-2 rounded-2xl bg-emerald-600 px-4 text-sm font-black text-white shadow-lg shadow-emerald-700/18 transition hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500">
                        <i data-lucide="arrow-left" class="h-4 w-4"></i>
                        Kembali ke Dashboard
                    </a>
                </div>
            </div>
        </x-card>
    @else
        <x-card class="relative overflow-hidden border-emerald-200 bg-gradient-to-br from-emerald-950 via-emerald-900 to-teal-900 text-white shadow-2xl shadow-emerald-950/20">
            <div class="simaq-pattern pointer-events-none absolute inset-0 opacity-10"></div>
            <div class="relative">
                <div class="flex min-w-0 flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                    <div class="min-w-0">
                        <p class="text-xs font-black uppercase tracking-wide text-emerald-200">Hari Ini</p>
                        <h2 class="mt-1 break-words text-2xl font-black">{{ $context['group']['name'] }}</h2>
                        <p class="mt-2 break-words text-sm font-semibold text-emerald-100/80">{{ $context['meeting_date_label'] }} &middot; {{ $context['meeting_time'] }}</p>
                        <p class="mt-1 break-words text-sm font-semibold text-emerald-100/70">
                            {{ implode(' | ', $context['meeting_days']) ?: 'Jadwal halaqoh' }}
                            <span class="mx-1 text-emerald-200/40">|</span>
                            {{ $context['group']['teacher'] }}
                        </p>
                    </div>
                    <span data-guided-meeting-status class="inline-flex min-h-9 w-fit items-center rounded-full bg-white/12 px-3 text-xs font-black text-emerald-50 ring-1 ring-white/15">
                        {{ $context['meeting_status_label'] }}
                    </span>
                </div>

                <div class="mt-5 grid gap-3 sm:grid-cols-3">
                    <div class="rounded-2xl bg-white/10 p-3">
                        <p class="text-xs font-bold text-emerald-100/70">Total Anggota</p>
                        <p data-guided-progress-total class="mt-1 text-2xl font-black">{{ $progress['total'] }}</p>
                    </div>
                    <div class="rounded-2xl bg-white/10 p-3">
                        <p class="text-xs font-bold text-emerald-100/70">Sudah Selesai</p>
                        <p data-guided-progress-completed class="mt-1 text-2xl font-black text-emerald-200">{{ $progress['completed'] }}</p>
                    </div>
                    <div class="rounded-2xl bg-white/10 p-3">
                        <p class="text-xs font-bold text-emerald-100/70">Belum Selesai</p>
                        <p data-guided-progress-remaining class="mt-1 text-2xl font-black text-amber-200">{{ $progress['remaining'] }}</p>
                    </div>
                </div>

                <div class="mt-5">
                    <div class="mb-2 flex items-center justify-between text-xs font-black text-emerald-100/80">
                        <span>Progress Pertemuan</span>
                        <span data-guided-progress-percent>{{ $progress['percent'] }}%</span>
                    </div>
                    <div class="h-2.5 overflow-hidden rounded-full bg-white/15">
                        <div data-guided-progress-bar class="h-full rounded-full bg-gradient-to-r from-amber-300 to-emerald-300 transition-all duration-300" style="width: {{ $progress['percent'] }}%"></div>
                    </div>
                </div>
            </div>
        </x-card>

        <div class="grid min-w-0 gap-5">
            <x-card class="min-w-0 overflow-visible sm:overflow-hidden">
                <div class="mb-4 flex min-w-0 flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                    <div class="min-w-0">
                        <p class="text-xs font-black uppercase text-emerald-700">Alur Pertemuan</p>
                        <h2 class="mt-1 break-words text-xl font-black text-slate-950">Catat anggota satu per satu</h2>
                        <p class="mt-1 text-sm font-medium leading-6 text-slate-500">Buka satu kartu untuk melihat informasi, kehadiran, riwayat, dan form catatan belajar.</p>
                    </div>
                    <button type="button" data-guided-quick-add-toggle class="inline-flex min-h-11 shrink-0 items-center justify-center gap-2 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 text-sm font-black text-emerald-800 transition hover:bg-emerald-100 focus:outline-none focus:ring-2 focus:ring-emerald-500">
                        <i data-lucide="user-plus" class="h-4 w-4"></i>
                        Tambah Peserta
                    </button>
                </div>

                <div data-guided-quick-add class="hidden rounded-3xl border border-emerald-200 bg-emerald-50/70 p-4">
                    <div class="flex min-w-0 items-start gap-3">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl bg-emerald-600 text-white">
                            <i data-lucide="search" class="h-4 w-4"></i>
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-black text-emerald-950">Cari peserta aktif</p>
                            <p class="mt-1 text-xs font-semibold leading-5 text-emerald-900/75">Pilih peserta untuk menambahkannya ke halaqoh ini. Peserta di halaqoh lain tetap dapat memiliki keanggotaan lebih dari satu.</p>
                        </div>
                        <button type="button" data-guided-quick-add-close class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl text-emerald-800 transition hover:bg-emerald-100 focus:outline-none focus:ring-2 focus:ring-emerald-500" aria-label="Tutup pencarian peserta">
                            <i data-lucide="x" class="h-4 w-4"></i>
                        </button>
                    </div>
                    <input type="search" data-guided-member-search class="mt-4 block min-h-11 w-full rounded-2xl border border-emerald-200 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm placeholder:text-slate-400 focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20" placeholder="Cari nama atau username..." autocomplete="off">
                    <div data-guided-member-candidates class="mt-3 grid min-w-0 gap-2"></div>
                </div>

                <div data-guided-member-list class="mt-4 grid min-w-0 gap-3 lg:grid-cols-2">
                    @forelse ($contextMembers as $member)
                        <article data-guided-member-card class="simaq-guided-member-card min-w-0 overflow-visible rounded-3xl border border-slate-200 bg-white shadow-sm transition sm:overflow-hidden">
                            <button
                                type="button"
                                data-guided-member
                                data-guided-member-id="{{ $member['id'] }}"
                                data-guided-member-name="{{ $member['name'] }}"
                                data-guided-member-initial="{{ $member['initial'] }}"
                                data-guided-member-profile-id="{{ $member['profile_id'] }}"
                                data-guided-member-status="{{ $member['status'] }}"
                                data-guided-member-reason="{{ $member['absence_reason'] }}"
                                data-guided-member-topic="{{ $member['topic'] }}"
                                data-guided-member-note="{{ $member['note'] }}"
                                data-guided-member-completed="{{ $member['completed'] ? '1' : '0' }}"
                                aria-expanded="false"
                                class="simaq-guided-member-header group grid min-h-[5.75rem] w-full min-w-0 grid-cols-[auto_minmax(0,1fr)_auto] grid-rows-[auto_auto] items-start gap-x-3 gap-y-1 p-3 text-left transition hover:bg-emerald-50/50 focus:outline-none focus:ring-2 focus:ring-inset focus:ring-emerald-500 sm:flex sm:items-center sm:gap-3 sm:p-4"
                            >
                                <span data-guided-member-avatar class="row-span-2 flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-emerald-100 text-sm font-black text-emerald-800 sm:row-auto">
                                    {{ $member['initial'] }}
                                </span>
                                <span class="col-start-2 row-start-1 min-w-0 sm:col-auto sm:row-auto sm:flex-1">
                                    <span class="block break-words text-sm font-black text-slate-950">{{ $member['name'] }}</span>
                                    <span class="mt-1 block break-words text-xs font-semibold text-slate-500">{{ $context['group']['name'] }}</span>
                                </span>
                                <span data-guided-member-status-label @class([
                                    'col-start-2 row-start-2 inline-flex min-h-8 w-fit shrink-0 items-center justify-self-start rounded-full px-2.5 text-[11px] font-black ring-1 sm:col-auto sm:row-auto',
                                    'bg-emerald-50 text-emerald-700 ring-emerald-600/15' => $member['completed'],
                                    'bg-amber-50 text-amber-700 ring-amber-600/15' => ! $member['completed'],
                                ])>
                                    {{ $member['status_label'] ?: 'Alpa' }}
                                </span>
                                <i data-guided-member-chevron data-lucide="chevron-down" class="col-start-3 row-span-2 h-4 w-4 shrink-0 self-center text-slate-400 transition sm:col-auto sm:row-auto"></i>
                            </button>
                            <div data-guided-member-slot class="hidden w-full min-w-0 border-t border-emerald-100 bg-slate-50/60 p-0 sm:p-2"></div>
                        </article>
                    @empty
                        <div data-guided-member-empty-state class="lg:col-span-2">
                            <x-empty-state
                                title="Belum ada anggota aktif"
                                description="Tambahkan User sebagai anggota halaqoh sebelum memulai pertemuan."
                                icon="users"
                            />
                        </div>
                    @endforelse
                </div>
            </x-card>

            <div data-guided-detail-home class="hidden"></div>

            <section data-guided-detail-panel class="hidden w-full min-w-0">
                <x-card padding="p-3 sm:p-6" class="min-w-0 overflow-hidden border-emerald-200">
                    <form data-guided-form class="space-y-5" method="POST">
                        @csrf
                        <input type="hidden" name="meeting_date" value="{{ $context['meeting_date'] }}">
                        <input type="hidden" name="user_id" data-guided-user-input>
                        <input type="hidden" name="status" value="absent" data-guided-status-input>
                        <input type="hidden" name="action" value="continue" data-guided-action-input>

                        <section class="rounded-3xl border border-slate-200 bg-slate-50/80 p-4">
                            <div class="flex min-w-0 items-center justify-between gap-3">
                                <div>
                                    <p class="text-sm font-black text-slate-950">Kehadiran</p>
                                    <p class="mt-1 text-xs font-semibold text-slate-500">Pilih status peserta secara eksplisit.</p>
                                </div>
                                <span data-guided-current-status class="inline-flex min-h-8 items-center rounded-full bg-red-50 px-3 text-xs font-black text-red-700 ring-1 ring-red-600/15">Alpha</span>
                            </div>

                            <div class="mt-3 grid grid-cols-2 gap-2 sm:grid-cols-4">
                                @foreach (\App\Enums\AttendanceStatus::cases() as $status)
                                    <button type="button" data-guided-status-option data-value="{{ $status->value }}" aria-pressed="false" class="inline-flex min-h-11 items-center justify-center rounded-2xl border px-2 text-xs font-black transition focus:outline-none focus:ring-2 focus:ring-emerald-500">
                                        {{ $status->label() }}
                                    </button>
                                @endforeach
                            </div>
                        </section>

                        <section data-guided-history-section class="border-t border-slate-100 pt-5">
                            <div class="flex min-w-0 items-start gap-3">
                                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl bg-sky-100 text-sky-700">
                                    <i data-lucide="history" class="h-4 w-4"></i>
                                </span>
                                <div class="min-w-0">
                                    <h3 class="text-sm font-black text-slate-950">Riwayat Belajar</h3>
                                    <p class="mt-1 text-xs font-semibold leading-5 text-slate-500">Riwayat seluruh guru, terbaru lebih dulu. Catatan guru lain tetap Read Only.</p>
                                </div>
                            </div>
                            <div data-guided-history class="mt-4">
                                <div class="rounded-2xl border border-dashed border-sky-200 bg-sky-50/60 p-4 text-center text-sm font-semibold text-sky-700">Pilih peserta untuk memuat riwayat.</div>
                            </div>
                        </section>

                        <section data-guided-present-fields class="rounded-3xl border border-emerald-200 bg-emerald-50/60 p-4">
                            <div class="flex items-start gap-3">
                                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl bg-emerald-600 text-white">
                                    <i data-lucide="book-open-check" class="h-4 w-4"></i>
                                </span>
                                <div class="min-w-0">
                                    <p class="text-sm font-black text-emerald-950">Catatan Belajar Hari Ini</p>
                                    <p class="mt-1 text-xs font-semibold leading-5 text-emerald-900/75">Simpan materi dan catatan guru sebagai satu riwayat belajar permanen.</p>
                                </div>
                            </div>

                            <div class="mt-4 grid gap-4">
                                <div>
                                    <x-label for="guided-topic" value="Materi Hari Ini" required />
                                    <x-input id="guided-topic" class="mt-2" type="text" name="topic" maxlength="150" placeholder="Contoh: Iqra 5 halaman 12" />
                                </div>
                                <div>
                                    <x-label for="guided-note" value="Catatan Guru" required />
                                    <textarea id="guided-note" name="note" rows="4" maxlength="2000" placeholder="Tulis catatan singkat tentang pembelajaran hari ini." class="mt-2 block w-full rounded-2xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm placeholder:text-slate-400 focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20"></textarea>
                                </div>
                            </div>
                        </section>

                        <section data-guided-absence-fields class="rounded-3xl border border-amber-200 bg-amber-50/70 p-4">
                            <div class="flex items-start gap-3">
                                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl bg-amber-500 text-white">
                                    <i data-lucide="message-circle-warning" class="h-4 w-4"></i>
                                </span>
                                <div class="min-w-0">
                                    <p class="text-sm font-black text-amber-950">Alasan Tidak Hadir</p>
                                    <p class="mt-1 text-xs font-semibold leading-5 text-amber-900/75">Isi alasan agar catatan kehadiran tetap jelas.</p>
                                </div>
                            </div>
                            <div class="mt-4">
                                <x-label for="guided-absence-reason" value="Alasan Tidak Hadir" required />
                                <textarea id="guided-absence-reason" name="absence_reason" rows="3" maxlength="255" placeholder="Contoh: Izin keluarga" class="mt-2 block w-full rounded-2xl border border-amber-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm placeholder:text-slate-400 focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-500/20"></textarea>
                            </div>
                        </section>

                        <button type="submit" data-guided-submit class="inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-2xl bg-emerald-600 px-4 text-sm font-black text-white shadow-lg shadow-emerald-700/18 transition hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500 disabled:cursor-not-allowed disabled:opacity-60">
                            <i data-lucide="arrow-right" class="h-4 w-4"></i>
                            Simpan &amp; Lanjut ke Anggota Berikutnya
                        </button>
                    </form>
                </x-card>
            </section>
        </div>
    @endif
</section>
