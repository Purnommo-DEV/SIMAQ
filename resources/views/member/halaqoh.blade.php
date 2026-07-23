@extends('layouts.app')

@section('title', 'Halaqoh Saya - HAQU')
@section('page-title', 'Halaqoh Saya')

@section('content')
    <x-page-header title="Halaqoh Saya" subtitle="Informasi halaqoh aktif, guru, waktu pertemuan, dan lokasi belajar Anda." />

    @if ($memberships->isEmpty())
        <x-card>
            <x-empty-state title="Belum terhubung ke halaqoh" description="Silakan hubungi administrator apabila keanggotaan Anda belum tampil." icon="book-open-check" />
        </x-card>
    @else
        <div class="grid min-w-0 gap-4 lg:grid-cols-2">
            @foreach ($memberships as $membership)
                <x-card class="border-emerald-200/80">
                    <div class="flex min-w-0 items-start gap-3">
                        <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-lg bg-gradient-to-br from-emerald-600 to-teal-600 text-white shadow-lg shadow-emerald-700/15">
                            <i data-lucide="book-open-check" class="h-6 w-6"></i>
                        </span>
                        <div class="min-w-0">
                            <p class="text-xs font-black uppercase text-emerald-700">Halaqoh Aktif</p>
                            <h2 class="mt-1 break-words text-xl font-black text-slate-950">{{ $membership->group?->name ?? '-' }}</h2>
                        </div>
                    </div>

                    <dl class="mt-6 grid min-w-0 gap-4 sm:grid-cols-2">
                        <div>
                            <dt class="flex items-center gap-2 text-xs font-bold text-slate-500"><i data-lucide="graduation-cap" class="h-4 w-4 text-emerald-600"></i> Guru</dt>
                            <dd class="mt-2 break-words text-sm font-black text-slate-900">{{ $membership->group?->teacherLabel() ?? '-' }}</dd>
                        </div>
                        <div>
                            <dt class="flex items-center gap-2 text-xs font-bold text-slate-500"><i data-lucide="calendar-days" class="h-4 w-4 text-emerald-600"></i> Hari</dt>
                            <dd class="mt-2 text-sm font-black text-slate-900">{{ $membership->group?->day?->label() ?? '-' }}</dd>
                        </div>
                        <div>
                            <dt class="flex items-center gap-2 text-xs font-bold text-slate-500"><i data-lucide="clock-3" class="h-4 w-4 text-amber-600"></i> Waktu</dt>
                            <dd class="mt-2 text-sm font-black text-slate-900">{{ $membership->group?->start_time?->format('H:i') ?? '-' }} - {{ $membership->group?->end_time?->format('H:i') ?? '-' }}</dd>
                        </div>
                        <div>
                            <dt class="flex items-center gap-2 text-xs font-bold text-slate-500"><i data-lucide="map-pin" class="h-4 w-4 text-amber-600"></i> Lokasi</dt>
                            <dd class="mt-2 break-words text-sm font-black text-slate-900">{{ $membership->group?->location ?: '-' }}</dd>
                        </div>
                    </dl>
                </x-card>
            @endforeach
        </div>
    @endif
@endsection
