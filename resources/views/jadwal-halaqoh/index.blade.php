@extends('layouts.app')

@section('title', 'Jadwal Halaqoh - HAQU')
@section('page-title', 'Jadwal Halaqoh')

@section('content')
    <x-page-header
        title="Master Jadwal Halaqoh"
        subtitle="Atur pola pertemuan mingguan. Tanggal pertemuan dibuat otomatis ketika guru memulai pertemuan."
    >
        <x-slot:actions>
            @can('create', \App\Models\Schedule::class)
                <x-button type="button" data-modal-open="jadwal-halaqoh-create-modal">
                    <i data-lucide="plus" class="h-4 w-4"></i>
                    Tambah Jadwal
                </x-button>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <x-card>
        <div class="mb-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-[minmax(0,1fr)_280px_180px_auto] xl:items-end">
            <div>
                <x-label for="jadwal-halaqoh-search" value="Pencarian" />
                <x-input id="jadwal-halaqoh-search" class="mt-2" type="search" placeholder="Cari halaqoh, guru, atau waktu" data-jadwal-halaqoh-search />
            </div>

            <div>
                <x-label for="jadwal-halaqoh-group-filter" value="Halaqoh" />
                <select id="jadwal-halaqoh-group-filter" data-jadwal-halaqoh-group-filter class="mt-2 block min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20">
                    <option value="">Semua halaqoh</option>
                    @foreach ($groups as $group)
                        <option value="{{ $group->id }}">{{ $group->name }} - {{ $group->teacherLabel() }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <x-label for="jadwal-halaqoh-status-filter" value="Status" />
                <select id="jadwal-halaqoh-status-filter" data-jadwal-halaqoh-status-filter class="mt-2 block min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20">
                    <option value="">Semua status</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status->value }}">{{ $status->label() }}</option>
                    @endforeach
                </select>
            </div>

            <x-button type="button" variant="secondary" data-jadwal-halaqoh-reset-filter>
                <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                Reset
            </x-button>
        </div>

        <div class="overflow-hidden">
            <table
                id="jadwal-halaqoh-table"
                class="w-full"
                data-datatable-url="{{ route('jadwal-halaqoh.datatable') }}"
                data-show-url-template="{{ route('jadwal-halaqoh.show', ['schedule' => '__ID__']) }}"
                data-update-url-template="{{ route('jadwal-halaqoh.update', ['schedule' => '__ID__']) }}"
                data-destroy-url-template="{{ route('jadwal-halaqoh.destroy', ['schedule' => '__ID__']) }}"
            >
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Halaqoh</th>
                        <th>Guru</th>
                        <th>Hari Pertemuan</th>
                        <th>Waktu</th>
                        <th>Status</th>
                        <th>Dibuat</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </x-card>

    @can('create', \App\Models\Schedule::class)
        @include('jadwal-halaqoh.partials.create-modal')
        @include('jadwal-halaqoh.partials.edit-modal')
    @endcan
    @include('jadwal-halaqoh.partials.show-modal')
@endsection
