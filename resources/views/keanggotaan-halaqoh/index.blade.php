@extends('layouts.app')

@section('title', 'Keanggotaan Halaqoh - SIMAQ')
@section('page-title', 'Keanggotaan Halaqoh')

@section('content')
    <x-page-header
        title="Keanggotaan Halaqoh"
        subtitle="Kelola relasi peserta dengan halaqoh tanpa memindahkan kepemilikan data peserta."
    >
        <x-slot:actions>
            @can('create', \App\Models\GroupMember::class)
                <x-button type="button" data-modal-open="keanggotaan-halaqoh-create-modal">
                    <i data-lucide="plus" class="h-4 w-4"></i>
                    Tambah Keanggotaan
                </x-button>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <x-card>
        <div class="mb-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-[minmax(0,1fr)_240px_240px_180px_auto] xl:items-end">
            <div>
                <x-label for="keanggotaan-halaqoh-search" value="Pencarian" />
                <x-input id="keanggotaan-halaqoh-search" class="mt-2" type="search" placeholder="Cari peserta, halaqoh, atau guru" data-keanggotaan-halaqoh-search />
            </div>

            <div>
                <x-label for="keanggotaan-halaqoh-participant-filter" value="Peserta" />
                <select id="keanggotaan-halaqoh-participant-filter" data-keanggotaan-halaqoh-participant-filter class="mt-2 block min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20">
                    <option value="">Semua peserta</option>
                    @foreach ($participants as $participant)
                        <option value="{{ $participant->id }}">{{ $participant->full_name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <x-label for="keanggotaan-halaqoh-group-filter" value="Halaqoh" />
                <select id="keanggotaan-halaqoh-group-filter" data-keanggotaan-halaqoh-group-filter class="mt-2 block min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20">
                    <option value="">Semua halaqoh</option>
                    @foreach ($groups as $group)
                        <option value="{{ $group->id }}">{{ $group->name }} - {{ $group->teacherLabel() }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <x-label for="keanggotaan-halaqoh-status-filter" value="Status" />
                <select id="keanggotaan-halaqoh-status-filter" data-keanggotaan-halaqoh-status-filter class="mt-2 block min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20">
                    <option value="">Semua status</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status->value }}">{{ $status->label() }}</option>
                    @endforeach
                </select>
            </div>

            <x-button type="button" variant="secondary" data-keanggotaan-halaqoh-reset-filter>
                <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                Reset
            </x-button>
        </div>

        <div class="overflow-hidden">
            <table
                id="keanggotaan-halaqoh-table"
                class="w-full"
                data-datatable-url="{{ route('keanggotaan-halaqoh.datatable') }}"
                data-show-url-template="{{ route('keanggotaan-halaqoh.show', ['groupMember' => '__ID__']) }}"
                data-update-url-template="{{ route('keanggotaan-halaqoh.update', ['groupMember' => '__ID__']) }}"
                data-destroy-url-template="{{ route('keanggotaan-halaqoh.destroy', ['groupMember' => '__ID__']) }}"
            >
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Peserta</th>
                        <th>Halaqoh</th>
                        <th>Guru</th>
                        <th>Bergabung</th>
                        <th>Keluar</th>
                        <th>Status</th>
                        <th>Dibuat</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </x-card>

    @include('keanggotaan-halaqoh.partials.create-modal')
    @include('keanggotaan-halaqoh.partials.edit-modal')
    @include('keanggotaan-halaqoh.partials.show-modal')
@endsection
