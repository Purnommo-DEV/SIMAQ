@extends('layouts.app')

@section('title', 'Master Guru - SIMAQ')
@section('page-title', 'Master Guru')

@section('content')
    <x-page-header
        title="Master Guru"
        subtitle="Kelola data pengajar SIMAQ V1 Halaqoh."
    >
        <x-slot:actions>
            @can('create', \App\Models\Teacher::class)
                <x-button type="button" data-modal-open="guru-create-modal">
                    <i data-lucide="plus" class="h-4 w-4"></i>
                    Tambah Guru
                </x-button>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <x-card>
        <div class="mb-5 grid gap-3 sm:grid-cols-[minmax(0,1fr)_220px_auto] sm:items-end">
            <div>
                <x-label for="guru-search" value="Pencarian" />
                <x-input id="guru-search" class="mt-2" type="search" placeholder="Cari nama, HP, atau email" data-guru-search />
            </div>

            <div>
                <x-label for="guru-status-filter" value="Status" />
                <select id="guru-status-filter" data-guru-status-filter class="mt-2 block min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20">
                    <option value="">Semua status</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status->value }}">{{ $status->label() }}</option>
                    @endforeach
                </select>
            </div>

            <x-button type="button" variant="secondary" data-guru-reset-filter>
                <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                Reset
            </x-button>
        </div>

        <div class="overflow-hidden">
            <table
                id="guru-table"
                class="w-full"
                data-datatable-url="{{ route('guru.datatable') }}"
                data-show-url-template="{{ route('guru.show', ['teacher' => '__ID__']) }}"
                data-update-url-template="{{ route('guru.update', ['teacher' => '__ID__']) }}"
                data-destroy-url-template="{{ route('guru.destroy', ['teacher' => '__ID__']) }}"
            >
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Nama Guru</th>
                        <th>Nomor HP</th>
                        <th>Email</th>
                        <th>Status</th>
                        <th>Dibuat</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </x-card>

    @include('guru.partials.create-modal')
    @include('guru.partials.edit-modal')
    @include('guru.partials.show-modal')
@endsection
