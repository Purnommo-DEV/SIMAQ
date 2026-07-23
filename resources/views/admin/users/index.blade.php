@extends('layouts.app')

@section('title', 'User Management - HAQU')
@section('page-title', 'User Management')

@section('content')
    <x-page-header
        title="User Management"
        subtitle="Satu pusat data untuk Super Administrator, Administrator, Guru, dan Peserta."
    >
        <x-slot:actions>
            @can('create', \App\Models\User::class)
                <x-button type="button" data-modal-open="user-create-modal">
                    <i data-lucide="user-plus" class="h-4 w-4"></i>
                    Tambah User
                </x-button>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <x-card class="overflow-visible">
        <div data-user-filter-toolbar class="sticky top-[3.75rem] z-20 -mx-5 mb-5 border-b border-slate-200/80 bg-white/95 px-5 pb-4 pt-1 shadow-sm shadow-slate-950/5 backdrop-blur-xl sm:top-[4.25rem] sm:-mx-6 sm:px-6 lg:top-20">
            <div class="mb-5">
                <p class="text-xs font-black uppercase text-slate-500">Filter Role</p>
                <div class="mt-2 flex min-w-0 flex-wrap gap-2" role="group" aria-label="Filter cepat role user">
                    <button type="button" data-user-role-chip="" data-role-code="" aria-pressed="true" class="inline-flex min-h-11 items-center rounded-full bg-slate-950 px-4 py-2 text-sm font-bold text-white ring-1 ring-slate-950 transition">
                        Semua
                    </button>
                    @foreach ($roles as $role)
                        <button type="button" data-user-role-chip="{{ $role->id }}" data-role-code="{{ $role->code }}" aria-pressed="false" class="inline-flex min-h-11 items-center rounded-full bg-white px-4 py-2 text-sm font-bold text-slate-600 ring-1 ring-slate-200 transition hover:bg-emerald-50 hover:text-emerald-800">
                            {{ \App\Enums\RoleCode::tryFrom($role->code)?->managementLabel() ?? $role->name }}
                        </button>
                    @endforeach
                </div>
            </div>

            <div class="grid gap-3 lg:grid-cols-[minmax(0,1fr)_220px_220px_auto] lg:items-end">
                <div>
                    <x-label for="user-search" value="Pencarian" />
                    <x-input id="user-search" class="mt-2" type="search" placeholder="Cari nama, username, email, atau nomor HP" data-user-search />
                </div>

                <div>
                    <x-label for="user-role-filter" value="Role" />
                    <select id="user-role-filter" data-user-role-filter class="mt-2 block min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20">
                        <option value="" data-role-code="">Semua role</option>
                        @foreach ($roles as $role)
                            <option value="{{ $role->id }}" data-role-code="{{ $role->code }}">{{ \App\Enums\RoleCode::tryFrom($role->code)?->managementLabel() ?? $role->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <x-label for="user-status-filter" value="Status" />
                    <select id="user-status-filter" data-user-status-filter class="mt-2 block min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20">
                        <option value="">Semua status</option>
                        @foreach ($statuses as $status)
                            <option value="{{ $status->value }}">{{ $status->label() }}</option>
                        @endforeach
                    </select>
                </div>

                <x-button type="button" variant="secondary" data-user-reset-filter>
                    <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                    Reset
                </x-button>
            </div>
        </div>

        <div class="overflow-hidden">
            <table
                id="user-table"
                class="w-full"
                data-datatable-url="{{ route('users.datatable') }}"
                data-show-url-template="{{ route('users.show', ['user' => '__ID__']) }}"
                data-update-url-template="{{ route('users.update', ['user' => '__ID__']) }}"
                data-destroy-url-template="{{ route('users.destroy', ['user' => '__ID__']) }}"
                data-activate-url-template="{{ route('users.activate', ['user' => '__ID__']) }}"
                data-reset-password-url-template="{{ route('users.reset-password', ['user' => '__ID__']) }}"
            >
                <thead>
                    <tr>
                        <th>Foto</th>
                        <th>Nama</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Nomor HP</th>
                        <th>Dibuat</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </x-card>

    @include('admin.users.partials.create-modal')
    @include('admin.users.partials.edit-modal')
    @include('admin.users.partials.show-modal')
    @include('admin.users.partials.reset-password-modal')
@endsection
