@extends('layouts.public')

@section('title', 'Jadwal Halaqah - HAQU')

@section('content')
    <section class="border-b border-emerald-100 bg-emerald-50 py-12 sm:py-16">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <p class="text-sm font-extrabold uppercase text-emerald-700">Jadwal Publik</p>
            <h1 class="mt-3 text-3xl font-extrabold text-slate-950 sm:text-4xl">Jadwal Halaqah</h1>
            <p class="mt-4 max-w-2xl text-base leading-7 text-slate-600">Pertemuan aktif hari ini dan yang akan datang, dikelompokkan berdasarkan guru pengampu.</p>
        </div>
    </section>

    <section class="py-12 sm:py-16">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            @if ($scheduleGroups->isEmpty())
                <div class="border-y border-slate-200 py-14 text-center">
                    <i data-lucide="calendar-x" class="mx-auto h-9 w-9 text-emerald-700"></i>
                    <h2 class="mt-4 text-lg font-extrabold text-slate-950">Belum ada jadwal mendatang</h2>
                    <p class="mt-2 text-sm text-slate-600">Direktori halaqah tetap dapat dilihat untuk jadwal rutinnya.</p>
                </div>
            @else
                <div class="space-y-12">
                    @foreach ($scheduleGroups as $teacher => $schedules)
                        <section aria-labelledby="schedule-teacher-{{ $loop->index }}">
                            <div class="flex items-center gap-3 border-b border-slate-200 pb-4">
                                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-100 text-emerald-800">
                                    <i data-lucide="graduation-cap" class="h-5 w-5"></i>
                                </div>
                                <div>
                                    <p class="text-xs font-bold uppercase text-slate-500">Guru</p>
                                    <h2 id="schedule-teacher-{{ $loop->index }}" class="text-lg font-extrabold text-slate-950">{{ $teacher }}</h2>
                                </div>
                            </div>

                            <div class="mt-5 grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                                @foreach ($schedules as $schedule)
                                    <article class="min-w-0 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                                        <p class="text-xs font-extrabold text-emerald-700">{{ $schedule['date'] }}</p>
                                        <h3 class="mt-2 break-words text-lg font-extrabold text-slate-950">{{ $schedule['group'] }}</h3>
                                        <dl class="mt-5 space-y-3 text-sm">
                                            <div class="flex gap-3">
                                                <dt class="text-emerald-700"><i data-lucide="clock-3" class="h-4 w-4"></i><span class="sr-only">Waktu</span></dt>
                                                <dd class="font-semibold text-slate-700">{{ $schedule['time'] }}</dd>
                                            </div>
                                            <div class="flex gap-3">
                                                <dt class="text-emerald-700"><i data-lucide="map-pin" class="h-4 w-4"></i><span class="sr-only">Lokasi</span></dt>
                                                <dd class="min-w-0 break-words font-semibold text-slate-700">{{ $schedule['location'] ?: 'Masjid Ummuh' }}</dd>
                                            </div>
                                            <div class="flex gap-3">
                                                <dt class="text-emerald-700"><i data-lucide="circle" class="h-4 w-4"></i><span class="sr-only">Status</span></dt>
                                                <dd class="font-extrabold text-emerald-700">{{ $schedule['status'] }}</dd>
                                            </div>
                                        </dl>
                                    </article>
                                @endforeach
                            </div>
                        </section>
                    @endforeach
                </div>
            @endif

            <div class="mt-12 flex flex-col gap-3 border-t border-slate-200 pt-8 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-sm font-semibold text-slate-600">Temukan jadwal yang sesuai, lalu daftarkan diri Anda secara online.</p>
                <a href="{{ route('public.registration') }}" data-public-link class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-4 text-sm font-extrabold text-emerald-800 hover:bg-emerald-100">
                    <i data-lucide="user-plus" class="h-4 w-4"></i>
                    Daftar Halaqah
                </a>
            </div>
        </div>
    </section>
@endsection
