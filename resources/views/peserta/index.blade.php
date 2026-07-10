@extends('layouts.app')

@section('title', 'Master Peserta - SIMAQ')
@section('page-title', 'Master Peserta')

@section('content')
    <x-page-header
        title="Master Peserta"
        subtitle="Kelola master data peserta tanpa mengikat peserta ke satu halaqoh."
    >
        <x-slot:actions>
            @can('create', \App\Models\Participant::class)
                <x-button type="button" data-modal-open="peserta-create-modal">
                    <i data-lucide="plus" class="h-4 w-4"></i>
                    Tambah Peserta
                </x-button>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <x-card>
        <div class="mb-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-[minmax(0,1fr)_180px_220px_auto] lg:items-end">
            <div>
                <x-label for="peserta-search" value="Pencarian" />
                <x-input id="peserta-search" class="mt-2" type="search" placeholder="Cari nama, HP, atau alamat" data-peserta-search />
            </div>

            <div>
                <x-label for="peserta-gender-filter" value="Jenis Kelamin" />
                <select id="peserta-gender-filter" data-peserta-gender-filter class="mt-2 block min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20">
                    <option value="">Semua</option>
                    @foreach ($genders as $gender)
                        <option value="{{ $gender->value }}">{{ $gender->label() }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <x-label for="peserta-status-filter" value="Status" />
                <select id="peserta-status-filter" data-peserta-status-filter class="mt-2 block min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20">
                    <option value="">Semua status</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status->value }}">{{ $status->label() }}</option>
                    @endforeach
                </select>
            </div>

            <x-button type="button" variant="secondary" data-peserta-reset-filter>
                <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                Reset
            </x-button>
        </div>

        <div class="overflow-hidden">
            <table
                id="peserta-table"
                class="w-full"
                data-datatable-url="{{ route('peserta.datatable') }}"
                data-show-url-template="{{ route('peserta.show', ['participant' => '__ID__']) }}"
                data-update-url-template="{{ route('peserta.update', ['participant' => '__ID__']) }}"
                data-destroy-url-template="{{ route('peserta.destroy', ['participant' => '__ID__']) }}"
            >
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Nama Peserta</th>
                        <th>Jenis Kelamin</th>
                        <th>Nomor HP</th>
                        <th>Bergabung</th>
                        <th>Status</th>
                        <th>Dibuat</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </x-card>

    @include('peserta.partials.create-modal')
    @include('peserta.partials.edit-modal')
    @include('peserta.partials.show-modal')
@endsection
