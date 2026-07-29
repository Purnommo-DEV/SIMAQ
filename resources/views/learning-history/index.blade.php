@extends('layouts.app')

@section('title', 'Riwayat Belajar - HAQU')
@section('page-title', 'Riwayat Belajar')

@section('content')
    @php
        $isTeacherWorkflow = auth()->user()?->isTeacher() ?? false;
    @endphp

    @if ($isTeacherWorkflow)
        <x-meeting-stepper active="learning-notes" />
    @endif

    <x-page-header
        title="{{ $isTeacherWorkflow ? 'Daftar Anggota' : 'Riwayat Belajar' }}"
        subtitle="{{ $isTeacherWorkflow ? 'Step 2 - Pilih anggota untuk melihat riwayat belajar dan melanjutkan catatan.' : 'Lihat riwayat catatan belajar anggota dari seluruh halaqoh yang pernah tercatat.' }}"
    />

    <div class="mb-6">
        <x-card>
            <div class="flex gap-3">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-sky-100 text-sky-700">
                    <i data-lucide="clock-3" class="h-5 w-5"></i>
                </span>
                <div class="min-w-0">
                    <h2 class="text-lg font-black text-slate-950">{{ $isTeacherWorkflow ? 'Riwayat Belajar Anggota' : 'Tentang Halaman Ini' }}</h2>
                    <p class="mt-2 text-sm font-medium leading-6 text-slate-600">{{ $isTeacherWorkflow ? 'Pilih anggota yang sedang diassign kepada Anda untuk membaca timeline lengkap. Catatan Guru lain tetap read-only dan history lama tetap permanen.' : 'Riwayat belajar adalah catatan permanen milik User. Guru hanya melihat anggota yang diassign kepadanya.' }}</p>
                </div>
            </div>
        </x-card>
    </div>

    <x-card>
        <div class="mb-5 grid gap-3 sm:grid-cols-[minmax(0,1fr)_auto] sm:items-end">
            <div>
                <x-label for="learning-history-search" value="Pencarian" />
                <x-input id="learning-history-search" class="mt-2" type="search" placeholder="Cari nama, username, atau nomor HP anggota" data-learning-history-search />
            </div>

            <x-button type="button" variant="secondary" data-learning-history-reset-filter>
                <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                Reset
            </x-button>
        </div>

        <div class="overflow-hidden">
            <table
                id="learning-history-table"
                class="w-full"
                data-teacher-workflow="{{ $isTeacherWorkflow ? 'true' : 'false' }}"
                data-datatable-url="{{ route('learning-history.datatable') }}"
                data-show-url-template="{{ route('learning-history.show', ['member' => '__ID__']) }}"
                data-journal-edit-url="{{ route('jurnal-pembinaan.index') }}"
                data-journal-delete-url-template="{{ route('jurnal-pembinaan.destroy', ['learningJournal' => '__ID__']) }}"
            >
                <thead>
                    <tr>
                        <th>No</th>
                        @if ($isTeacherWorkflow)
                            <th>Peserta</th>
                            <th>Username</th>
                            <th>Halaqoh</th>
                            <th>Gender</th>
                            <th>Materi Terakhir</th>
                            <th>Tanggal Belajar Terakhir</th>
                        @else
                            <th>Nama User</th>
                            <th>Gender</th>
                            <th>HP</th>
                            <th>Bergabung</th>
                            <th>Status</th>
                            <th>Catatan Belajar</th>
                            <th>Terakhir</th>
                        @endif
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </x-card>

    @include('learning-history.partials.show-modal')
@endsection
