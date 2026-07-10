@extends('layouts.app')

@section('title', 'Role Management - SIMAQ')
@section('page-title', 'Role Management')

@section('content')
    <x-page-header
        title="Role Management"
        subtitle="Kelola role dan permission SIMAQ."
    >
        <x-slot:actions>
            @can('create', \App\Models\Role::class)
                <x-button type="button" data-modal-open="role-create-modal">
                    <i data-lucide="shield-plus" class="h-4 w-4"></i>
                    Tambah Role
                </x-button>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <x-card>
        <div class="mb-5 grid gap-3 sm:grid-cols-[minmax(0,1fr)_auto] sm:items-end">
            <div>
                <x-label for="role-search" value="Pencarian" />
                <x-input id="role-search" class="mt-2" type="search" placeholder="Cari nama, kode, atau deskripsi" data-role-search />
            </div>

            <x-button type="button" variant="secondary" data-role-reset-filter>
                <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                Reset
            </x-button>
        </div>

        <div class="overflow-hidden">
            <table
                id="role-table"
                class="w-full"
                data-datatable-url="{{ route('roles.datatable') }}"
                data-show-url-template="{{ route('roles.show', ['role' => '__ID__']) }}"
                data-update-url-template="{{ route('roles.update', ['role' => '__ID__']) }}"
                data-destroy-url-template="{{ route('roles.destroy', ['role' => '__ID__']) }}"
            >
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Role</th>
                        <th>Deskripsi</th>
                        <th>Permission</th>
                        <th>User</th>
                        <th>Dibuat</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </x-card>

    @include('admin.roles.partials.create-modal')
    @include('admin.roles.partials.edit-modal')
    @include('admin.roles.partials.show-modal')
@endsection
