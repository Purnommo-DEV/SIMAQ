@extends('layouts.app')

@section('title', 'Laporan - HAQU')
@section('page-title', 'Laporan')

@section('content')
    <x-page-header
        title="Laporan"
        subtitle="Rekap dasar operasional HAQU Halaqoh."
    />

    <div class="space-y-6">
        <x-card class="border-emerald-200 bg-gradient-to-br from-white via-emerald-50/60 to-teal-50/50" data-laporan-monthly data-laporan-monthly-url="{{ route('laporan.monthly-summary') }}">
            <div class="flex min-w-0 flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div class="min-w-0">
                    <p class="text-xs font-black uppercase tracking-wide text-emerald-700">Laporan Bulanan</p>
                    <h2 class="mt-1 break-words text-xl font-black text-slate-950">Ringkasan Aktivitas Halaqoh</h2>
                    <p data-laporan-monthly-label class="mt-1 text-sm font-medium text-slate-500">{{ $monthlySummary['month_label'] }}</p>
                </div>
                <div class="flex w-full min-w-0 items-end gap-2 sm:w-auto">
                    <div class="min-w-0 flex-1 sm:w-44 sm:flex-none">
                        <x-label for="laporan-monthly-month" value="Bulan" />
                        <x-input id="laporan-monthly-month" class="mt-2" type="month" value="{{ $monthlySummary['month'] }}" data-laporan-monthly-month />
                    </div>
                    <button type="button" data-laporan-monthly-refresh class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl border border-emerald-200 bg-white text-emerald-700 shadow-sm transition hover:bg-emerald-50 focus:outline-none focus:ring-2 focus:ring-emerald-500" aria-label="Muat ulang laporan bulanan">
                        <i data-lucide="refresh-cw" class="h-4 w-4"></i>
                    </button>
                </div>
            </div>

            @php
                $monthlyToneClasses = [
                    'emerald' => 'text-emerald-600',
                    'sky' => 'text-sky-600',
                    'amber' => 'text-amber-600',
                    'red' => 'text-red-600',
                    'teal' => 'text-teal-600',
                    'violet' => 'text-violet-600',
                ];
            @endphp
            <div class="mt-5 grid min-w-0 grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
                @foreach ([
                    'total_meetings' => ['label' => 'Total Pertemuan', 'icon' => 'calendar-check-2', 'tone' => 'emerald'],
                    'total_attendance' => ['label' => 'Total Absensi', 'icon' => 'clipboard-list', 'tone' => 'sky'],
                    'present' => ['label' => 'Hadir', 'icon' => 'circle-check', 'tone' => 'emerald'],
                    'sick' => ['label' => 'Sakit', 'icon' => 'heart-pulse', 'tone' => 'sky'],
                    'permission' => ['label' => 'Izin', 'icon' => 'message-circle', 'tone' => 'amber'],
                    'absent' => ['label' => 'Alpa', 'icon' => 'circle-x', 'tone' => 'red'],
                    'average_attendance' => ['label' => 'Rata-rata Kehadiran', 'icon' => 'chart-no-axes-combined', 'tone' => 'teal'],
                    'total_teachers' => ['label' => 'Total Guru', 'icon' => 'graduation-cap', 'tone' => 'violet'],
                    'active_participants' => ['label' => 'Peserta Aktif', 'icon' => 'users', 'tone' => 'emerald'],
                ] as $key => $stat)
                    <div class="min-w-0 rounded-2xl border border-slate-200 bg-white p-3 shadow-sm">
                        <div class="flex min-w-0 items-center gap-2 text-xs font-black text-slate-500">
                            <i data-lucide="{{ $stat['icon'] }}" class="h-4 w-4 shrink-0 {{ $monthlyToneClasses[$stat['tone']] ?? 'text-emerald-600' }}"></i>
                            <span class="break-words">{{ $stat['label'] }}</span>
                        </div>
                        <p data-laporan-monthly-value="{{ $key }}" class="mt-2 text-2xl font-black text-slate-950">{{ $monthlySummary['metrics'][$key] ?? 0 }}{{ $key === 'average_attendance' ? '%' : '' }}</p>
                    </div>
                @endforeach
            </div>

            <div class="mt-5 grid min-w-0 gap-4 xl:grid-cols-2">
                @foreach ([
                    'meeting_trend' => ['title' => 'Tren Pertemuan', 'subtitle' => 'Jumlah pertemuan per hari', 'icon' => 'calendar-range'],
                    'attendance_trend' => ['title' => 'Tren Kehadiran', 'subtitle' => 'Hadir dibanding total absensi', 'icon' => 'chart-spline'],
                    'teacher_activity' => ['title' => 'Aktivitas Guru', 'subtitle' => 'Jumlah pertemuan per guru', 'icon' => 'presentation'],
                    'participant_attendance' => ['title' => 'Kehadiran Peserta', 'subtitle' => 'Persentase hadir peserta', 'icon' => 'users-round'],
                ] as $chartKey => $chart)
                    <section class="min-w-0 rounded-3xl border border-slate-200 bg-white p-4 shadow-sm">
                        <div class="flex min-w-0 items-start gap-3">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-700">
                                <i data-lucide="{{ $chart['icon'] }}" class="h-4 w-4"></i>
                            </span>
                            <div class="min-w-0">
                                <h3 class="break-words text-sm font-black text-slate-950">{{ $chart['title'] }}</h3>
                                <p class="mt-1 break-words text-xs font-semibold text-slate-500">{{ $chart['subtitle'] }}</p>
                            </div>
                        </div>
                        <div data-laporan-monthly-chart="{{ $chartKey }}" class="mt-4 min-w-0 space-y-3">
                            @forelse ($monthlySummary['charts'][$chartKey] ?? [] as $item)
                                <div class="min-w-0">
                                    <div class="flex min-w-0 items-center justify-between gap-3 text-xs font-bold text-slate-600">
                                        <span class="min-w-0 break-words">{{ $item['label'] ?? '-' }}</span>
                                        <span class="shrink-0 text-slate-950">{{ $item['meetings'] ?? (($item['percent'] ?? 0).'%') }}</span>
                                    </div>
                                    <div class="mt-1.5 h-2 overflow-hidden rounded-full bg-slate-100">
                                        <div class="h-full rounded-full bg-gradient-to-r from-emerald-500 to-teal-500" style="width: {{ $item['percent'] ?? min(100, (($item['meetings'] ?? 0) * 10)) }}%"></div>
                                    </div>
                                </div>
                            @empty
                                <p class="rounded-2xl border border-dashed border-slate-200 p-4 text-center text-xs font-semibold text-slate-500">Belum ada data pada bulan ini.</p>
                            @endforelse
                        </div>
                    </section>
                @endforeach
            </div>
        </x-card>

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
