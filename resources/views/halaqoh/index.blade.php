@extends('layouts.app')

@section('title', 'Master Halaqoh - SIMAQ')
@section('page-title', 'Master Halaqoh')

@section('content')
    <x-page-header
        title="Master Halaqoh"
        subtitle="Kelola kelompok belajar sebagai parent module untuk informasi, guru pengampu, jadwal, peserta, dan statistik."
    >
        <x-slot:actions>
            @can('create', \App\Models\Group::class)
                <x-button type="button" data-modal-open="halaqoh-create-modal">
                    <i data-lucide="plus" class="h-4 w-4"></i>
                    Tambah Halaqoh
                </x-button>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <div class="mb-6 grid min-w-0 gap-4 xl:grid-cols-[minmax(0,1.25fr)_minmax(0,0.75fr)]">
        <x-card class="border-emerald-200/80 bg-gradient-to-br from-white via-white to-emerald-50/70">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                <div class="min-w-0">
                    <div class="inline-flex items-center gap-2 rounded-full bg-emerald-100 px-3 py-1 text-xs font-black uppercase text-emerald-800 ring-1 ring-emerald-600/10">
                        <i data-lucide="book-open-check" class="h-3.5 w-3.5"></i>
                        Halaqoh Parent Module
                    </div>
                    <h2 class="mt-3 break-words text-xl font-black text-slate-950">Satu tempat untuk mengelola Halaqoh</h2>
                    <p class="mt-2 max-w-3xl text-sm font-medium leading-6 text-slate-600">
                        Detail Halaqoh menjadi pusat kerja Admin: Informasi, Guru Pengampu, Jadwal, Peserta, dan Statistik berada dalam satu konteks.
                    </p>
                </div>
                <span class="inline-flex w-fit items-center gap-2 rounded-2xl bg-amber-50 px-3 py-2 text-xs font-black text-amber-800 ring-1 ring-amber-600/10">
                    <i data-lucide="sparkles" class="h-3.5 w-3.5"></i>
                    Workflow Ready
                </span>
            </div>

            <div class="mt-5 grid gap-2 sm:grid-cols-5">
                @foreach (['Informasi', 'Guru Pengampu', 'Jadwal', 'Peserta', 'Statistik'] as $tabLabel)
                    <div class="rounded-2xl border border-emerald-100 bg-white/80 px-3 py-3 text-center text-xs font-black text-emerald-800 shadow-sm">
                        {{ $tabLabel }}
                    </div>
                @endforeach
            </div>
        </x-card>

        <x-card>
            <p class="text-xs font-black uppercase text-emerald-700">Admin Flow</p>
            <div class="mt-3 grid gap-2 text-sm font-bold text-slate-700">
                <div class="flex min-h-11 items-center gap-2 rounded-2xl bg-emerald-50 px-3">
                    <i data-lucide="info" class="h-4 w-4 text-emerald-600"></i>
                    Buka detail Halaqoh
                </div>
                <div class="flex min-h-11 items-center gap-2 rounded-2xl bg-amber-50 px-3">
                    <i data-lucide="calendar-days" class="h-4 w-4 text-amber-600"></i>
                    Atur jadwal dari konteks Halaqoh
                </div>
                <div class="flex min-h-11 items-center gap-2 rounded-2xl bg-sky-50 px-3">
                    <i data-lucide="users" class="h-4 w-4 text-sky-600"></i>
                    Kelola peserta sebagai keanggotaan
                </div>
            </div>
        </x-card>
    </div>

    <x-card>
        <div class="mb-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-[minmax(0,1fr)_220px_180px_180px_auto] xl:items-end">
            <div>
                <x-label for="halaqoh-search" value="Pencarian" />
                <x-input id="halaqoh-search" class="mt-2" type="search" placeholder="Cari nama, guru, atau lokasi" data-halaqoh-search />
            </div>

            <div>
                <x-label for="halaqoh-teacher-filter" value="Guru Pengampu" />
                <select id="halaqoh-teacher-filter" data-halaqoh-teacher-filter class="mt-2 block min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20">
                    <option value="">Semua guru</option>
                    @foreach ($teachers as $teacher)
                        <option value="{{ $teacher->id }}">{{ $teacher->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <x-label for="halaqoh-day-filter" value="Hari" />
                <select id="halaqoh-day-filter" data-halaqoh-day-filter class="mt-2 block min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20">
                    <option value="">Semua hari</option>
                    @foreach ($days as $day)
                        <option value="{{ $day->value }}">{{ $day->label() }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <x-label for="halaqoh-status-filter" value="Status" />
                <select id="halaqoh-status-filter" data-halaqoh-status-filter class="mt-2 block min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20">
                    <option value="">Semua status</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status->value }}">{{ $status->label() }}</option>
                    @endforeach
                </select>
            </div>

            <x-button type="button" variant="secondary" data-halaqoh-reset-filter>
                <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                Reset
            </x-button>
        </div>

        <div class="overflow-hidden">
            <table
                id="halaqoh-table"
                class="w-full"
                data-datatable-url="{{ route('halaqoh.datatable') }}"
                data-show-url-template="{{ route('halaqoh.show', ['group' => '__ID__']) }}"
                data-update-url-template="{{ route('halaqoh.update', ['group' => '__ID__']) }}"
                data-destroy-url-template="{{ route('halaqoh.destroy', ['group' => '__ID__']) }}"
            >
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Nama Halaqoh</th>
                        <th>Guru</th>
                        <th>Lokasi</th>
                        <th>Hari</th>
                        <th>Jam</th>
                        <th>Status</th>
                        <th>Dibuat</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </x-card>

    @include('halaqoh.partials.create-modal')
    @include('halaqoh.partials.edit-modal')
    @include('halaqoh.partials.show-modal')
@endsection
