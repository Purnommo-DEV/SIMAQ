@extends('layouts.app')

@section('title', 'Laporan - HAQU')
@section('page-title', 'Laporan')

@section('content')
    <x-page-header
        title="Laporan"
        subtitle="Rekap dasar operasional HAQU Halaqoh."
    />

    <div class="space-y-6">
        <x-card>
            <div class="mb-5">
                <h2 class="text-base font-semibold text-slate-900">Rekap Absensi</h2>
                <div class="mt-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-[minmax(0,1fr)_220px_160px_160px_auto] xl:items-end">
                    <div>
                        <x-label for="laporan-absensi-search" value="Pencarian" />
                        <x-input id="laporan-absensi-search" class="mt-2" type="search" placeholder="Cari halaqoh, guru, atau materi" data-laporan-absensi-search />
                    </div>
                    <div>
                        <x-label for="laporan-absensi-group" value="Halaqoh" />
                        <select id="laporan-absensi-group" data-laporan-absensi-group class="mt-2 block min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20">
                            <option value="">Semua halaqoh</option>
                            @foreach ($groups as $group)
                                <option value="{{ $group->id }}">{{ $group->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <x-label for="laporan-absensi-date-from" value="Dari Tanggal" />
                        <x-input id="laporan-absensi-date-from" class="mt-2" type="date" data-laporan-absensi-date-from />
                    </div>
                    <div>
                        <x-label for="laporan-absensi-date-to" value="Sampai Tanggal" />
                        <x-input id="laporan-absensi-date-to" class="mt-2" type="date" data-laporan-absensi-date-to />
                    </div>
                    <x-button type="button" variant="secondary" data-laporan-absensi-reset>
                        <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                        Reset
                    </x-button>
                </div>
            </div>

            <div class="overflow-hidden">
                <table id="laporan-absensi-table" class="w-full" data-datatable-url="{{ route('laporan.absensi.datatable') }}">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Tanggal</th>
                            <th>Halaqoh</th>
                            <th>Guru</th>
                            <th>Materi</th>
                            <th>Peserta</th>
                            <th>Hadir</th>
                            <th>Izin</th>
                            <th>Sakit</th>
                            <th>Alpha</th>
                            <th>Dibuat</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </x-card>

        <x-card>
            <div class="mb-5">
                <h2 class="text-base font-semibold text-slate-900">Data Peserta</h2>
                <div class="mt-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-[minmax(0,1fr)_180px_180px_auto] xl:items-end">
                    <div>
                        <x-label for="laporan-peserta-search" value="Pencarian" />
                        <x-input id="laporan-peserta-search" class="mt-2" type="search" placeholder="Cari nama atau nomor HP" data-laporan-peserta-search />
                    </div>
                    <div>
                        <x-label for="laporan-peserta-gender" value="Gender" />
                        <select id="laporan-peserta-gender" data-laporan-peserta-gender class="mt-2 block min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20">
                            <option value="">Semua gender</option>
                            @foreach ($genders as $gender)
                                <option value="{{ $gender->value }}">{{ $gender->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <x-label for="laporan-peserta-status" value="Status" />
                        <select id="laporan-peserta-status" data-laporan-peserta-status class="mt-2 block min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20">
                            <option value="">Semua status</option>
                            @foreach ($statuses as $status)
                                <option value="{{ $status->value }}">{{ $status->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <x-button type="button" variant="secondary" data-laporan-peserta-reset>
                        <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                        Reset
                    </x-button>
                </div>
            </div>

            <div class="overflow-hidden">
                <table id="laporan-peserta-table" class="w-full" data-datatable-url="{{ route('laporan.peserta.datatable') }}">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama</th>
                            <th>Gender</th>
                            <th>HP</th>
                            <th>Bergabung</th>
                            <th>Status</th>
                            <th>Halaqoh Aktif</th>
                            <th>Pembinaan</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </x-card>

        <x-card>
            <div class="mb-5">
                <h2 class="text-base font-semibold text-slate-900">Riwayat Pembinaan</h2>
                <div class="mt-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-[minmax(0,1fr)_220px_220px_160px_160px_auto] xl:items-end">
                    <div>
                        <x-label for="laporan-jurnal-search" value="Pencarian" />
                        <x-input id="laporan-jurnal-search" class="mt-2" type="search" placeholder="Cari peserta, halaqoh, guru, atau materi" data-laporan-jurnal-search />
                    </div>
                    <div>
                        <x-label for="laporan-jurnal-group" value="Halaqoh" />
                        <select id="laporan-jurnal-group" data-laporan-jurnal-group class="mt-2 block min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20">
                            <option value="">Semua halaqoh</option>
                            @foreach ($groups as $group)
                                <option value="{{ $group->id }}">{{ $group->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <x-label for="laporan-jurnal-participant" value="Peserta" />
                        <select id="laporan-jurnal-participant" data-laporan-jurnal-participant class="mt-2 block min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20">
                            <option value="">Semua peserta</option>
                            @foreach ($participants as $participant)
                                <option value="{{ $participant->id }}">{{ $participant->full_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <x-label for="laporan-jurnal-date-from" value="Dari Tanggal" />
                        <x-input id="laporan-jurnal-date-from" class="mt-2" type="date" data-laporan-jurnal-date-from />
                    </div>
                    <div>
                        <x-label for="laporan-jurnal-date-to" value="Sampai Tanggal" />
                        <x-input id="laporan-jurnal-date-to" class="mt-2" type="date" data-laporan-jurnal-date-to />
                    </div>
                    <x-button type="button" variant="secondary" data-laporan-jurnal-reset>
                        <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                        Reset
                    </x-button>
                </div>
            </div>

            <div class="overflow-hidden">
                <table id="laporan-jurnal-table" class="w-full" data-datatable-url="{{ route('laporan.jurnal.datatable') }}">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Tanggal</th>
                            <th>Peserta</th>
                            <th>Halaqoh</th>
                            <th>Guru</th>
                            <th>Materi</th>
                            <th aria-hidden="true"></th>
                            <th>Dibuat</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </x-card>
    </div>
@endsection
