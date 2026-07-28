@extends('layouts.app')

@section('title', 'Kutipan Islami - HAQU')
@section('page-title', 'Kutipan Islami')

@section('content')
    <x-page-header
        title="Kutipan Islami"
        subtitle="Kelola inspirasi pembelajaran yang tampil privat pada dashboard Guru dan User."
    >
        <x-slot:actions>
            @can('create', \App\Models\IslamicQuote::class)
                <x-button type="button" data-modal-open="islamic-quote-create-modal">
                    <i data-lucide="plus" class="h-4 w-4"></i>
                    Tambah Kutipan
                </x-button>
            @endcan
        </x-slot:actions>
    </x-page-header>

    @if ($canUpdateDisplayMode)
        <x-card class="mb-6">
            <div class="flex min-w-0 flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                <div class="min-w-0">
                    <p class="text-xs font-black uppercase tracking-wide text-emerald-700">Preferensi Tampilan</p>
                    <h2 class="mt-1 text-lg font-black text-slate-950">Pilih sumber inspirasi dashboard</h2>
                    <p class="mt-1 break-words text-sm font-medium leading-6 text-slate-500">Mode ini berlaku untuk satu kutipan aktif setiap hari.</p>
                </div>

                <form method="POST" class="flex min-w-0 flex-col gap-2 sm:flex-row sm:items-center" data-islamic-quote-display-mode-form action="{{ route('islamic-quotes.display-mode') }}">
                    @csrf
                    @method('PUT')
                    <label class="sr-only" for="islamic-quote-display-mode">Mode tampilan</label>
                    <select id="islamic-quote-display-mode" name="display_mode" class="min-h-11 min-w-0 rounded-2xl border border-slate-300 bg-white px-3.5 py-2 text-sm font-bold text-slate-800 shadow-sm focus:border-emerald-500 focus:outline-none focus:ring-4 focus:ring-emerald-500/15">
                        @foreach ($displayModes as $mode)
                            <option value="{{ $mode->value }}" @selected($displayMode === $mode)>{{ $mode->label() }}</option>
                        @endforeach
                    </select>
                    <x-button type="submit">
                        <i data-lucide="save" class="h-4 w-4"></i>
                        Simpan Mode
                    </x-button>
                </form>
            </div>
        </x-card>
    @endif

    <x-card>
        <div class="mb-5 grid min-w-0 gap-3 sm:grid-cols-2 xl:grid-cols-[minmax(0,1fr)_220px_180px_auto] xl:items-end">
            <div>
                <x-label for="islamic-quote-search" value="Pencarian" />
                <x-input id="islamic-quote-search" class="mt-2" type="search" placeholder="Cari judul, teks, atau referensi" data-islamic-quote-search />
            </div>

            <div>
                <x-label for="islamic-quote-category-filter" value="Kategori" />
                <select id="islamic-quote-category-filter" data-islamic-quote-category-filter class="mt-2 block min-h-11 w-full rounded-2xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm focus:border-emerald-600 focus:outline-none focus:ring-4 focus:ring-emerald-500/15">
                    <option value="">Semua kategori</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->value }}">{{ $category->label() }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <x-label for="islamic-quote-status-filter" value="Status" />
                <select id="islamic-quote-status-filter" data-islamic-quote-status-filter class="mt-2 block min-h-11 w-full rounded-2xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm focus:border-emerald-600 focus:outline-none focus:ring-4 focus:ring-emerald-500/15">
                    <option value="">Semua status</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status->value }}">{{ $status->label() }}</option>
                    @endforeach
                </select>
            </div>

            <x-button type="button" variant="secondary" data-islamic-quote-reset-filter>
                <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                Reset
            </x-button>
        </div>

        <div class="overflow-hidden">
            <table
                id="islamic-quote-table"
                class="w-full"
                data-datatable-url="{{ route('islamic-quotes.datatable') }}"
                data-show-url-template="{{ route('islamic-quotes.show', ['islamicQuote' => '__ID__']) }}"
                data-update-url-template="{{ route('islamic-quotes.update', ['islamicQuote' => '__ID__']) }}"
                data-destroy-url-template="{{ route('islamic-quotes.destroy', ['islamicQuote' => '__ID__']) }}"
                data-toggle-url-template="{{ route('islamic-quotes.toggle-status', ['islamicQuote' => '__ID__']) }}"
            >
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Judul</th>
                        <th>Kutipan</th>
                        <th>Referensi</th>
                        <th>Kategori</th>
                        <th>Urutan</th>
                        <th>Status</th>
                        <th>Publikasi</th>
                        <th>Diubah Oleh</th>
                        <th>Diubah</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </x-card>

    @can('create', \App\Models\IslamicQuote::class)
        @include('master.islamic-quotes.partials.create-modal')
    @endcan
    @if (auth()->user()?->can('quote.update'))
        @include('master.islamic-quotes.partials.edit-modal')
    @endif
    @include('master.islamic-quotes.partials.show-modal')
@endsection
