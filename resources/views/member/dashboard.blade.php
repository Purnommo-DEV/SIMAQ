@extends('layouts.app')

@section('title', 'Beranda User - HAQU')
@section('page-title', 'Beranda Saya')

@section('content')
    <section class="relative mb-6 overflow-hidden rounded-3xl bg-gradient-to-br from-emerald-700 via-teal-700 to-slate-950 p-5 text-white shadow-2xl shadow-emerald-900/20 sm:p-7">
        <div class="simaq-pattern pointer-events-none absolute inset-0 opacity-25"></div>
        <div class="relative grid min-w-0 gap-6 lg:grid-cols-[minmax(0,1fr)_320px] lg:items-center">
            <div class="min-w-0">
                <span class="inline-flex min-h-8 items-center gap-2 rounded-full bg-white/10 px-3 text-xs font-bold text-emerald-50 ring-1 ring-white/15">
                    <i data-lucide="book-heart" class="h-4 w-4 text-amber-200"></i>
                    Ruang Belajar Saya
                </span>
                <h1 class="mt-4 break-words text-2xl font-black leading-tight sm:text-4xl">Assalamu'alaikum, {{ $user->name }}</h1>
                <p class="mt-3 max-w-2xl text-sm font-medium leading-6 text-emerald-50/80">Pantau halaqoh, jadwal pertemuan, dan seluruh perjalanan belajar Al-Qur'an Anda dalam satu ruang pribadi.</p>
            </div>

            <div class="grid min-w-0 grid-cols-2 gap-3">
                <div class="rounded-2xl border border-white/10 bg-white/10 p-4">
                    <p class="text-xs font-bold text-emerald-50/70">Halaqoh Aktif</p>
                    <p class="mt-2 text-2xl font-black">{{ $memberships->count() }}</p>
                </div>
                <div class="rounded-2xl border border-white/10 bg-white/10 p-4">
                    <p class="text-xs font-bold text-emerald-50/70">Catatan Belajar</p>
                    <p class="mt-2 text-2xl font-black">{{ $historyCount }}</p>
                </div>
            </div>
        </div>
    </section>

    <section class="grid min-w-0 gap-6 xl:grid-cols-[minmax(0,1.05fr)_minmax(0,0.95fr)]">
        <x-card>
            <div class="flex min-w-0 items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-xs font-black uppercase text-emerald-700">Halaqoh Saya</p>
                    <h2 class="mt-2 text-xl font-black text-slate-950">Halaqoh & Guru</h2>
                </div>
                <a href="{{ route('member.halaqoh') }}" class="inline-flex min-h-11 shrink-0 items-center gap-2 text-sm font-bold text-emerald-700 hover:text-emerald-900">
                    Lihat
                    <i data-lucide="arrow-right" class="h-4 w-4"></i>
                </a>
            </div>

            @if ($memberships->isEmpty())
                <div class="mt-5">
                    <x-empty-state title="Belum terhubung ke halaqoh" description="Informasi halaqoh akan muncul setelah administrator menambahkan keanggotaan Anda." icon="book-open-check" />
                </div>
            @else
                <div class="mt-5 grid gap-3">
                    @foreach ($memberships as $membership)
                        <article class="min-w-0 border-l-4 border-emerald-500 bg-emerald-50/60 p-4">
                            <h3 class="break-words text-base font-black text-slate-950">{{ $membership->group?->name ?? '-' }}</h3>
                            <div class="mt-3 grid min-w-0 gap-3 min-[420px]:grid-cols-2">
                                <div class="flex min-w-0 items-center gap-2 text-sm font-semibold text-slate-600">
                                    <i data-lucide="graduation-cap" class="h-4 w-4 shrink-0 text-emerald-600"></i>
                                    <span class="break-words">{{ $membership->group?->teacherLabel() ?? '-' }}</span>
                                </div>
                                <div class="flex min-w-0 items-center gap-2 text-sm font-semibold text-slate-600">
                                    <i data-lucide="clock-3" class="h-4 w-4 shrink-0 text-amber-600"></i>
                                    <span>{{ $membership->group?->day?->label() ?? '-' }}, {{ $membership->group?->start_time?->format('H:i') ?? '-' }}</span>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </x-card>

        <x-card>
            <div class="flex min-w-0 items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-xs font-black uppercase text-amber-700">Hari Ini</p>
                    <h2 class="mt-2 text-xl font-black text-slate-950">Jadwal Pertemuan</h2>
                </div>
                <a href="{{ route('member.schedules') }}" class="inline-flex min-h-11 shrink-0 items-center gap-2 text-sm font-bold text-emerald-700 hover:text-emerald-900">
                    Semua
                    <i data-lucide="arrow-right" class="h-4 w-4"></i>
                </a>
            </div>

            @if ($todaySchedules->isEmpty())
                <div class="mt-5">
                    <x-empty-state title="Tidak ada jadwal hari ini" description="Anda dapat melihat seluruh jadwal halaqoh melalui menu Jadwal Saya." icon="calendar-days" />
                </div>
            @else
                <div class="mt-5 grid gap-3">
                    @foreach ($todaySchedules as $schedule)
                        <article class="min-w-0 border-l-4 border-amber-400 bg-amber-50/60 p-4">
                            <div class="flex min-w-0 flex-col gap-2 min-[420px]:flex-row min-[420px]:items-start min-[420px]:justify-between">
                                <div class="min-w-0">
                                    <h3 class="break-words font-black text-slate-950">{{ $schedule->group?->name ?? '-' }}</h3>
                                    <p class="mt-1 break-words text-sm font-semibold text-slate-600">{{ $schedule->isRecurring() ? 'Jadwal mingguan hari ini' : ($schedule->topic ?: 'Pertemuan Halaqoh') }}</p>
                                </div>
                                <x-badge variant="gold">{{ $schedule->meeting_time ?: ($schedule->start_time?->format('H:i') ?? '-') }}</x-badge>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </x-card>
    </section>

    <section class="mt-6 grid min-w-0 gap-6 xl:grid-cols-[minmax(0,1.25fr)_minmax(0,0.75fr)]">
        <x-card>
            <div class="flex min-w-0 items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-xs font-black uppercase text-emerald-700">Perjalanan Belajar</p>
                    <h2 class="mt-2 text-xl font-black text-slate-950">Riwayat Terbaru</h2>
                </div>
                <a href="{{ route('member.history') }}" class="inline-flex min-h-11 shrink-0 items-center gap-2 text-sm font-bold text-emerald-700 hover:text-emerald-900">
                    Semua
                    <i data-lucide="arrow-right" class="h-4 w-4"></i>
                </a>
            </div>

            @if ($recentHistory->isEmpty())
                <div class="mt-5">
                    <x-empty-state title="Belum ada catatan belajar" description="Catatan dari guru akan tersimpan permanen dan tampil di halaman ini." icon="notebook-pen" />
                </div>
            @else
                <div class="mt-5 divide-y divide-slate-100">
                    @foreach ($recentHistory as $journal)
                        <article class="py-4 first:pt-0 last:pb-0">
                            <p class="text-xs font-bold text-emerald-700">{{ $journal->journal_date?->translatedFormat('l, d F Y') ?? '-' }}</p>
                            <h3 class="mt-2 break-words font-black text-slate-950">{{ $journal->topic }}</h3>
                            <p class="mt-2 break-words text-sm font-medium leading-6 text-slate-600">{{ $journal->note ?: 'Tidak ada catatan tambahan.' }}</p>
                            <p class="mt-2 text-xs font-semibold text-slate-500">Guru: {{ $journal->teacherLabel() }}</p>
                        </article>
                    @endforeach
                </div>
            @endif
        </x-card>

        <x-card>
            <p class="text-xs font-black uppercase text-slate-500">Akses Cepat</p>
            <div class="mt-4 grid gap-3">
                @foreach ([
                    ['label' => 'Halaqoh Saya', 'description' => 'Lihat guru dan waktu belajar', 'route' => 'member.halaqoh', 'icon' => 'book-open-check'],
                    ['label' => 'Jadwal Saya', 'description' => 'Lihat seluruh pertemuan', 'route' => 'member.schedules', 'icon' => 'calendar-days'],
                    ['label' => 'Riwayat Belajar', 'description' => 'Baca seluruh catatan guru', 'route' => 'member.history', 'icon' => 'history'],
                ] as $item)
                    <a href="{{ route($item['route']) }}" class="flex min-h-16 min-w-0 items-center gap-3 border border-slate-200 bg-white p-3 transition hover:border-emerald-300 hover:bg-emerald-50/50 focus:outline-none focus:ring-2 focus:ring-emerald-500">
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg bg-emerald-100 text-emerald-700">
                            <i data-lucide="{{ $item['icon'] }}" class="h-5 w-5"></i>
                        </span>
                        <span class="min-w-0">
                            <span class="block break-words text-sm font-black text-slate-950">{{ $item['label'] }}</span>
                            <span class="mt-1 block break-words text-xs font-medium text-slate-500">{{ $item['description'] }}</span>
                        </span>
                    </a>
                @endforeach
            </div>
        </x-card>
    </section>

    <x-islamic-quote-card class="mt-6" :quote="$dailyQuote" />
@endsection
