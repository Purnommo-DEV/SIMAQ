@extends('layouts.app')

@section('title', 'Dashboard - SIMAQ')
@section('page-title', 'Dashboard')

@section('content')
    @php
        $greeting = "Assalamu'alaikum, {$user->name}";
        $isTeacherDashboard = $user->isTeacher();
        $canAbsensiDashboard = $user->can('viewAny', \App\Models\AttendanceSession::class);
        $canPembinaanDashboard = $user->can('viewAny', \App\Models\ParticipantJournal::class);
        $focusAbsensiUrl = $canAbsensiDashboard ? route('absensi.index') : '#';
        $focusPembinaanUrl = $canPembinaanDashboard ? route('jurnal-pembinaan.index') : '#';
        $quickActions = $isTeacherDashboard ? [
            [
                'label' => 'Mulai Pertemuan',
                'description' => 'Ikuti alur absensi, pembinaan, selesai',
                'icon' => 'clipboard-check',
                'href' => Route::has('absensi.index') && $user->can('absensi.view') ? route('absensi.index') : null,
                'tone' => 'from-emerald-500 to-teal-600',
            ],
        ] : [
            [
                'label' => 'Input Absensi',
                'description' => 'Catat kehadiran halaqoh',
                'icon' => 'clipboard-check',
                'href' => Route::has('absensi.index') && $user->can('absensi.view') ? route('absensi.index') : null,
                'tone' => 'from-emerald-500 to-teal-600',
            ],
            [
                'label' => 'Pembinaan Peserta',
                'description' => 'Tulis perkembangan peserta',
                'icon' => 'notebook-pen',
                'href' => Route::has('jurnal-pembinaan.index') && $user->can('jurnal.view') ? route('jurnal-pembinaan.index') : null,
                'tone' => 'from-amber-400 to-orange-500',
            ],
            [
                'label' => 'Timeline Peserta',
                'description' => 'Lihat riwayat pembinaan',
                'icon' => 'clock-3',
                'href' => Route::has('timeline-peserta.index') && $user->can('timeline.view') ? route('timeline-peserta.index') : null,
                'tone' => 'from-sky-500 to-blue-600',
            ],
        ];
    @endphp

    <section class="relative mb-6 overflow-hidden rounded-3xl bg-gradient-to-br from-emerald-700 via-teal-700 to-slate-950 p-4 text-white shadow-2xl shadow-emerald-900/20 sm:rounded-[2rem] sm:p-7">
        <div class="simaq-pattern pointer-events-none absolute inset-0 opacity-25"></div>
        <div class="pointer-events-none absolute -right-16 -top-16 h-48 w-48 rounded-full bg-amber-300/20 blur-3xl"></div>
        <div class="pointer-events-none absolute -bottom-20 left-10 h-48 w-48 rounded-full bg-emerald-300/20 blur-3xl"></div>

        <div class="relative grid min-w-0 gap-6 lg:grid-cols-[minmax(0,1fr)_minmax(0,320px)] lg:items-center">
            <div class="min-w-0">
                <div class="inline-flex items-center gap-2 rounded-full bg-white/12 px-3 py-1 text-xs font-bold text-emerald-50 ring-1 ring-white/15">
                    <i data-lucide="moon-star" class="h-3.5 w-3.5 text-amber-200"></i>
                    Bismillah, mulai hari dengan tenang
                </div>
                <h1 class="mt-4 max-w-3xl break-words text-2xl font-black leading-tight sm:text-4xl">
                    {{ $greeting }}
                </h1>
                <p class="mt-3 max-w-2xl text-sm font-medium leading-6 text-emerald-50/82">
                    Semoga setiap catatan pembinaan hari ini menjadi amal yang rapi, mudah ditelusuri, dan bermanfaat untuk perjalanan belajar Al-Qur'an peserta.
                </p>

                <div class="mt-5 grid min-w-0 gap-3 md:grid-cols-3">
                    @foreach ($quickActions as $action)
                        @if ($action['href'])
                            <a href="{{ $action['href'] }}" class="group min-w-0 rounded-3xl border border-white/12 bg-white/10 p-3.5 shadow-lg shadow-slate-950/10 transition hover:-translate-y-1 hover:bg-white/15 sm:p-4">
                                <span class="flex h-9 w-9 items-center justify-center rounded-2xl bg-gradient-to-br {{ $action['tone'] }} text-white shadow-lg sm:h-10 sm:w-10">
                                    <i data-lucide="{{ $action['icon'] }}" class="h-4 w-4 sm:h-5 sm:w-5"></i>
                                </span>
                                <span class="mt-3 block min-w-0 break-words text-sm font-black">{{ $action['label'] }}</span>
                                <span class="mt-1 block min-w-0 break-words text-xs font-medium leading-5 text-emerald-50/75">{{ $action['description'] }}</span>
                            </a>
                        @endif
                    @endforeach
                </div>
            </div>

            <div class="min-w-0 rounded-[1.75rem] border border-white/12 bg-white/10 p-4 shadow-xl shadow-slate-950/10 backdrop-blur sm:p-5">
                <div class="flex min-w-0 items-center gap-3">
                    <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-amber-300 text-amber-950 shadow-lg shadow-amber-950/10">
                        <i data-lucide="sun" class="h-6 w-6"></i>
                    </div>
                    <div class="min-w-0">
                        <p class="text-sm font-bold text-emerald-50/75">Hari ini</p>
                        <p class="break-words text-base font-black sm:text-lg">{{ now()->translatedFormat('l, d F Y') }}</p>
                    </div>
                </div>

                <div class="mt-5 rounded-3xl bg-white/10 p-4">
                    <p class="text-xs font-bold uppercase text-emerald-50/70">Pengingat Shalat</p>
                    <div class="mt-3 grid gap-2 text-center min-[380px]:grid-cols-3">
                        <div class="rounded-2xl bg-white/12 p-3">
                            <p class="text-xs text-emerald-50/70">Dzuhur</p>
                            <p class="mt-1 text-sm font-black">12:08</p>
                        </div>
                        <div class="rounded-2xl bg-white/12 p-3">
                            <p class="text-xs text-emerald-50/70">Ashar</p>
                            <p class="mt-1 text-sm font-black">15:28</p>
                        </div>
                        <div class="rounded-2xl bg-white/12 p-3">
                            <p class="text-xs text-emerald-50/70">Maghrib</p>
                            <p class="mt-1 text-sm font-black">18:02</p>
                        </div>
                    </div>
                    <p class="mt-3 text-xs font-medium text-emerald-50/65">Visual reminder, bukan jadwal resmi.</p>
                </div>
            </div>
        </div>
    </section>

    @if ($isTeacherDashboard)
        <section class="mb-6 grid min-w-0 gap-6 xl:grid-cols-[minmax(0,1.45fr)_minmax(0,0.55fr)]">
            <x-card class="border-emerald-200/80 bg-gradient-to-br from-white via-white to-emerald-50/80">
                <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                    <div class="min-w-0">
                        <div class="inline-flex items-center gap-2 rounded-full bg-emerald-100 px-3 py-1 text-xs font-black text-emerald-800 ring-1 ring-emerald-600/10">
                            <i data-lucide="clipboard-check" class="h-3.5 w-3.5"></i>
                            Smart Halaqoh Workflow
                        </div>
                        <h2 class="mt-3 break-words text-xl font-black text-slate-950 sm:text-2xl">Pertemuan Hari Ini</h2>
                                                <p class="mt-2 max-w-2xl text-sm font-medium leading-6 text-slate-600">Mulai dari absensi, lanjut pembinaan peserta satu per satu dengan membaca riwayat belajar, lalu selesaikan pertemuan.</p>
                    </div>
                    <x-badge variant="{{ $todaySchedules->isEmpty() ? 'neutral' : 'success' }}">
                        {{ $todaySchedules->count() }} Jadwal
                    </x-badge>
                </div>

                @if ($todaySchedules->isEmpty())
                    <x-empty-state
                        title="Tidak ada pertemuan hari ini"
                        description="Dashboard akan menampilkan tombol mulai pertemuan saat ada jadwal halaqoh pada tanggal hari ini."
                        icon="calendar-days"
                    />
                @else
                    <div class="grid min-w-0 gap-4">
                        @foreach ($todaySchedules as $schedule)
                            <article class="min-w-0 overflow-hidden rounded-3xl border border-emerald-200 bg-white shadow-lg shadow-emerald-900/6">
                                <div class="grid min-w-0 gap-4 p-4 sm:p-5 lg:grid-cols-[minmax(0,1fr)_auto] lg:items-center">
                                    <div class="min-w-0">
                                        <div class="flex min-w-0 flex-col gap-3 sm:flex-row sm:items-start">
                                            <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-emerald-600 to-teal-600 text-white shadow-lg shadow-emerald-700/18">
                                                <i data-lucide="book-open-check" class="h-5 w-5"></i>
                                            </span>
                                            <div class="min-w-0">
                                                <h3 class="break-words text-base font-black text-slate-950 sm:text-lg">{{ $schedule['group'] }}</h3>
                                                <div class="mt-2 flex flex-wrap gap-2 text-xs font-bold text-slate-600">
                                                    <span class="inline-flex min-h-8 items-center gap-1.5 rounded-full bg-emerald-50 px-3 text-emerald-800 ring-1 ring-emerald-600/10">
                                                        <i data-lucide="calendar-days" class="h-3.5 w-3.5"></i>
                                                        {{ $schedule['time'] }}
                                                    </span>
                                                    @if ($schedule['location'])
                                                        <span class="inline-flex min-h-8 items-center gap-1.5 rounded-full bg-amber-50 px-3 text-amber-800 ring-1 ring-amber-600/10">
                                                            <i data-lucide="map-pin" class="h-3.5 w-3.5"></i>
                                                            {{ $schedule['location'] }}
                                                        </span>
                                                    @endif
                                                </div>
                                                <p class="mt-3 break-words text-sm font-semibold leading-6 text-slate-700">{{ $schedule['topic'] }}</p>
                                            </div>
                                        </div>

                                        <div class="mt-4 grid gap-2 sm:grid-cols-3">
                                            <div class="rounded-2xl bg-slate-50 p-3">
                                                <p class="text-xs font-black text-emerald-700">1. Absensi</p>
                                                <p class="mt-1 text-xs font-medium leading-5 text-slate-500">Semua peserta default hadir, ubah hanya yang izin/sakit/alpa.</p>
                                            </div>
                                            <div class="rounded-2xl bg-slate-50 p-3">
                                                <p class="text-xs font-black text-emerald-700">2. Pembinaan</p>
                                                <p class="mt-1 text-xs font-medium leading-5 text-slate-500">Baca riwayat belajar sebelum mencatat materi, catatan, dan target.</p>
                                            </div>
                                            <div class="rounded-2xl bg-slate-50 p-3">
                                                <p class="text-xs font-black text-emerald-700">3. Selesai</p>
                                                <p class="mt-1 text-xs font-medium leading-5 text-slate-500">Tutup Focus Mode setelah seluruh peserta selesai dibina.</p>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="grid min-w-0 gap-2 lg:w-52">
                                        <x-button
                                            type="button"
                                            data-focus-start
                                            data-focus-group="{{ $schedule['group'] }}"
                                            data-focus-time="{{ $schedule['time'] }}"
                                            data-focus-topic="{{ $schedule['topic'] }}"
                                            data-focus-absensi-url="{{ $focusAbsensiUrl }}"
                                            data-focus-pembinaan-url="{{ $focusPembinaanUrl }}"
                                            data-focus-next-url="{{ $focusAbsensiUrl }}"
                                        >
                                            <i data-lucide="clipboard-check" class="h-4 w-4"></i>
                                            Mulai Pertemuan
                                        </x-button>
                                    </div>
                                </div>
                            </article>
                        @endforeach
                    </div>
                @endif
            </x-card>

            <x-card>
                <div class="flex items-start gap-3">
                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-emerald-100 text-emerald-700">
                        <i data-lucide="sparkles" class="h-5 w-5"></i>
                    </div>
                    <div class="min-w-0">
                        <h2 class="text-lg font-black text-slate-950">Tentang Halaman Ini</h2>
                        <p class="mt-2 text-sm font-medium leading-6 text-slate-600">Dashboard guru difokuskan untuk satu pekerjaan utama: menjalankan pertemuan halaqoh hari ini tanpa perlu membuka banyak menu.</p>
                    </div>
                </div>
                <div class="mt-5 grid gap-3">
                    <div class="rounded-2xl border border-emerald-100 bg-emerald-50/70 p-3">
                        <p class="text-xs font-black uppercase text-emerald-700">Tips</p>
                        <p class="mt-1 text-sm font-semibold leading-6 text-emerald-950">Mulai dari tombol Mulai Pertemuan agar header masuk Focus Mode sampai sesi selesai.</p>
                    </div>
                    <div class="rounded-2xl border border-amber-100 bg-amber-50/70 p-3">
                        <p class="text-xs font-black uppercase text-amber-700">Riwayat Aman</p>
                        <p class="mt-1 text-sm font-semibold leading-6 text-amber-950">Timeline peserta tetap menjadi riwayat permanen dan dapat dilihat selama peserta diassign kepada guru.</p>
                    </div>
                </div>
            </x-card>
        </section>
    @endif

    <div class="grid min-w-0 gap-4 min-[420px]:grid-cols-2 xl:grid-cols-4">
        @foreach ($stats as $stat)
            @php
                $statLabel = $stat['label'] === 'Jurnal Saya' ? 'Pembinaan Saya' : $stat['label'];
                $statDescription = $stat['description'] === 'Catatan pembinaan' ? 'Catatan pembinaan peserta' : $stat['description'];
            @endphp
            <x-stat-card
                :label="$statLabel"
                :value="$stat['value']"
                :description="$statDescription"
                :icon="$stat['icon']"
            />
        @endforeach
    </div>

    <div class="mt-6 grid min-w-0 gap-6 xl:grid-cols-[minmax(0,1.35fr)_minmax(0,0.65fr)]">
        <x-card>
            <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <div class="inline-flex items-center gap-2 rounded-full bg-emerald-50 px-3 py-1 text-xs font-bold text-emerald-700 ring-1 ring-emerald-600/10">
                        <i data-lucide="calendar-days" class="h-3.5 w-3.5"></i>
                        Jadwal
                    </div>
                    <h2 class="mt-3 text-xl font-black text-slate-950">Jadwal Hari Ini</h2>
                    <p class="mt-1 text-sm font-medium text-slate-500">{{ now()->translatedFormat('l, d F Y') }}</p>
                </div>
                <x-badge variant="gold">Halaqoh</x-badge>
            </div>

            @if ($todaySchedules->isEmpty())
                <x-empty-state
                    title="Belum ada jadwal"
                    description="Tidak ada pertemuan terjadwal hari ini."
                    icon="calendar-days"
                />
            @else
                <div class="space-y-3">
                    @foreach ($todaySchedules as $schedule)
                        <div class="group min-w-0 rounded-3xl border border-slate-200 bg-gradient-to-br from-white to-emerald-50/50 p-3.5 shadow-sm transition hover:-translate-y-0.5 hover:shadow-lg hover:shadow-emerald-900/10 sm:p-4">
                            <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                                <div class="flex min-w-0 gap-3">
                                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-emerald-100 text-emerald-700">
                                        <i data-lucide="book-open-check" class="h-5 w-5"></i>
                                    </div>
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-black text-slate-950">{{ $schedule['group'] }}</p>
                                        <p class="mt-1 text-xs font-medium text-slate-500">{{ $schedule['teacher'] }}</p>
                                    </div>
                                </div>
                                <x-badge variant="success">{{ $schedule['time'] }}</x-badge>
                            </div>
                            <p class="mt-4 break-words text-sm font-bold text-slate-700">{{ $schedule['topic'] }}</p>
                            @if ($schedule['location'])
                                <p class="mt-2 inline-flex items-center gap-1.5 text-xs font-medium text-slate-500">
                                    <i data-lucide="map-pin" class="h-3.5 w-3.5 text-amber-500"></i>
                                    {{ $schedule['location'] }}
                                </p>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </x-card>

        <div class="grid gap-6">
            <x-card>
                <div class="mb-5">
                    <div class="inline-flex items-center gap-2 rounded-full bg-sky-50 px-3 py-1 text-xs font-bold text-sky-700 ring-1 ring-sky-600/10">
                        <i data-lucide="activity" class="h-3.5 w-3.5"></i>
                        Aktivitas
                    </div>
                    <h2 class="mt-3 text-xl font-black text-slate-950">Aktivitas Terbaru</h2>
                    <p class="mt-1 text-sm font-medium text-slate-500">Riwayat operasional SIMAQ V1 Halaqoh.</p>
                </div>

                @if ($recentActivities->isEmpty())
                    <x-empty-state
                        title="Belum ada aktivitas"
                        description="Aktivitas akan tampil setelah absensi atau jurnal digunakan."
                        icon="history"
                    />
                @else
                    <div class="space-y-3">
                        @foreach ($recentActivities as $activity)
                            @php
                                $activityType = $activity['type'] === 'Jurnal' ? 'Pembinaan' : $activity['type'];
                            @endphp
                            <div class="flex min-w-0 gap-3 rounded-3xl border border-slate-200 bg-white p-3.5 shadow-sm transition hover:bg-emerald-50/40 sm:p-4">
                                <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-emerald-500 to-teal-600 text-white shadow-lg shadow-emerald-700/15">
                                    <i data-lucide="{{ $activity['icon'] }}" class="h-5 w-5"></i>
                                </div>
                                <div class="min-w-0">
                                    <p class="text-xs font-black uppercase text-emerald-700">{{ $activityType }}</p>
                                    <p class="mt-1 break-words text-sm font-black text-slate-950">{{ $activity['title'] }}</p>
                                    <p class="mt-1 break-words text-xs font-medium text-slate-500">{{ $activity['meta'] }}</p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-card>

            <x-card>
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h2 class="text-lg font-black text-slate-950">Progress Pembinaan</h2>
                        <p class="mt-1 text-sm font-medium text-slate-500">Visual ringkas untuk menjaga ritme harian.</p>
                    </div>
                    <div class="flex h-11 w-11 items-center justify-center rounded-2xl bg-purple-50 text-purple-700">
                        <i data-lucide="chart-no-axes-combined" class="h-5 w-5"></i>
                    </div>
                </div>

                <div class="mt-5 space-y-4">
                    <div>
                        <div class="flex justify-between text-xs font-bold text-slate-600">
                            <span>Absensi</span>
                            <span>78%</span>
                        </div>
                        <div class="mt-2 h-3 rounded-full bg-slate-100">
                            <div class="h-3 rounded-full bg-gradient-to-r from-emerald-500 to-teal-500" style="width: 78%"></div>
                        </div>
                    </div>
                    <div>
                        <div class="flex justify-between text-xs font-bold text-slate-600">
                            <span>Pembinaan</span>
                            <span>64%</span>
                        </div>
                        <div class="mt-2 h-3 rounded-full bg-slate-100">
                            <div class="h-3 rounded-full bg-gradient-to-r from-amber-400 to-orange-500" style="width: 64%"></div>
                        </div>
                    </div>
                    <div>
                        <div class="flex justify-between text-xs font-bold text-slate-600">
                            <span>Timeline</span>
                            <span>91%</span>
                        </div>
                        <div class="mt-2 h-3 rounded-full bg-slate-100">
                            <div class="h-3 rounded-full bg-gradient-to-r from-sky-500 to-blue-600" style="width: 91%"></div>
                        </div>
                    </div>
                </div>
            </x-card>
        </div>
    </div>

    <div class="mt-6 grid min-w-0 gap-6 lg:grid-cols-2">
        <x-card>
            <div class="flex gap-4">
                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-amber-100 text-amber-700">
                    <i data-lucide="quote" class="h-6 w-6"></i>
                </div>
                <div>
                    <h2 class="text-lg font-black text-slate-950">Pengingat Hari Ini</h2>
                    <p class="mt-2 text-sm font-medium leading-6 text-slate-600">Sebaik-baik kalian adalah yang belajar Al-Qur'an dan mengajarkannya.</p>
                    <p class="mt-3 text-xs font-bold uppercase text-emerald-700">Motivasi Pembinaan</p>
                </div>
            </div>
        </x-card>

        <x-card>
            <div class="grid gap-4 sm:grid-cols-[auto_minmax(0,1fr)] sm:items-center">
                <div class="flex h-16 w-16 items-center justify-center rounded-3xl bg-gradient-to-br from-emerald-500 to-teal-600 text-white shadow-xl shadow-emerald-700/20">
                    <i data-lucide="sparkles" class="h-7 w-7"></i>
                </div>
                <div>
                    <h2 class="text-lg font-black text-slate-950">Ruang kerja yang rapi</h2>
                    <p class="mt-2 text-sm font-medium leading-6 text-slate-600">Dashboard ini disiapkan untuk membantu guru dan admin mengambil tindakan cepat tanpa kehilangan konteks pembinaan.</p>
                </div>
            </div>
        </x-card>
    </div>
@endsection
