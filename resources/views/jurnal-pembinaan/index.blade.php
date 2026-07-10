@extends('layouts.app')

@section('title', 'Catatan Belajar Peserta - SIMAQ')
@section('page-title', 'Catatan Belajar Peserta')

@section('content')
    @php
        $isTeacherWorkflow = auth()->user()?->isTeacher() ?? false;
        $learningLabel = fn ($value) => str_replace(
            [
                'Belum ada progress pembinaan',
                'Dibina Hari Ini',
                'Belum Dibina',
                'Aktif Dibina',
                'Belum pernah dibina',
                'Memiliki riwayat pembinaan',
                'Belum ada riwayat pembinaan',
            ],
            [
                'Belum ada progress catatan belajar',
                'Dicatat Hari Ini',
                'Belum Dicatat',
                'Aktif Dicatat',
                'Belum pernah dicatat',
                'Memiliki riwayat belajar',
                'Belum ada riwayat belajar',
            ],
            (string) $value
        );
        $totalLearningStudents = $studentCards->count();
        $completedLearningNotes = $studentCards
            ->filter(fn ($student) => ($student['last_coaching_label'] ?? null) === 'Hari ini' || ($student['coaching_status_label'] ?? null) === 'Dibina Hari Ini')
            ->count();
        $remainingLearningNotes = max($totalLearningStudents - $completedLearningNotes, 0);
        $learningProgressPercent = $totalLearningStudents > 0 ? (int) floor(($completedLearningNotes / $totalLearningStudents) * 100) : 0;
    @endphp

    @if ($isTeacherWorkflow)
        <x-meeting-stepper active="pembinaan" />
    @endif

    <x-page-header
        title="Catatan Belajar Peserta"
        subtitle="{{ $isTeacherWorkflow ? 'Step 2 - Baca riwayat belajar peserta, lalu isi catatan belajar hari ini.' : 'Catat perkembangan peserta, materi belajar, dan target berikutnya.' }}"
    >
        <x-slot:actions>
            @can('create', \App\Models\ParticipantJournal::class)
                <x-button type="button" data-modal-open="jurnal-pembinaan-create-modal">
                    <i data-lucide="plus" class="h-4 w-4"></i>
                    {{ $isTeacherWorkflow ? 'Mulai Catatan' : 'Tambah Catatan' }}
                </x-button>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <div class="mb-6 grid min-w-0 gap-4 lg:grid-cols-3">
        <x-card class="lg:col-span-2">
            <div class="flex gap-3">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-amber-100 text-amber-700">
                    <i data-lucide="notebook-pen" class="h-5 w-5"></i>
                </span>
                <div class="min-w-0">
                    <h2 class="text-lg font-black text-slate-950">Tentang Halaman Ini</h2>
                    <p class="mt-2 text-sm font-medium leading-6 text-slate-600">Catatan Belajar Peserta adalah catatan permanen milik peserta. Guru dapat melihat riwayat peserta yang diassign kepadanya dan hanya mengubah catatan miliknya sendiri.</p>
                </div>
            </div>
        </x-card>
        <x-card>
            <p class="text-xs font-black uppercase text-emerald-700">Ritme Catatan Belajar</p>
            <div class="mt-3 grid gap-2 text-sm font-bold text-slate-700">
                <div class="rounded-2xl bg-emerald-50 px-3 py-2">Pilih halaqoh dan tanggal</div>
                <div class="rounded-2xl bg-amber-50 px-3 py-2">Pilih peserta yang dicatat</div>
                <div class="rounded-2xl bg-sky-50 px-3 py-2">Isi materi, catatan, dan target</div>
            </div>
        </x-card>
    </div>

    <x-card
        class="mb-6 border-emerald-200 bg-gradient-to-br from-white via-emerald-50/70 to-teal-50/60"
        data-learning-progress-card
    >
        <div class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_minmax(0,320px)] lg:items-center">
            <div class="min-w-0">
                <div class="inline-flex items-center gap-2 rounded-full bg-emerald-100 px-3 py-1 text-xs font-black text-emerald-800 ring-1 ring-emerald-600/10">
                    <i data-lucide="chart-no-axes-combined" class="h-3.5 w-3.5"></i>
                    Progress Catatan Belajar
                </div>
                <h2 class="mt-3 text-xl font-black text-slate-950">Pertemuan Hari Ini</h2>
                <p class="mt-1 text-sm font-medium leading-6 text-slate-600">Mengikuti daftar peserta dan filter aktif. Angka selesai berasal dari catatan yang tercatat hari ini.</p>
            </div>

            <div class="min-w-0">
                <div class="mb-2 flex items-center justify-between text-sm font-black text-slate-700">
                    <span>Progress</span>
                    <span data-learning-progress-percent>{{ $learningProgressPercent }}%</span>
                </div>
                <div class="h-3 overflow-hidden rounded-full bg-white shadow-inner ring-1 ring-emerald-100">
                    <div data-learning-progress-bar class="h-full rounded-full bg-gradient-to-r from-emerald-600 to-teal-600 transition-all duration-300" style="width: {{ $learningProgressPercent }}%"></div>
                </div>
            </div>
        </div>

        <div class="mt-5 grid gap-3 sm:grid-cols-3">
            <div class="rounded-2xl border border-emerald-100 bg-white/85 p-3 shadow-sm">
                <p class="text-xs font-black uppercase text-emerald-700">Total Peserta</p>
                <p class="mt-1 text-2xl font-black text-slate-950" data-learning-progress-total>{{ $totalLearningStudents }}</p>
            </div>
            <div class="rounded-2xl border border-teal-100 bg-white/85 p-3 shadow-sm">
                <p class="text-xs font-black uppercase text-teal-700">Catatan Selesai</p>
                <p class="mt-1 text-2xl font-black text-slate-950" data-learning-progress-completed>{{ $completedLearningNotes }}</p>
            </div>
            <div class="rounded-2xl border border-amber-100 bg-white/85 p-3 shadow-sm">
                <p class="text-xs font-black uppercase text-amber-700">Tersisa</p>
                <p class="mt-1 text-2xl font-black text-slate-950" data-learning-progress-remaining>{{ $remainingLearningNotes }}</p>
            </div>
        </div>
    </x-card>

    <x-card>
        <div class="mb-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-[minmax(0,1fr)_220px_220px_160px_160px_auto] xl:items-end">
            <div>
                <x-label for="jurnal-pembinaan-search" value="Pencarian" />
                <x-input id="jurnal-pembinaan-search" class="mt-2" type="search" placeholder="Cari peserta, halaqoh, progress, atau target" data-jurnal-pembinaan-search />
            </div>

            <div>
                <x-label for="jurnal-pembinaan-group-filter" value="Halaqoh" />
                <select id="jurnal-pembinaan-group-filter" data-jurnal-pembinaan-group-filter class="mt-2 block min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20">
                    <option value="">Semua halaqoh</option>
                    @foreach ($groups as $group)
                        <option value="{{ $group->id }}">{{ $group->name }} - {{ $group->teacherLabel() }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <x-label for="jurnal-pembinaan-participant-filter" value="Peserta" />
                <select id="jurnal-pembinaan-participant-filter" data-jurnal-pembinaan-participant-filter class="mt-2 block min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20">
                    <option value="">Semua peserta</option>
                    @foreach ($participants as $participant)
                        <option value="{{ $participant->id }}">{{ $participant->full_name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <x-label for="jurnal-pembinaan-date-from" value="Dari Tanggal" />
                <x-input id="jurnal-pembinaan-date-from" class="mt-2" type="date" data-jurnal-pembinaan-date-from />
            </div>

            <div>
                <x-label for="jurnal-pembinaan-date-to" value="Sampai Tanggal" />
                <x-input id="jurnal-pembinaan-date-to" class="mt-2" type="date" data-jurnal-pembinaan-date-to />
            </div>

            <x-button type="button" variant="secondary" data-jurnal-pembinaan-reset-filter>
                <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                Reset
            </x-button>
        </div>

        <div class="rounded-[1.75rem] border border-emerald-100 bg-gradient-to-br from-emerald-50/80 via-white to-amber-50/60 p-4 sm:p-5">
            <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                <div class="min-w-0">
                    <p class="text-xs font-black uppercase text-emerald-700">Satu Peserta, Satu Kartu</p>
                    <h2 class="mt-1 text-xl font-black text-slate-950">Daftar Peserta Catatan Belajar</h2>
                    <p class="mt-2 max-w-3xl text-sm font-medium leading-6 text-slate-600">Buka peserta sebagai satu perjalanan belajar lengkap: informasi peserta, riwayat belajar lintas guru, lalu form catatan belajar hari ini.</p>
                </div>
                <div class="inline-flex w-fit items-center gap-2 rounded-full bg-white px-3 py-2 text-xs font-black text-emerald-700 shadow-sm ring-1 ring-emerald-100">
                    <i data-lucide="users" class="h-4 w-4"></i>
                    <span data-student-card-visible-count>{{ $studentCards->count() }}</span>
                    Peserta
                </div>
            </div>

            <div data-student-coaching-grid class="grid min-w-0 gap-4 md:grid-cols-2">
                @forelse ($studentCards as $student)
                    @php
                        $groupIds = '|'.implode('|', $student['group_ids']).'|';
                        $searchText = mb_strtolower(implode(' ', [
                            $student['full_name'],
                            $student['group_display'],
                            $student['current_progress'],
                            $student['current_target'],
                            $student['coaching_status_label'],
                        ]));
                        $studentProgress = $learningLabel($student['current_progress']);
                        $studentStatusLabel = $learningLabel($student['coaching_status_label']);
                        $studentLastLabel = $learningLabel($student['last_coaching_label']);
                    @endphp

                    <article
                        @class([
                            'group flex min-w-0 flex-col overflow-hidden rounded-[1.65rem] border border-slate-200 bg-white shadow-lg shadow-slate-950/6 transition hover:-translate-y-0.5 hover:shadow-xl hover:shadow-emerald-900/10',
                            'md:col-span-2' => $loop->last && $loop->odd,
                        ])
                        data-student-coaching-card
                        data-student-id="{{ $student['id'] }}"
                        data-student-name="{{ mb_strtolower($student['full_name']) }}"
                        data-student-search="{{ $searchText }}"
                        data-student-group-ids="{{ $groupIds }}"
                        data-student-display-name="{{ $student['full_name'] }}"
                        data-student-initial="{{ $student['initial'] }}"
                        data-student-group-label="{{ $student['group_display'] }}"
                        data-student-default-group-id="{{ $student['default_group_id'] }}"
                        data-student-default-group-label="{{ $student['default_group_label'] }}"
                        data-student-default-teacher-label="{{ $student['default_teacher_label'] }}"
                        data-student-progress="{{ $studentProgress }}"
                        data-student-target="{{ $student['current_target'] }}"
                        data-student-last-coaching="{{ $studentLastLabel }}"
                        data-student-status="{{ $studentStatusLabel }}"
                        data-student-journals-count="{{ $student['journals_count'] }}"
                    >
                        <div class="flex min-w-0 flex-1 flex-col gap-4 p-4 sm:p-5">
                            <div class="flex min-w-0 gap-3">
                                <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-3xl bg-gradient-to-br from-emerald-600 to-teal-600 text-xl font-black text-white shadow-lg shadow-emerald-900/20 ring-1 ring-white">
                                    {{ $student['initial'] }}
                                </div>
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
                                        <div class="min-w-0">
                                            <h3 class="break-words text-lg font-black leading-6 text-slate-950">{{ $student['full_name'] }}</h3>
                                            <p class="mt-1 flex min-w-0 items-start gap-1.5 break-words text-sm font-semibold leading-5 text-slate-500">
                                                <i data-lucide="book-open-check" class="mt-0.5 h-4 w-4 shrink-0 text-emerald-600"></i>
                                                {{ $student['group_display'] }}
                                            </p>
                                        </div>
                                        <span data-student-status-badge class="inline-flex w-fit shrink-0 rounded-full px-3 py-1 text-xs font-black ring-1 {{ $student['coaching_status_class'] }}">
                                            {{ $studentStatusLabel }}
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <div class="grid gap-3 sm:grid-cols-2">
                                <div class="rounded-2xl bg-slate-50 p-3 ring-1 ring-slate-100">
                                    <p class="flex items-center gap-2 text-xs font-black uppercase text-slate-500">
                                        <i data-lucide="book-marked" class="h-3.5 w-3.5 text-emerald-600"></i>
                                        Progress Belajar
                                    </p>
                                    <p data-student-progress-text class="mt-2 min-h-10 break-words text-sm font-bold leading-5 text-slate-900">{{ $studentProgress }}</p>
                                </div>
                                <div class="rounded-2xl bg-amber-50 p-3 ring-1 ring-amber-100">
                                    <p class="flex items-center gap-2 text-xs font-black uppercase text-amber-700">
                                        <i data-lucide="target" class="h-3.5 w-3.5"></i>
                                        Target
                                    </p>
                                    <p data-student-target-text class="mt-2 min-h-10 break-words text-sm font-bold leading-5 text-amber-950">{{ $student['current_target'] }}</p>
                                </div>
                            </div>

                            <div class="grid gap-2 rounded-2xl border border-slate-100 bg-white p-3 text-sm sm:grid-cols-2">
                                <div class="min-w-0">
                                    <p class="text-xs font-black uppercase text-slate-400">Terakhir Dicatat</p>
                                    <p data-student-last-text class="mt-1 break-words font-black text-slate-800">{{ $studentLastLabel }}</p>
                                </div>
                                <div class="min-w-0">
                                    <p class="text-xs font-black uppercase text-slate-400">Riwayat</p>
                                    <p data-student-count-text class="mt-1 break-words font-black text-slate-800">{{ $student['journals_count'] }} catatan</p>
                                </div>
                            </div>
                        </div>

                        <div class="border-t border-slate-100 bg-slate-50/80 p-4 sm:p-5">
                            @can('create', \App\Models\ParticipantJournal::class)
                                <x-button type="button" class="w-full" data-student-coaching-start>
                                    <i data-lucide="notebook-pen" class="h-4 w-4"></i>
                                    Mulai Catatan
                                </x-button>
                            @else
                                <x-button type="button" variant="secondary" class="w-full" data-student-coaching-start>
                                    <i data-lucide="eye" class="h-4 w-4"></i>
                                    Lihat Riwayat
                                </x-button>
                            @endcan
                        </div>
                    </article>
                @empty
                    <x-empty-state
                        class="md:col-span-2"
                        title="Belum ada peserta catatan belajar"
                        description="Peserta akan tampil sebagai kartu setelah aktif dan terhubung dengan halaqoh yang dapat diakses."
                        icon="users"
                    />
                @endforelse
            </div>

            <div data-student-coaching-empty class="hidden rounded-3xl border border-dashed border-amber-200 bg-white/80 p-6 text-center text-sm font-semibold text-amber-700">
                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-amber-50 text-amber-700 shadow-lg shadow-amber-900/10 ring-1 ring-amber-100">
                    <i data-lucide="search" class="h-7 w-7"></i>
                </div>
                <p class="mt-4 text-base font-black text-slate-950">Peserta tidak ditemukan</p>
                <p class="mx-auto mt-2 max-w-sm text-sm font-semibold leading-6 text-slate-500">Coba ubah pencarian, halaqoh, peserta, atau rentang tanggal agar daftar catatan belajar tampil kembali.</p>
            </div>
        </div>

        <div class="mt-8 hidden border-t border-slate-200 pt-6 lg:block">
            <div class="mb-4 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                <div class="min-w-0">
                    <p class="text-xs font-black uppercase text-slate-500">Riwayat Operasional</p>
                    <h2 class="text-lg font-black text-slate-950">Catatan Belajar Tersimpan</h2>
                </div>
                <p class="max-w-xl text-sm font-medium leading-6 text-slate-500">Tabel ini tetap menampilkan record jurnal untuk audit operasional desktop. Pada mobile, gunakan kartu peserta sebagai alur utama.</p>
            </div>

            <div class="overflow-hidden">
                <table
                    id="jurnal-pembinaan-table"
                    class="w-full"
                    data-datatable-url="{{ route('jurnal-pembinaan.datatable') }}"
                    data-show-url-template="{{ route('jurnal-pembinaan.show', ['participantJournal' => '__ID__']) }}"
                    data-update-url-template="{{ route('jurnal-pembinaan.update', ['participantJournal' => '__ID__']) }}"
                    data-destroy-url-template="{{ route('jurnal-pembinaan.destroy', ['participantJournal' => '__ID__']) }}"
                    data-participants-url-template="{{ route('jurnal-pembinaan.participants', ['group' => '__ID__']) }}"
                    data-timeline-url-template="{{ route('timeline-peserta.show', ['participant' => '__ID__']) }}"
                >
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Tanggal</th>
                            <th>Peserta</th>
                            <th>Halaqoh</th>
                            <th>Guru</th>
                            <th>Materi</th>
                            <th>Target</th>
                            <th>Dibuat</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </x-card>

    @include('jurnal-pembinaan.partials.create-modal')
    @include('jurnal-pembinaan.partials.edit-modal')
    @include('jurnal-pembinaan.partials.show-modal')
@endsection
