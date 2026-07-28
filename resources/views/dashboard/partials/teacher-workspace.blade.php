@php
    $focusLearningNotesUrl = $user->can('viewAny', \App\Models\LearningJournal::class)
        ? route('jurnal-pembinaan.index')
        : '#';
@endphp

<section class="min-w-0 space-y-6">
    <header class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-emerald-800 via-emerald-700 to-teal-800 p-5 text-white shadow-2xl shadow-emerald-950/20 sm:rounded-[2rem] sm:p-8">
        <div class="simaq-pattern pointer-events-none absolute inset-0 opacity-15"></div>
        <div class="relative min-w-0">
            <p class="inline-flex min-h-8 items-center gap-2 rounded-full bg-white/10 px-3 text-xs font-black text-emerald-50 ring-1 ring-white/15">
                <i data-lucide="moon-star" class="h-4 w-4 text-amber-200"></i>
                Bismillah
            </p>
            <h1 class="mt-4 break-words text-2xl font-black leading-tight sm:text-4xl">
                Assalamu'alaikum, {{ $user->name }}
            </h1>
            <p class="mt-3 break-words text-sm font-semibold leading-6 text-emerald-50/80">
                Semoga Allah memudahkan setiap langkah pembelajaran hari ini.
            </p>
            <p class="mt-4 inline-flex min-h-8 items-center gap-2 rounded-full bg-white/10 px-3 text-xs font-bold text-emerald-50/90 ring-1 ring-white/10">
                <i data-lucide="calendar-days" class="h-3.5 w-3.5 text-amber-200"></i>
                {{ today()->locale('id')->translatedFormat('l, d F Y') }}
            </p>
        </div>
    </header>

    <section class="min-w-0">
        <div class="mb-4 flex min-w-0 flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
            <div class="min-w-0">
                <p class="text-xs font-black uppercase tracking-wide text-emerald-700">Agenda Guru</p>
                <h2 class="mt-1 break-words text-xl font-black text-slate-950 sm:text-2xl">Pertemuan Hari Ini</h2>
            </div>
            <p class="text-sm font-semibold text-slate-500">{{ $todaySchedules->count() }} pertemuan</p>
        </div>

        @if ($todaySchedules->isEmpty())
            <x-card class="border-dashed border-emerald-200 bg-emerald-50/50">
                <x-empty-state
                    title="Belum ada pertemuan hari ini"
                    description="Jadwal halaqoh yang ditugaskan kepada Anda akan tampil di sini saat tersedia."
                    icon="calendar-off"
                />
            </x-card>
        @else
            <div class="grid min-w-0 gap-4 xl:grid-cols-2">
                @foreach ($todaySchedules as $schedule)
                    @php
                        $isCompleted = $schedule['status'] === 'completed';
                        $statusClass = match ($schedule['status']) {
                            'completed' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/15',
                            'in_progress' => 'bg-amber-50 text-amber-700 ring-amber-600/15',
                            default => 'bg-slate-100 text-slate-700 ring-slate-600/15',
                        };
                    @endphp

                    <article class="min-w-0 overflow-hidden rounded-3xl border border-slate-200 bg-white p-4 shadow-lg shadow-slate-950/5 transition hover:-translate-y-0.5 hover:shadow-xl sm:p-5">
                        <div class="flex min-w-0 items-start justify-between gap-3">
                            <div class="flex min-w-0 gap-3">
                                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-emerald-600 to-teal-600 text-white shadow-lg shadow-emerald-700/20">
                                    <i data-lucide="book-open-check" class="h-5 w-5"></i>
                                </span>
                                <div class="min-w-0">
                                    <h3 class="break-words text-base font-black text-slate-950 sm:text-lg">{{ $schedule['group'] }}</h3>
                                    <p class="mt-1 break-words text-xs font-semibold text-slate-500">{{ $schedule['teacher'] }}</p>
                                </div>
                            </div>
                            <span class="inline-flex min-h-8 w-fit shrink-0 items-center rounded-full px-2.5 text-[11px] font-black ring-1 {{ $statusClass }}">
                                {{ $schedule['status_label'] }}
                            </span>
                        </div>

                        <dl class="mt-5 grid min-w-0 gap-3 sm:grid-cols-2">
                            <div class="min-w-0 rounded-2xl bg-emerald-50/70 p-3">
                                <dt class="flex items-center gap-1.5 text-xs font-black text-emerald-700">
                                    <i data-lucide="calendar-days" class="h-3.5 w-3.5"></i>
                                    Hari
                                </dt>
                                <dd class="mt-1 break-words text-sm font-bold text-slate-900">
                                    {{ implode(' | ', $schedule['meeting_days']) ?: 'Sesuai jadwal halaqoh' }}
                                </dd>
                            </div>
                            <div class="min-w-0 rounded-2xl bg-amber-50/70 p-3">
                                <dt class="flex items-center gap-1.5 text-xs font-black text-amber-700">
                                    <i data-lucide="clock-3" class="h-3.5 w-3.5"></i>
                                    Waktu
                                </dt>
                                <dd class="mt-1 break-words text-sm font-bold text-slate-900">{{ $schedule['time'] }}</dd>
                            </div>
                        </dl>

                        <p class="mt-4 break-words text-sm font-semibold leading-6 text-slate-700">{{ $schedule['topic'] }}</p>

                        <div class="mt-4 rounded-2xl border border-slate-200 bg-slate-50 p-3">
                            <div class="flex items-center justify-between gap-3">
                                <p class="text-xs font-black text-slate-700">Progress Pertemuan</p>
                                <p class="text-sm font-black text-emerald-700">{{ $schedule['progress_percent'] }}%</p>
                            </div>
                            <div class="mt-2 h-2.5 overflow-hidden rounded-full bg-slate-200">
                                <div class="h-full rounded-full bg-gradient-to-r from-emerald-600 to-teal-500 transition-all duration-300" style="width: {{ $schedule['progress_percent'] }}%"></div>
                            </div>
                            <div class="mt-3 grid grid-cols-3 gap-2 text-center">
                                <div>
                                    <p class="text-lg font-black text-slate-950">{{ $schedule['total_members'] }}</p>
                                    <p class="text-[11px] font-bold text-slate-500">Total</p>
                                </div>
                                <div>
                                    <p class="text-lg font-black text-emerald-700">{{ $schedule['completed_members'] }}</p>
                                    <p class="text-[11px] font-bold text-slate-500">Selesai</p>
                                </div>
                                <div>
                                    <p class="text-lg font-black text-amber-600">{{ $schedule['remaining_members'] }}</p>
                                    <p class="text-[11px] font-bold text-slate-500">Tersisa</p>
                                </div>
                            </div>
                        </div>

                        @if ($isCompleted)
                            <a href="{{ $schedule['absensi_url'] }}" class="mt-4 inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 text-sm font-black text-emerald-800 transition hover:bg-emerald-100 focus:outline-none focus:ring-2 focus:ring-emerald-500">
                                <i data-lucide="circle-check" class="h-4 w-4"></i>
                                Pertemuan Hari Ini Telah Selesai
                            </a>
                        @else
                            <x-button
                                type="button"
                                class="mt-4 w-full"
                                data-focus-start
                                data-focus-group="{{ $schedule['group'] }}"
                                data-focus-time="{{ $schedule['time'] }}"
                                data-focus-topic="{{ $schedule['topic'] }}"
                                data-focus-start-url="{{ $schedule['start_url'] }}"
                                data-focus-absensi-url="{{ $schedule['absensi_url'] }}"
                                data-focus-learning-notes-url="{{ $focusLearningNotesUrl }}"
                                data-focus-next-url="{{ $schedule['absensi_url'] }}"
                            >
                                <i data-lucide="play" class="h-4 w-4"></i>
                                Mulai Pertemuan
                            </x-button>
                        @endif
                    </article>
                @endforeach
            </div>
        @endif
    </section>

    <x-islamic-quote-card :quote="$dailyQuote" />
</section>
