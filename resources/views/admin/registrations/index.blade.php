@extends('layouts.app')

@section('title', 'Pendaftaran Masuk - HAQU')
@section('page-title', 'Pendaftaran Masuk')

@section('content')
    <x-page-header
        title="Pendaftaran Masuk"
        subtitle="Review pendaftaran publik sebelum akun User dan keanggotaan halaqoh diaktifkan."
    />

    <div class="mb-6 grid min-w-0 grid-cols-1 gap-3 min-[390px]:grid-cols-3">
        @foreach ($statuses as $status)
            @php
                $tone = match ($status) {
                    \App\Enums\PublicRegistrationStatus::Approved => 'border-emerald-200 bg-emerald-50 text-emerald-950',
                    \App\Enums\PublicRegistrationStatus::Rejected => 'border-red-200 bg-red-50 text-red-950',
                    default => 'border-amber-200 bg-amber-50 text-amber-950',
                };
            @endphp
            <button type="button" data-registration-status-chip="{{ $status->value }}" class="min-h-20 rounded-lg border p-4 text-left transition hover:shadow-sm {{ $tone }}">
                <span class="text-xs font-black uppercase">{{ $status->label() }}</span>
                <span class="mt-1 block text-2xl font-black">{{ $statusCounts[$status->value] ?? 0 }}</span>
            </button>
        @endforeach
    </div>

    <x-card>
        <div class="mb-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-[minmax(0,1fr)_180px_180px_240px_auto] xl:items-end">
            <div>
                <x-label for="registration-search" value="Pencarian" />
                <x-input id="registration-search" class="mt-2" type="search" placeholder="Cari nama, username, WhatsApp, atau halaqoh" data-registration-search />
            </div>
            <div>
                <x-label for="registration-status-filter" value="Status" />
                <select id="registration-status-filter" data-registration-status-filter class="mt-2 block min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20">
                    <option value="">Semua status</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status->value }}">{{ $status->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <x-label for="registration-gender-filter" value="Jenis Kelamin" />
                <select id="registration-gender-filter" data-registration-gender-filter class="mt-2 block min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20">
                    <option value="">Semua</option>
                    @foreach ($genders as $gender)
                        <option value="{{ $gender->value }}">{{ $gender === \App\Enums\MemberGender::Male ? 'Ikhwan' : 'Akhwat' }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <x-label for="registration-group-filter" value="Halaqoh" />
                <select id="registration-group-filter" data-registration-group-filter class="mt-2 block min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20">
                    <option value="">Semua halaqoh</option>
                    @foreach ($groups as $group)
                        <option value="{{ $group->id }}">{{ $group->name }}</option>
                    @endforeach
                </select>
            </div>
            <x-button type="button" variant="secondary" data-registration-reset-filter>
                <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                Reset
            </x-button>
        </div>

        <div class="overflow-hidden">
            <table
                id="registration-table"
                class="w-full"
                data-datatable-url="{{ route('registrations.datatable') }}"
                data-show-url-template="{{ route('registrations.show', ['publicRegistration' => '__ID__']) }}"
                data-approve-url-template="{{ route('registrations.approve', ['publicRegistration' => '__ID__']) }}"
                data-reject-url-template="{{ route('registrations.reject', ['publicRegistration' => '__ID__']) }}"
            >
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Nama</th>
                        <th>Username</th>
                        <th>Jenis Kelamin</th>
                        <th>WhatsApp</th>
                        <th>Halaqoh</th>
                        <th>Status</th>
                        <th>Dikirim</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </x-card>

    @include('admin.registrations.partials.show-modal')
    @include('admin.registrations.partials.approve-modal')
    @include('admin.registrations.partials.reject-modal')
@endsection
