@extends('layouts.app')

@section('title', 'Timeline Peserta - SIMAQ')
@section('page-title', 'Timeline Peserta')

@section('content')
    @php
        $isTeacherWorkflow = auth()->user()?->isTeacher() ?? false;
    @endphp

    @if ($isTeacherWorkflow)
        <x-meeting-stepper active="pembinaan" />
    @endif

    <x-page-header
        title="{{ $isTeacherWorkflow ? 'Daftar Peserta' : 'Timeline Peserta' }}"
        subtitle="{{ $isTeacherWorkflow ? 'Step 2 - Pilih peserta untuk melihat Timeline Peserta dan melanjutkan catatan belajar.' : 'Lihat riwayat catatan belajar peserta dari seluruh halaqoh yang pernah tercatat.' }}"
    />

    <div class="mb-6">
        <x-card>
            <div class="flex gap-3">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-sky-100 text-sky-700">
                    <i data-lucide="clock-3" class="h-5 w-5"></i>
                </span>
                <div class="min-w-0">
                    <h2 class="text-lg font-black text-slate-950">{{ $isTeacherWorkflow ? 'Riwayat Belajar Peserta' : 'Tentang Halaman Ini' }}</h2>
                    <p class="mt-2 text-sm font-medium leading-6 text-slate-600">{{ $isTeacherWorkflow ? 'Gunakan daftar ini sebagai bagian dari workflow catatan belajar. Riwayat belajar tampil read-only dan tidak menghapus history lama.' : 'Timeline adalah riwayat permanen milik peserta. Guru dapat melihat seluruh history peserta yang memang diassign kepadanya.' }}</p>
                </div>
            </div>
        </x-card>
    </div>

    <x-card>
        <div class="mb-5 grid gap-3 sm:grid-cols-[minmax(0,1fr)_auto] sm:items-end">
            <div>
                <x-label for="timeline-peserta-search" value="Pencarian" />
                <x-input id="timeline-peserta-search" class="mt-2" type="search" placeholder="Cari nama atau nomor HP peserta" data-timeline-peserta-search />
            </div>

            <x-button type="button" variant="secondary" data-timeline-peserta-reset-filter>
                <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                Reset
            </x-button>
        </div>

        <div class="overflow-hidden">
            <table
                id="timeline-peserta-table"
                class="w-full"
                data-datatable-url="{{ route('timeline-peserta.datatable') }}"
                data-show-url-template="{{ route('timeline-peserta.show', ['participant' => '__ID__']) }}"
            >
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Nama Peserta</th>
                        <th>Gender</th>
                        <th>HP</th>
                        <th>Bergabung</th>
                        <th>Status</th>
                        <th>Catatan Belajar</th>
                        <th>Terakhir</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </x-card>

    @include('timeline-peserta.partials.show-modal')
@endsection
