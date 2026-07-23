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
                            <th>Anggota</th>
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
                <h2 class="text-base font-semibold text-slate-900">Data User Halaqoh</h2>
                <div class="mt-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-[minmax(0,1fr)_180px_180px_auto] xl:items-end">
                    <div>
                        <x-label for="laporan-anggota-search" value="Pencarian" />
                        <x-input id="laporan-anggota-search" class="mt-2" type="search" placeholder="Cari nama, username, atau nomor HP" data-laporan-anggota-search />
                    </div>
                    <div>
                        <x-label for="laporan-anggota-gender" value="Gender" />
                        <select id="laporan-anggota-gender" data-laporan-anggota-gender class="mt-2 block min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20">
                            <option value="">Semua gender</option>
                            @foreach ($genders as $gender)
                                <option value="{{ $gender->value }}">{{ $gender->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <x-label for="laporan-anggota-status" value="Status" />
                        <select id="laporan-anggota-status" data-laporan-anggota-status class="mt-2 block min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20">
                            <option value="">Semua status</option>
                            @foreach ($statuses as $status)
                                <option value="{{ $status->value }}">{{ $status->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <x-button type="button" variant="secondary" data-laporan-anggota-reset>
                        <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                        Reset
                    </x-button>
                </div>
            </div>

            <div class="overflow-hidden">
                <table id="laporan-anggota-table" class="w-full" data-datatable-url="{{ route('laporan.anggota.datatable') }}">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama</th>
                            <th>Gender</th>
                            <th>HP</th>
                            <th>Bergabung</th>
                            <th>Status</th>
                            <th>Halaqoh Aktif</th>
                            <th>Catatan Belajar</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </x-card>

        <x-card>
            <div class="mb-5">
                <h2 class="text-base font-semibold text-slate-900">Riwayat Catatan Belajar</h2>
                <div class="mt-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-[minmax(0,1fr)_220px_220px_160px_160px_auto] xl:items-end">
                    <div>
                        <x-label for="laporan-jurnal-search" value="Pencarian" />
                        <x-input id="laporan-jurnal-search" class="mt-2" type="search" placeholder="Cari anggota, halaqoh, guru, atau materi" data-laporan-jurnal-search />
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
                        <x-label for="laporan-jurnal-member" value="Anggota" />
                        <select id="laporan-jurnal-member" data-laporan-jurnal-member class="mt-2 block min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20">
                            <option value="">Semua anggota</option>
                            @foreach ($members as $member)
                                <option value="{{ $member->id }}">{{ $member->name }}</option>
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
                            <th>Anggota</th>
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
