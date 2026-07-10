@extends('layouts.app')

@section('title', 'User Management - SIMAQ')
@section('page-title', 'User Management')

@section('content')
    <x-page-header
        title="User Management"
        subtitle="Kelola akun pengguna, role, status, dan akses guru."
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

    <x-card>
        <div class="mb-5 grid gap-3 lg:grid-cols-[minmax(0,1fr)_220px_220px_auto] lg:items-end">
            <div>
                <x-label for="user-search" value="Pencarian" />
                <x-input id="user-search" class="mt-2" type="search" placeholder="Cari nama, username, email, role, atau guru" data-user-search />
            </div>

            <div>
                <x-label for="user-role-filter" value="Role" />
                <select id="user-role-filter" data-user-role-filter class="mt-2 block min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20">
                    <option value="">Semua role</option>
                    @foreach ($roles as $role)
                        <option value="{{ $role->id }}">{{ $role->name }}</option>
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
                        <th>No</th>
                        <th>Nama</th>
                        <th>Username</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Guru</th>
                        <th>Status</th>
                        <th>Login Terakhir</th>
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
