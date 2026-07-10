@extends('layouts.app')

@section('title', 'FAQ - SIMAQ')
@section('page-title', 'FAQ')

@php
    $totalFaqs = $faqGroups->flatten(1)->count();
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
            <div class="grid gap-3 lg:grid-cols-[minmax(0,1fr)_220px_auto] lg:items-end">
                <div>
                    <x-label for="faq-display-search" value="Cari FAQ" />
                    <div class="relative mt-2">
                        <i data-lucide="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                        <x-input id="faq-display-search" type="search" class="pl-10" placeholder="Cari pertanyaan, jawaban, atau kategori" data-faq-display-search />
                    </div>
                </div>

                <div>
                    <x-label for="faq-display-category" value="Kategori" />
                    <select id="faq-display-category" data-faq-display-category class="mt-2 block min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20">
                        <option value="">Semua kategori</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category }}">{{ $category }}</option>
                        @endforeach
                    </select>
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
                description="Coba gunakan kata kunci lain atau pilih kategori yang berbeda."
            />
        </div>

        <div data-faq-accordion-list class="space-y-6">
            @foreach ($faqGroups as $category => $faqs)
                <section data-faq-category-section data-category="{{ $category }}" class="space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div class="flex min-w-0 items-center gap-3">
                            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-emerald-100 text-emerald-700 shadow-sm ring-1 ring-emerald-200">
                                <i data-lucide="book-marked" class="h-5 w-5"></i>
                            </span>
                            <div class="min-w-0">
                                <h2 class="truncate text-base font-black text-slate-950">{{ $category }}</h2>
                                <p class="text-xs font-semibold text-slate-500">{{ $faqs->count() }} pertanyaan</p>
                            </div>
                        </div>
                        <x-badge variant="gold">{{ $category }}</x-badge>
                    </div>

                    <div class="grid gap-3">
                        @foreach ($faqs as $faq)
                            @php
                                $panelId = 'faq-panel-'.$faq->id;
                                $searchText = \Illuminate\Support\Str::lower($faq->question.' '.$faq->answer.' '.$faq->category);
                                $answerLines = preg_split('/\r\n|\r|\n/', $faq->answer) ?: [];
                            @endphp

                            <article
                                data-faq-card
                                data-category="{{ $faq->category }}"
                                data-faq-search="{{ $searchText }}"
                                class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm shadow-slate-950/5 transition hover:-translate-y-0.5 hover:border-emerald-200 hover:shadow-xl hover:shadow-emerald-900/8"
                            >
                                <button type="button" data-faq-accordion-trigger aria-expanded="false" aria-controls="{{ $panelId }}" class="flex min-h-16 w-full items-center justify-between gap-3 px-4 py-4 text-left focus:outline-none focus:ring-2 focus:ring-inset focus:ring-emerald-500 sm:px-5">
                                    <span class="min-w-0">
                                        <span class="block break-words text-sm font-black leading-6 text-slate-950 sm:text-base">{{ $faq->question }}</span>
                                        <span class="mt-1 inline-flex rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-bold text-emerald-700 ring-1 ring-emerald-600/15">{{ $faq->category }}</span>
                                    </span>
                                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl bg-slate-100 text-slate-600 transition" data-faq-chevron>
                                        <i data-lucide="chevron-down" class="h-5 w-5"></i>
                                    </span>
                                </button>

                                <div id="{{ $panelId }}" data-faq-accordion-panel data-faq-panel-state="closed" class="simaq-faq-panel">
                                    <div class="border-t border-slate-100 px-4 pb-5 pt-4 text-sm font-medium leading-7 text-slate-700 sm:px-5">
                                        @foreach ($answerLines as $line)
                                            @if (trim($line) === '')
                                                <div class="h-2"></div>
                                            @else
                                                <p class="break-words">{{ $line }}</p>
                                            @endif
                                        @endforeach
                                    </div>
                                </div>
                            </article>
                        @endforeach
                    </div>
                </section>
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
