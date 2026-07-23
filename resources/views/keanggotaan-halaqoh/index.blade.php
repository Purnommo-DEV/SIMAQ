@extends('layouts.app')

@section('title', 'Keanggotaan Halaqoh - HAQU')
@section('page-title', 'Keanggotaan Halaqoh')

@section('content')
    @php
        $currentUser = auth()->user();
        $canCreateMembership = $currentUser?->can('create', \App\Models\GroupMember::class) ?? false;
        $canDeleteMembership = $currentUser?->can('keanggotaan.delete') ?? false;
        $canManageMembership = $canCreateMembership || $canDeleteMembership;
        $canViewTimeline = $currentUser?->can('timeline.view') ?? false;
        $canManageUsers = $currentUser?->can('user.view') ?? false;
        $today = now()->toDateString();
    @endphp

    <x-page-header
        title="Keanggotaan Halaqoh"
        subtitle="Assign akun User dengan Role Peserta ke halaqoh dalam satu layar."
    >
        <x-slot:actions>
            <x-button type="button" data-membership-scroll-manager>
                <i data-lucide="users-round" class="h-4 w-4"></i>
                Kelola Keanggotaan
            </x-button>
        </x-slot:actions>
    </x-page-header>

    <x-card
        class="mb-6 overflow-visible border-emerald-200 bg-gradient-to-br from-white via-emerald-50/70 to-teal-50/50"
        data-membership-manager
        data-membership-store-url="{{ route('keanggotaan-halaqoh.store') }}"
        data-membership-datatable-url="{{ route('keanggotaan-halaqoh.datatable') }}"
        data-membership-show-url-template="{{ route('keanggotaan-halaqoh.show', ['groupMember' => '__ID__']) }}"
        data-membership-destroy-url-template="{{ route('keanggotaan-halaqoh.destroy', ['groupMember' => '__ID__']) }}"
        data-can-create="{{ $canCreateMembership ? 'true' : 'false' }}"
        data-can-delete="{{ $canDeleteMembership ? 'true' : 'false' }}"
    >
        <div class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_minmax(280px,360px)] lg:items-start">
            <div class="min-w-0">
                <div class="inline-flex items-center gap-2 rounded-full bg-emerald-100 px-3 py-1 text-xs font-black text-emerald-800 ring-1 ring-emerald-600/10">
                    <i data-lucide="list-checks" class="h-3.5 w-3.5"></i>
                    Bulk Membership
                </div>
                <h2 class="mt-3 text-xl font-black text-slate-950">Kelola Keanggotaan Satu Layar</h2>
                <p class="mt-2 max-w-3xl text-sm font-medium leading-6 text-slate-600">
                    Pilih satu halaqoh, centang akun Peserta yang menjadi anggota, atau hapus centang untuk menonaktifkan keanggotaan aktif. Riwayat tetap tersimpan melalui proses CRUD yang sudah ada.
                </p>
            </div>

            @unless ($canManageMembership)
                <div class="rounded-3xl border border-amber-200 bg-amber-50 p-4 text-sm font-bold leading-6 text-amber-900">
                    <div class="flex items-start gap-3">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl bg-white text-amber-700 shadow-sm">
                            <i data-lucide="lock-keyhole" class="h-5 w-5"></i>
                        </span>
                        <p>Anda dapat melihat daftar peserta, tetapi tidak memiliki izin untuk mengubah keanggotaan.</p>
                    </div>
                </div>
            @endunless
        </div>

        <div class="mt-6 grid gap-3 lg:grid-cols-[minmax(0,1fr)_190px_190px] lg:items-end">
            <div>
                <x-label for="membership-manager-group" value="Halaqoh" required />
                <select id="membership-manager-group" data-membership-group-select class="mt-2 block min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20">
                    <option value="">Pilih halaqoh untuk dikelola</option>
                    @foreach ($groups as $group)
                        <option value="{{ $group->id }}">{{ $group->name }} - {{ $group->teacherLabel() }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <x-label for="membership-manager-joined-at" value="Tanggal Bergabung" required />
                <x-input id="membership-manager-joined-at" class="mt-2" type="date" value="{{ $today }}" data-membership-joined-at />
            </div>

            <div class="rounded-2xl border border-emerald-100 bg-white/80 px-4 py-3 shadow-sm">
                <p class="text-xs font-black uppercase text-emerald-700">Status</p>
                <p class="mt-1 text-sm font-black text-slate-900" data-membership-load-state>Pilih halaqoh</p>
            </div>
        </div>

        <div class="mt-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-[minmax(0,1fr)_220px] xl:items-end">
            <div>
                <x-label for="membership-manager-search" value="Live Search" />
                <x-input id="membership-manager-search" class="mt-2" type="search" placeholder="Cari nama atau username Peserta" data-membership-search />
            </div>

            <div>
                <x-label for="membership-manager-filter" value="Filter" />
                <select id="membership-manager-filter" data-membership-filter class="mt-2 block min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20">
                    <option value="all">All Students</option>
                    <option value="male">Male</option>
                    <option value="female">Female</option>
                    <option value="assigned">Already Assigned</option>
                    <option value="unassigned">Not Assigned</option>
                </select>
            </div>
        </div>

        <div class="mt-5 grid gap-3 sm:grid-cols-3">
            <div class="rounded-3xl border border-emerald-100 bg-white/90 p-4 shadow-sm">
                <p class="text-xs font-black uppercase text-emerald-700">Total Students</p>
                <p class="mt-1 text-2xl font-black text-slate-950" data-membership-total>{{ $membershipCandidates->count() }}</p>
            </div>
            <div class="rounded-3xl border border-teal-100 bg-white/90 p-4 shadow-sm">
                <p class="text-xs font-black uppercase text-teal-700">Selected</p>
                <p class="mt-1 text-2xl font-black text-slate-950" data-membership-selected>0</p>
            </div>
            <div class="rounded-3xl border border-amber-100 bg-white/90 p-4 shadow-sm">
                <p class="text-xs font-black uppercase text-amber-700">Remaining</p>
                <p class="mt-1 text-2xl font-black text-slate-950" data-membership-remaining>{{ $membershipCandidates->count() }}</p>
            </div>
        </div>

        <div class="mt-5 rounded-3xl border border-white/80 bg-white/65 p-3 shadow-inner shadow-emerald-900/5 sm:p-4">
            <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div class="min-w-0">
                    <h3 class="text-base font-black text-slate-950">Daftar Peserta</h3>
                    <p class="mt-1 text-sm font-semibold leading-6 text-slate-500" data-membership-helper>
                        Semua akun aktif dengan Role Peserta ditampilkan sebagai card. Centang akun setelah memilih halaqoh.
                    </p>
                </div>
                <div class="inline-flex w-fit items-center gap-2 rounded-full bg-emerald-50 px-3 py-2 text-xs font-black text-emerald-800 ring-1 ring-emerald-100">
                    <i data-lucide="users" class="h-4 w-4"></i>
                    <span data-membership-visible-count>{{ $membershipCandidates->count() }}</span>
                    tampil
                </div>
            </div>

            <div data-membership-student-grid class="grid min-w-0 gap-3 md:grid-cols-2">
                @forelse ($membershipCandidates as $candidate)
                    @php
                        $initial = mb_strtoupper(mb_substr($candidate['name'], 0, 1));
                        $genderBadgeClass = $candidate['gender'] === \App\Enums\ParticipantGender::Male->value
                            ? 'bg-sky-50 text-sky-700 ring-sky-200'
                            : ($candidate['gender'] === \App\Enums\ParticipantGender::Female->value
                                ? 'bg-amber-50 text-amber-700 ring-amber-200'
                                : 'bg-slate-100 text-slate-600 ring-slate-200');
                    @endphp

                    <article
                        data-membership-student-card
                        data-participant-id="{{ $candidate['participant_id'] }}"
                        data-user-id="{{ $candidate['user_id'] }}"
                        data-participant-name="{{ mb_strtolower($candidate['name'].' '.($candidate['username'] ?? '')) }}"
                        data-participant-nis="{{ mb_strtolower($candidate['username'] ?? '') }}"
                        data-participant-gender="{{ $candidate['gender'] }}"
                        data-membership-assignable="{{ $candidate['assignable'] ? 'true' : 'false' }}"
                        class="group min-w-0 overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm shadow-slate-950/5 transition duration-200"
                    >
                        <label class="flex min-h-full cursor-pointer flex-col gap-4 p-4 sm:p-5">
                            <div class="flex min-w-0 items-start gap-3">
                                <span class="flex h-14 w-14 shrink-0 items-center justify-center overflow-hidden rounded-3xl bg-gradient-to-br from-emerald-600 to-teal-600 text-lg font-black text-white shadow-lg shadow-emerald-900/18">
                                    {{ $initial }}
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span class="block break-words text-base font-black leading-6 text-slate-950">{{ $candidate['name'] }}</span>
                                    <span class="mt-1 block break-all text-xs font-semibold text-slate-500">
                                        {{ $candidate['username'] ? '@'.$candidate['username'] : 'Belum terhubung ke akun User' }}
                                    </span>
                                    <span class="mt-2 flex flex-wrap gap-2">
                                        <span class="inline-flex w-fit items-center rounded-full px-3 py-1 text-xs font-black ring-1 {{ $genderBadgeClass }}">{{ $candidate['gender_label'] }}</span>
                                        <span @class([
                                            'inline-flex w-fit items-center rounded-full px-3 py-1 text-xs font-black ring-1',
                                            'bg-emerald-50 text-emerald-700 ring-emerald-200' => $candidate['assignable'],
                                            'bg-amber-50 text-amber-800 ring-amber-200' => ! $candidate['assignable'],
                                        ])>
                                            {{ $candidate['assignable'] ? 'Akun Peserta' : 'Riwayat lama' }}
                                        </span>
                                        <span data-membership-selection-badge class="inline-flex w-fit items-center rounded-full bg-slate-100 px-3 py-1 text-xs font-black text-slate-600 ring-1 ring-slate-200">Belum dipilih</span>
                                    </span>
                                </span>
                                <input
                                    type="checkbox"
                                    class="mt-1 h-6 w-6 shrink-0 rounded-lg border-slate-300 text-emerald-600 focus:ring-emerald-600 disabled:cursor-not-allowed disabled:opacity-50"
                                    data-membership-checkbox
                                    disabled
                                >
                            </div>

                            @unless ($candidate['assignable'])
                                <div class="rounded-2xl border border-amber-200 bg-amber-50 p-3 text-xs font-semibold leading-5 text-amber-900">
                                    Riwayat keanggotaan tetap dapat dinonaktifkan. Tautkan profil lama ini saat membuat User Role Peserta sebelum melakukan assignment baru.
                                </div>
                            @endunless

                            <div class="grid gap-3">
                                <div class="min-w-0 rounded-2xl bg-slate-50 p-3 ring-1 ring-slate-100">
                                    <p class="flex items-center gap-2 text-xs font-black uppercase text-slate-500">
                                        <i data-lucide="book-marked" class="h-3.5 w-3.5 text-emerald-600"></i>
                                        Current Progress
                                    </p>
                                    <p class="mt-2 min-h-10 break-words text-sm font-bold leading-5 text-slate-900">
                                        {{ $canViewTimeline ? ($candidate['latest_topic'] ?: 'Belum ada catatan belajar') : 'Tidak tersedia' }}
                                    </p>
                                </div>
                            </div>

                            <div class="min-w-0 rounded-2xl border border-emerald-100 bg-emerald-50/70 p-3">
                                <p class="flex items-center gap-2 text-xs font-black uppercase text-emerald-700">
                                    <i data-lucide="book-open-check" class="h-3.5 w-3.5"></i>
                                    Current Halaqoh
                                </p>
                                <p data-membership-current-groups class="mt-2 break-words text-sm font-bold leading-5 text-emerald-950">
                                    {{ $candidate['group_labels'] !== [] ? implode(', ', $candidate['group_labels']) : 'Belum aktif di halaqoh mana pun' }}
                                </p>
                            </div>
                        </label>
                        @if (! $candidate['assignable'] && $canManageUsers)
                            <div class="border-t border-amber-100 bg-amber-50/60 px-4 py-2 sm:px-5">
                                <a href="{{ route('users.index', ['role' => \App\Enums\RoleCode::Participant->value]) }}" class="inline-flex min-h-11 items-center gap-2 text-xs font-black text-amber-950 underline decoration-amber-400 underline-offset-4">
                                    <i data-lucide="user-plus" class="h-4 w-4"></i>
                                    Tautkan di User Management
                                </a>
                            </div>
                        @endif
                    </article>
                @empty
                    <x-empty-state
                        class="md:col-span-2"
                        title="Belum ada akun Peserta aktif"
                        description="Tambahkan User dengan Role Peserta terlebih dahulu sebelum mengelola keanggotaan halaqoh."
                        icon="users"
                    />
                @endforelse
            </div>

            <div data-membership-empty class="hidden rounded-3xl border border-dashed border-emerald-200 bg-white p-6 text-center">
                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-700">
                    <i data-lucide="search" class="h-7 w-7"></i>
                </div>
                <p class="mt-4 text-base font-black text-slate-950">Peserta tidak ditemukan</p>
                <p class="mx-auto mt-2 max-w-sm text-sm font-semibold leading-6 text-slate-500">Coba ubah pencarian atau filter untuk menampilkan peserta kembali.</p>
            </div>
        </div>

        <div class="sticky bottom-[5.75rem] z-30 mt-5 rounded-3xl border border-emerald-200 bg-white/95 p-3 shadow-2xl shadow-emerald-950/12 backdrop-blur-xl lg:bottom-4">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div class="min-w-0">
                    <p class="text-sm font-black text-slate-950" data-membership-dirty-label>Belum ada perubahan</p>
                    <p class="mt-1 text-xs font-semibold leading-5 text-slate-500">Save Membership akan menjalankan perubahan yang Anda pilih pada layar ini.</p>
                </div>
                @if ($canManageMembership)
                    <x-button type="button" class="w-full sm:w-auto" data-membership-save>
                        <i data-lucide="save" class="h-4 w-4"></i>
                        Save Membership
                    </x-button>
                @else
                    <x-button type="button" class="w-full sm:w-auto" data-membership-save disabled>
                        <i data-lucide="save" class="h-4 w-4"></i>
                        Save Membership
                    </x-button>
                @endif
            </div>
        </div>
    </x-card>

    <x-card>
        <div class="mb-5 flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
            <div class="min-w-0">
                <p class="text-xs font-black uppercase text-slate-500">Audit Keanggotaan</p>
                <h2 class="text-lg font-black text-slate-950">Riwayat Keanggotaan Tersimpan</h2>
            </div>
            <p class="max-w-xl text-sm font-medium leading-6 text-slate-500">Tabel ini tetap tersedia untuk audit, detail, dan kompatibilitas CRUD existing.</p>
        </div>

        <div class="mb-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-[minmax(0,1fr)_240px_240px_180px_auto] xl:items-end">
            <div>
                <x-label for="keanggotaan-halaqoh-search" value="Pencarian" />
                <x-input id="keanggotaan-halaqoh-search" class="mt-2" type="search" placeholder="Cari peserta, halaqoh, atau guru" data-keanggotaan-halaqoh-search />
            </div>

            <div>
                <x-label for="keanggotaan-halaqoh-participant-filter" value="Peserta" />
                <select id="keanggotaan-halaqoh-participant-filter" data-keanggotaan-halaqoh-participant-filter class="mt-2 block min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20">
                    <option value="">Semua peserta</option>
                    @foreach ($membershipCandidates as $candidate)
                        <option value="{{ $candidate['participant_id'] }}">{{ $candidate['name'] }}{{ $candidate['username'] ? ' (@'.$candidate['username'].')' : ' (riwayat lama)' }}</option>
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
