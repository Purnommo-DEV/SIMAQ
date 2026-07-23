@extends('layouts.app')

@section('title', 'FAQ - HAQU')
@section('page-title', 'FAQ')

@php
    $totalFaqs = $faqGroups->flatten(1)->count();
    $displayFaqs = $faqGroups->flatten(1);
@endphp

@section('content')
    <x-page-header
        title="FAQ"
        subtitle="Knowledge base resmi untuk pertanyaan operasional halaqoh."
    >
        <x-slot:actions>
            @can('create', \App\Models\Faq::class)
                <x-button type="button" data-modal-open="faq-create-modal">
                    <i data-lucide="plus" class="h-4 w-4"></i>
                    Tambah FAQ
                </x-button>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <section data-faq-display-region class="space-y-5">
        <div class="sticky top-[4.5rem] z-20 rounded-3xl border border-white/80 bg-white/92 p-3 shadow-xl shadow-slate-950/8 backdrop-blur-xl sm:top-[5rem] sm:p-4 lg:top-[5.5rem]">
            <div class="grid gap-3 lg:grid-cols-[minmax(0,1fr)_auto] lg:items-end">
                <div>
                    <x-label for="faq-display-search" value="Cari FAQ" />
                    <div class="relative mt-2">
                        <i data-lucide="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                        <x-input id="faq-display-search" type="search" class="pl-10" placeholder="Cari pertanyaan atau jawaban" data-faq-display-search />
                    </div>
                </div>

                <x-button type="button" variant="secondary" data-faq-display-reset>
                    <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                    Reset
                </x-button>
            </div>

            <div class="mt-3 flex flex-wrap items-center gap-2 text-xs font-bold text-slate-500">
                <x-badge variant="primary">
                    <span data-faq-visible-count>{{ $totalFaqs }}</span>/<span data-faq-total-count>{{ $totalFaqs }}</span> pertanyaan
                </x-badge>
                <span>Hanya FAQ aktif yang ditampilkan di daftar pengetahuan.</span>
            </div>
        </div>

        <div data-faq-display-empty @class(['hidden' => $totalFaqs > 0])>
            <x-empty-state
                icon="info"
                title="Belum ada FAQ aktif"
                description="FAQ akan tampil di sini setelah administrator menambahkan dan mengaktifkan konten."
            >
                @can('create', \App\Models\Faq::class)
                    <x-slot:actions>
                        <x-button type="button" data-modal-open="faq-create-modal">
                            <i data-lucide="plus" class="h-4 w-4"></i>
                            Tambah FAQ
                        </x-button>
                    </x-slot:actions>
                @endcan
            </x-empty-state>
        </div>

        <div data-faq-no-result class="hidden">
            <x-empty-state
                icon="search"
                title="FAQ tidak ditemukan"
                description="Coba gunakan kata kunci lain untuk menampilkan pertanyaan yang sesuai."
            />
        </div>

        <div data-faq-list class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm divide-y divide-slate-200">
            @foreach ($displayFaqs as $faq)
                @php
                    $searchText = \Illuminate\Support\Str::lower($faq->question.' '.$faq->answer);
                    $answerLines = preg_split('/\r\n|\r|\n/', $faq->answer) ?: [];
                @endphp

                <article
                    data-faq-card
                    data-faq-search="{{ $searchText }}"
                    class="min-w-0 p-4 sm:p-5"
                >
                    <div class="flex min-w-0 items-start gap-3">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-emerald-50 text-emerald-700" aria-hidden="true">
                            <i data-lucide="circle-help" class="h-4 w-4"></i>
                        </span>
                        <div class="min-w-0 flex-1">
                            <h2 class="break-words text-sm font-black leading-6 text-slate-950 sm:text-base">{{ $faq->question }}</h2>
                            <div class="mt-2 text-sm font-medium leading-7 text-slate-700">
                            @foreach ($answerLines as $line)
                                @if (trim($line) === '')
                                    <div class="h-2"></div>
                                @else
                                    <p class="break-words">{{ $line }}</p>
                                @endif
                            @endforeach
                            </div>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    </section>

    @if ($canManageFaq)
        <x-card class="mt-8">
            <div class="mb-5 flex flex-col gap-3 lg:flex-row lg:items-end lg:justify-between">
                <div class="min-w-0">
                    <p class="text-sm font-black uppercase text-emerald-700">FAQ Management</p>
                    <h2 class="mt-1 text-xl font-black text-slate-950">Kelola Konten FAQ</h2>
                    <p class="mt-1 text-sm font-medium text-slate-500">Atur pertanyaan, kategori, status, dan urutan tampil knowledge base.</p>
                </div>

                <x-button type="button" data-modal-open="faq-create-modal">
                    <i data-lucide="plus" class="h-4 w-4"></i>
                    Tambah FAQ
                </x-button>
            </div>

            <div class="mb-5 grid gap-3 lg:grid-cols-[minmax(0,1fr)_220px_180px_auto] lg:items-end">
                <div>
                    <x-label for="faq-table-search" value="Pencarian" />
                    <x-input id="faq-table-search" class="mt-2" type="search" placeholder="Cari pertanyaan, jawaban, atau kategori" data-faq-table-search />
                </div>

                <div>
                    <x-label for="faq-category-filter" value="Kategori" />
                    <select id="faq-category-filter" data-faq-category-filter class="mt-2 block min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20">
                        <option value="">Semua kategori</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category }}">{{ $category }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <x-label for="faq-status-filter" value="Status" />
                    <select id="faq-status-filter" data-faq-status-filter class="mt-2 block min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20">
                        <option value="">Semua status</option>
                        @foreach ($statuses as $status)
                            <option value="{{ $status->value }}">{{ $status->label() }}</option>
                        @endforeach
                    </select>
                </div>

                <x-button type="button" variant="secondary" data-faq-table-reset>
                    <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                    Reset
                </x-button>
            </div>

            <div class="overflow-hidden">
                <table
                    id="faq-table"
                    class="w-full"
                    data-datatable-url="{{ route('faq.datatable') }}"
                    data-show-url-template="{{ route('faq.show', ['faq' => '__ID__']) }}"
                    data-update-url-template="{{ route('faq.update', ['faq' => '__ID__']) }}"
                    data-destroy-url-template="{{ route('faq.destroy', ['faq' => '__ID__']) }}"
                    data-toggle-url-template="{{ route('faq.toggle-status', ['faq' => '__ID__']) }}"
                    data-move-up-url-template="{{ route('faq.move-up', ['faq' => '__ID__']) }}"
                    data-move-down-url-template="{{ route('faq.move-down', ['faq' => '__ID__']) }}"
                >
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Pertanyaan</th>
                            <th>Kategori</th>
                            <th>Urutan</th>
                            <th>Status</th>
                            <th>Ringkasan Jawaban</th>
                            <th>Diubah Oleh</th>
                            <th>Diubah</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </x-card>

        @include('settings.faq.partials.create-modal')
        @include('settings.faq.partials.edit-modal')
    @endif

    @include('settings.faq.partials.show-modal')
@endsection
