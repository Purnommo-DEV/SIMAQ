@extends('layouts.app')

@php
    $isTeacherWorkflow = auth()->user()?->isTeacher() ?? false;
@endphp

@section('title', $isTeacherWorkflow ? 'Pertemuan - HAQU' : 'Absensi - HAQU')
@section('page-title', $isTeacherWorkflow ? 'Pertemuan' : 'Absensi')

@section('content')
    <x-page-header
        title="{{ $isTeacherWorkflow ? 'Pertemuan Halaqoh' : 'Absensi' }}"
        subtitle="{{ $isTeacherWorkflow ? 'Kehadiran, catatan belajar, dan riwayat anggota berada dalam satu alur pertemuan.' : 'Catat kehadiran anggota per pertemuan halaqoh.' }}"
    >
        <x-slot:actions>
            @if (! $isTeacherWorkflow)
                @can('create', \App\Models\AttendanceSession::class)
                    <x-button type="button" data-modal-open="absensi-create-modal">
                        <i data-lucide="plus" class="h-4 w-4"></i>
                        Input Absensi
                    </x-button>
                @endcan
            @endif
        </x-slot:actions>
    </x-page-header>

    @if ($isTeacherWorkflow)
        @include('absensi.partials.guided-workspace', [
            'guidedContext' => $guidedContext,
            'guidedSaveUrlTemplate' => $guidedSaveUrlTemplate,
        ])
    @else
        <div class="mb-6 grid min-w-0 gap-4 lg:grid-cols-3">
        <x-card class="lg:col-span-2">
            <div class="flex gap-3">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-emerald-100 text-emerald-700">
                    <i data-lucide="list-checks" class="h-5 w-5"></i>
                </span>
                <div class="min-w-0">
                    <h2 class="text-lg font-black text-slate-950">Tentang Halaman Ini</h2>
                    <p class="mt-2 text-sm font-medium leading-6 text-slate-600">Absensi adalah langkah pertama dalam pertemuan halaqoh. Pada mobile, anggota ditampilkan sebagai card agar guru bisa mengganti status kehadiran dengan satu tap.</p>
                </div>
            </div>
        </x-card>
        <x-card>
            <p class="text-xs font-black uppercase text-emerald-700">Alur Cepat</p>
            <div class="mt-3 grid gap-2 text-sm font-bold text-slate-700">
                <div class="flex items-center gap-2 rounded-2xl bg-emerald-50 px-3 py-2">
                    <i data-lucide="circle" class="h-3.5 w-3.5 text-emerald-600"></i>
                    Pilih halaqoh dan tanggal
                </div>
                <div class="flex items-center gap-2 rounded-2xl bg-amber-50 px-3 py-2">
                    <i data-lucide="circle" class="h-3.5 w-3.5 text-amber-600"></i>
                    Ubah status yang tidak hadir
                </div>
                <div class="flex items-center gap-2 rounded-2xl bg-sky-50 px-3 py-2">
                    <i data-lucide="circle" class="h-3.5 w-3.5 text-sky-600"></i>
                    Lanjut Catatan Belajar
                </div>
            </div>
        </x-card>
        </div>
    @endif

    @if (! $isTeacherWorkflow)
        <x-card>
            <div class="mb-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-[minmax(0,1fr)_240px_160px_160px_auto] xl:items-end">
                <div>
                    <x-label for="absensi-search" value="Pencarian" />
                    <x-input id="absensi-search" class="mt-2" type="search" placeholder="Cari halaqoh, guru, atau materi" data-absensi-search />
                </div>

                <div>
                    <x-label for="absensi-group-filter" value="Halaqoh" />
                    <select id="absensi-group-filter" data-absensi-group-filter class="mt-2 block min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20">
                        <option value="">Semua halaqoh</option>
                        @foreach ($groups as $group)
                            <option value="{{ $group->id }}">{{ $group->name }} - {{ $group->teacherLabel() }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <x-label for="absensi-date-from" value="Dari Tanggal" />
                    <x-input id="absensi-date-from" class="mt-2" type="date" data-absensi-date-from />
                </div>

                <div>
                    <x-label for="absensi-date-to" value="Sampai Tanggal" />
                    <x-input id="absensi-date-to" class="mt-2" type="date" data-absensi-date-to />
                </div>

                <x-button type="button" variant="secondary" data-absensi-reset-filter>
                    <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                    Reset
                </x-button>
            </div>

            <div class="overflow-hidden">
                <table
                    id="absensi-table"
                    class="w-full"
                    data-datatable-url="{{ route('absensi.datatable') }}"
                    data-show-url-template="{{ route('absensi.show', ['attendanceSession' => '__ID__']) }}"
                    data-update-url-template="{{ route('absensi.update', ['attendanceSession' => '__ID__']) }}"
                    data-destroy-url-template="{{ route('absensi.destroy', ['attendanceSession' => '__ID__']) }}"
                    data-members-url-template="{{ route('absensi.members', ['group' => '__ID__']) }}"
                    data-statuses='@json(collect($statuses)->map(fn ($status) => ['value' => $status->value, 'label' => $status->label()])->values())'
                >
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Tanggal</th>
                            <th>Halaqoh</th>
                            <th>Guru</th>
                            <th>Materi</th>
                            <th>Anggota</th>
                            <th>Hadir</th>
                            <th>Izin</th>
                            <th>Sakit</th>
                            <th>Alpha</th>
                            <th>Dibuat</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </x-card>

        @can('create', \App\Models\AttendanceSession::class)
            @include('absensi.partials.create-modal')
        @endcan
        @include('absensi.partials.edit-modal')
        @include('absensi.partials.show-modal')
    @endif
@endsection
