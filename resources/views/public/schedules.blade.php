@extends('layouts.public')

@section('title', 'Jadwal Halaqoh - HAQU')

@section('content')
    <section class="border-b border-emerald-100 bg-emerald-50 py-12 sm:py-16">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <p class="text-sm font-black uppercase tracking-[0.14em] text-emerald-700">Jadwal Publik</p>
            <h1 class="mt-3 text-3xl font-black text-emerald-950 sm:text-5xl">Jadwal Halaqoh</h1>
            <p class="mt-4 max-w-2xl text-base font-medium leading-7 text-slate-600">Semua halaqoh aktif, hari pertemuan, guru, dan waktu belajar dalam satu daftar.</p>
        </div>
    </section>

    <section class="py-12 sm:py-16">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            @if ($halaqohSchedules->isEmpty())
                <div class="border-y border-dashed border-emerald-200 py-14 text-center">
                    <i data-lucide="calendar-x" class="mx-auto h-9 w-9 text-emerald-700"></i>
                    <h2 class="mt-4 text-lg font-black text-slate-950">Belum ada halaqoh aktif</h2>
                    <p class="mt-2 text-sm font-semibold text-slate-600">Jadwal akan tampil setelah halaqoh tersedia.</p>
                </div>
            @else
                <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                    @foreach ($halaqohSchedules as $schedule)
                        <article class="min-w-0 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                            <div class="flex items-start justify-between gap-3">
                                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-emerald-100 text-emerald-800">
                                    <i data-lucide="book-open-check" class="h-5 w-5"></i>
                                </span>
                                <span class="inline-flex min-h-8 items-center gap-1.5 rounded-full bg-emerald-50 px-3 text-xs font-black text-emerald-800">
                                    <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                                    {{ $schedule['status'] }}
                                </span>
                            </div>
                            <h2 class="mt-5 break-words text-xl font-black text-slate-950">{{ $schedule['group_name'] }}</h2>
                            <div class="mt-5 space-y-4 text-sm">
                                <div class="flex min-w-0 gap-3">
                                    <i data-lucide="graduation-cap" class="mt-0.5 h-4 w-4 shrink-0 text-emerald-700"></i>
                                    <div class="min-w-0">
                                        <p class="text-xs font-bold text-slate-500">Guru</p>
                                        <p class="mt-1 break-words font-black text-slate-800">{{ $schedule['teacher_name'] }}</p>
                                    </div>
                                </div>
                                <div class="flex min-w-0 gap-3">
                                    <i data-lucide="calendar-days" class="mt-0.5 h-4 w-4 shrink-0 text-emerald-700"></i>
                                    <div class="min-w-0">
                                        <p class="text-xs font-bold text-slate-500">Hari Pertemuan</p>
                                        <p class="mt-1 break-words font-black text-slate-800">{{ implode(' • ', $schedule['meeting_days']) }}</p>
                                    </div>
                                </div>
                                <div class="flex min-w-0 gap-3">
                                    <i data-lucide="clock-3" class="mt-0.5 h-4 w-4 shrink-0 text-emerald-700"></i>
                                    <div class="min-w-0">
                                        <p class="text-xs font-bold text-slate-500">Waktu</p>
                                        <p class="mt-1 break-words font-black text-slate-800">{{ $schedule['meeting_time'] }}</p>
                                    </div>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif

            <div class="mt-10 flex flex-col gap-3 border-t border-slate-200 pt-8 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-sm font-semibold text-slate-600">Sudah menemukan jadwal yang sesuai?</p>
                <a href="{{ route('public.registration') }}" data-public-link class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-emerald-700 px-4 text-sm font-black text-white hover:bg-emerald-800 focus:outline-none focus:ring-4 focus:ring-emerald-600/20">
                    <i data-lucide="user-plus" class="h-4 w-4"></i>
                    Daftar Sekarang
                </a>
            </div>
        </div>
    </section>
@endsection
