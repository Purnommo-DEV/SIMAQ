@extends('layouts.app')

@section('title', 'Jadwal Saya - HAQU')
@section('page-title', 'Jadwal Saya')

@section('content')
    <x-page-header title="Jadwal Saya" subtitle="Seluruh jadwal pertemuan dari halaqoh aktif Anda." />

    @if ($schedules->isEmpty())
        <x-card>
            <x-empty-state title="Belum ada jadwal" description="Jadwal akan muncul setelah administrator menjadwalkan pertemuan halaqoh." icon="calendar-days" />
        </x-card>
    @else
        <div class="grid min-w-0 gap-4 lg:grid-cols-2">
            @foreach ($schedules as $schedule)
                @php
                    $isRecurring = $schedule->isRecurring();
                    $isToday = $isRecurring
                        ? $schedule->occursOn(today())
                        : ($schedule->schedule_date?->isToday() ?? false);
                    $timeLabel = $schedule->meeting_time
                        ?: (($schedule->start_time?->format('H:i') ?? '-').' - '.($schedule->end_time?->format('H:i') ?? '-'));
                @endphp
                <article @class([
                    'min-w-0 border-l-4 bg-white p-4 shadow-sm ring-1 sm:p-5',
                    'border-amber-400 ring-amber-200 shadow-amber-900/8' => $isToday,
                    'border-emerald-500 ring-slate-200' => ! $isToday,
                ])>
                    <div class="flex min-w-0 flex-col gap-3 min-[420px]:flex-row min-[420px]:items-start min-[420px]:justify-between">
                        <div class="min-w-0">
                            <div class="flex min-w-0 flex-wrap items-center gap-2">
                                <p class="text-xs font-black uppercase text-emerald-700">{{ $schedule->group?->name ?? '-' }}</p>
                                @if ($isToday)
                                    <x-badge variant="gold">Hari Ini</x-badge>
                                @endif
                            </div>
                            <h2 class="mt-2 break-words text-lg font-black text-slate-950">{{ $isRecurring ? 'Jadwal Mingguan' : ($schedule->topic ?: 'Pertemuan Halaqoh') }}</h2>
                        </div>
                        <span class="inline-flex min-h-9 shrink-0 items-center rounded-full bg-emerald-50 px-3 text-xs font-black text-emerald-800 ring-1 ring-emerald-600/15">
                            {{ $timeLabel }}
                        </span>
                    </div>

                    <dl class="mt-5 grid min-w-0 gap-3 text-sm sm:grid-cols-2">
                        <div class="flex min-w-0 items-start gap-2">
                            <i data-lucide="calendar-days" class="mt-0.5 h-4 w-4 shrink-0 text-emerald-600"></i>
                            <div class="min-w-0">
                                <dt class="text-xs font-bold text-slate-500">{{ $isRecurring ? 'Hari Pertemuan' : 'Tanggal' }}</dt>
                                <dd class="mt-1 break-words font-black text-slate-900">
                                    {{ $isRecurring ? (implode(' • ', $schedule->meetingDayLabels()) ?: '-') : ($schedule->schedule_date?->translatedFormat('l, d F Y') ?? '-') }}
                                </dd>
                            </div>
                        </div>
                        <div class="flex min-w-0 items-start gap-2">
                            <i data-lucide="map-pin" class="mt-0.5 h-4 w-4 shrink-0 text-amber-600"></i>
                            <div class="min-w-0">
                                <dt class="text-xs font-bold text-slate-500">Lokasi</dt>
                                <dd class="mt-1 break-words font-black text-slate-900">{{ $schedule->location ?: $schedule->group?->location ?: '-' }}</dd>
                            </div>
                        </div>
                    </dl>
                </article>
            @endforeach
        </div>
    @endif
@endsection
