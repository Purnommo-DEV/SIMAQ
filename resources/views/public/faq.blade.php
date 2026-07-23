@extends('layouts.public')

@section('title', 'FAQ - HAQU')

@section('content')
    {{-- =========================================================
        HERO FAQ
    ========================================================== --}}
    <section class="relative overflow-hidden border-b border-emerald-100 bg-gradient-to-br from-emerald-50 via-white to-cyan-50 py-14 sm:py-20">
        <div class="pointer-events-none absolute -left-20 top-0 h-64 w-64 rounded-full bg-emerald-200/40 blur-3xl"></div>
        <div class="pointer-events-none absolute -right-20 bottom-0 h-64 w-64 rounded-full bg-cyan-200/40 blur-3xl"></div>

        <div class="relative mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="max-w-3xl">
                <div class="inline-flex items-center gap-2 rounded-full bg-emerald-600 px-3 py-2 text-white shadow-lg shadow-emerald-500/20">
                    <span class="flex h-6 w-6 items-center justify-center rounded-full bg-white/15">
                        <svg
                            xmlns="http://www.w3.org/2000/svg"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            class="h-3.5 w-3.5"
                            aria-hidden="true"
                        >
                            <path d="M21 12a8.4 8.4 0 0 1-9 8 9.5 9.5 0 0 1-4.3-1L3 21l1.3-4A8.6 8.6 0 0 1 3 12a8.4 8.4 0 0 1 9-8 8.4 8.4 0 0 1 9 8Z" />
                            <path d="M9.75 9a2.25 2.25 0 1 1 3.8 1.63C12.72 11.42 12 11.8 12 13" />
                            <path d="M12 16h.01" />
                        </svg>
                    </span>

                    <span class="text-[11px] font-extrabold uppercase tracking-[0.14em]">
                        Pusat Informasi
                    </span>
                </div>

                <h1 class="mt-5 font-serif text-4xl font-black leading-tight tracking-tight text-slate-950 sm:text-5xl">
                    Pertanyaan
                    <span class="bg-gradient-to-r from-emerald-600 via-teal-500 to-cyan-500 bg-clip-text text-transparent">
                        Umum
                    </span>
                </h1>

                <p class="mt-5 max-w-2xl text-base leading-8 text-slate-600">
                    Informasi resmi mengenai pendaftaran, jadwal, pembelajaran,
                    kehadiran, dan program HAQU.
                </p>
            </div>
        </div>
    </section>

    {{-- =========================================================
        FAQ SEARCH & LIST
    ========================================================== --}}
    <section
        data-faq-display-region
        class="relative overflow-hidden bg-white py-12 sm:py-16 lg:py-20"
    >
        <div class="pointer-events-none absolute -left-32 top-20 h-72 w-72 rounded-full bg-emerald-100/60 blur-3xl"></div>
        <div class="pointer-events-none absolute -right-32 bottom-20 h-72 w-72 rounded-full bg-cyan-100/60 blur-3xl"></div>

        <div class="relative mx-auto max-w-5xl px-4 sm:px-6 lg:px-8">
            {{-- Search --}}
            <div class="rounded-2xl border border-emerald-100 bg-white p-4 shadow-xl shadow-emerald-900/5 sm:p-5">
                <div class="grid gap-3 sm:grid-cols-[minmax(0,1fr)_auto] sm:items-end">
                    <div class="min-w-0">
                        <x-label
                            for="public-faq-search"
                            value="Cari FAQ"
                        />

                        <div class="relative mt-2">
                            <i
                                data-lucide="search"
                                class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"
                            ></i>

                            <x-input
                                id="public-faq-search"
                                type="search"
                                class="min-h-12 w-full rounded-xl border-slate-200 pl-10 pr-4 focus:border-emerald-500 focus:ring-emerald-500"
                                placeholder="Cari pertanyaan atau jawaban"
                                data-faq-display-search
                            />
                        </div>
                    </div>

                    <button
                        type="button"
                        data-faq-display-reset
                        class="inline-flex min-h-12 items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-5 text-sm font-bold text-slate-700 transition hover:border-emerald-200 hover:bg-emerald-50 hover:text-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-600"
                    >
                        <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                        Reset
                    </button>
                </div>

                <div class="mt-4 flex items-center gap-2 text-xs font-bold text-slate-500">
                    <span class="flex h-7 min-w-7 items-center justify-center rounded-full bg-emerald-50 px-2 text-emerald-700">
                        <span data-faq-visible-count>
                            {{ $faqItems->count() }}
                        </span>
                    </span>

                    <span>dari</span>

                    <span data-faq-total-count>
                        {{ $faqItems->count() }}
                    </span>

                    <span>pertanyaan ditampilkan</span>
                </div>
            </div>

            {{-- FAQ list --}}
            <div data-faq-list class="mt-7 grid gap-3">
                @foreach ($faqItems as $faq)
                    <article
                        data-faq-card
                        data-faq-search="{{ \Illuminate\Support\Str::lower($faq->question . ' ' . $faq->answer) }}"
                        class="group min-w-0 overflow-hidden rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition duration-300 hover:-translate-y-0.5 hover:border-emerald-200 hover:shadow-xl hover:shadow-emerald-900/5 sm:p-6"
                    >
                        <div class="flex items-start gap-4">
                            {{-- Inline SVG FAQ icon --}}
                            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-emerald-50 to-teal-50 text-emerald-700 ring-1 ring-emerald-100 transition duration-300 group-hover:scale-105 group-hover:bg-emerald-100">
                                <svg
                                    xmlns="http://www.w3.org/2000/svg"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="2"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    class="h-5 w-5"
                                    aria-hidden="true"
                                >
                                    <path d="M21 12a8.4 8.4 0 0 1-9 8 9.5 9.5 0 0 1-4.3-1L3 21l1.3-4A8.6 8.6 0 0 1 3 12a8.4 8.4 0 0 1 9-8 8.4 8.4 0 0 1 9 8Z" />
                                    <path d="M9.75 9a2.25 2.25 0 1 1 3.8 1.63C12.72 11.42 12 11.8 12 13" />
                                    <path d="M12 16h.01" />
                                </svg>
                            </span>

                            <div class="min-w-0 flex-1">
                                <h2 class="break-words text-base font-extrabold leading-7 text-slate-950 sm:text-lg">
                                    {{ $faq->question }}
                                </h2>

                                <p class="mt-3 whitespace-pre-line break-words text-sm leading-7 text-slate-600">
                                    {{ $faq->answer }}
                                </p>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>

            {{-- Empty data --}}
            <div
                data-faq-display-empty
                @class([
                    'hidden' => $faqItems->isNotEmpty(),
                    'mt-7 rounded-2xl border border-dashed border-emerald-200 bg-emerald-50/50 px-6 py-12 text-center' => true,
                ])
            >
                <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-white text-emerald-700 shadow-sm ring-1 ring-emerald-100">
                    <svg
                        xmlns="http://www.w3.org/2000/svg"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        class="h-6 w-6"
                        aria-hidden="true"
                    >
                        <path d="M21 12a8.4 8.4 0 0 1-9 8 9.5 9.5 0 0 1-4.3-1L3 21l1.3-4A8.6 8.6 0 0 1 3 12a8.4 8.4 0 0 1 9-8 8.4 8.4 0 0 1 9 8Z" />
                        <path d="M9.75 9a2.25 2.25 0 1 1 3.8 1.63C12.72 11.42 12 11.8 12 13" />
                        <path d="M12 16h.01" />
                    </svg>
                </span>

                <p class="mt-4 text-sm font-semibold text-slate-600">
                    FAQ belum tersedia.
                </p>
            </div>

            {{-- No search result --}}
            <div
                data-faq-no-result
                class="mt-7 hidden rounded-2xl border border-dashed border-slate-200 bg-slate-50 px-6 py-12 text-center"
            >
                <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-white text-slate-400 shadow-sm ring-1 ring-slate-200">
                    <i data-lucide="search" class="h-6 w-6"></i>
                </span>

                <p class="mt-4 text-sm font-semibold text-slate-600">
                    Pertanyaan tidak ditemukan.
                </p>

                <button
                    type="button"
                    data-faq-display-reset
                    class="mt-5 inline-flex min-h-10 items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 text-sm font-bold text-white transition hover:bg-emerald-700"
                >
                    <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                    Reset pencarian
                </button>
            </div>
        </div>
    </section>
@endsection