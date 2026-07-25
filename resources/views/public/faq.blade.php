@extends('layouts.public')

@section('title', 'FAQ - HAQU')

@section('content')
    <section class="border-b border-emerald-100 bg-emerald-50 py-12 sm:py-16">
        <div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8">
            <p class="text-sm font-black uppercase tracking-[0.14em] text-emerald-700">Pusat Informasi</p>
            <h1 class="mt-3 text-3xl font-black text-emerald-950 sm:text-5xl">Pertanyaan Umum</h1>
            <p class="mt-4 max-w-2xl text-base font-medium leading-7 text-slate-600">Jawaban singkat mengenai pendaftaran dan pembelajaran HAQU.</p>
        </div>
    </section>

    <section data-faq-display-region class="py-12 sm:py-16">
        <div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-end">
                <div class="min-w-0 flex-1">
                    <x-label for="public-faq-search" value="Cari pertanyaan" />
                    <x-input id="public-faq-search" class="mt-2 min-h-12" type="search" placeholder="Cari pertanyaan atau jawaban" data-faq-display-search />
                </div>
                <button type="button" data-faq-display-reset class="inline-flex min-h-12 items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 text-sm font-black text-slate-700 hover:bg-emerald-50 hover:text-emerald-800 focus:outline-none focus:ring-2 focus:ring-emerald-600">
                    <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                    Reset
                </button>
            </div>

            <p class="mt-4 text-xs font-bold text-slate-500">
                <span data-faq-visible-count>{{ $faqItems->count() }}</span> dari <span data-faq-total-count>{{ $faqItems->count() }}</span> pertanyaan
            </p>

            <div data-faq-list class="mt-6 divide-y divide-slate-200 border-y border-slate-200">
                @foreach ($faqItems as $faq)
                    <article data-faq-card data-faq-search="{{ \Illuminate\Support\Str::lower($faq->question . ' ' . $faq->answer) }}" class="min-w-0 py-6">
                        <h2 class="flex min-w-0 gap-3 text-base font-black text-slate-950 sm:text-lg">
                            <i data-lucide="circle-help" class="mt-0.5 h-5 w-5 shrink-0 text-emerald-700"></i>
                            <span class="break-words">{{ $faq->question }}</span>
                        </h2>
                        <p class="mt-3 whitespace-pre-line break-words pl-8 text-sm font-medium leading-7 text-slate-600">{{ $faq->answer }}</p>
                    </article>
                @endforeach
            </div>

            <div data-faq-display-empty @class(['hidden' => $faqItems->isNotEmpty(), 'mt-8 border-y border-dashed border-emerald-200 py-12 text-center'])>
                <i data-lucide="message-circle-question" class="mx-auto h-8 w-8 text-emerald-700"></i>
                <p class="mt-3 text-sm font-bold text-slate-600">FAQ belum tersedia.</p>
            </div>

            <div data-faq-no-result class="mt-8 hidden border-y border-dashed border-slate-200 py-12 text-center">
                <i data-lucide="search-x" class="mx-auto h-8 w-8 text-slate-400"></i>
                <p class="mt-3 text-sm font-bold text-slate-600">Pertanyaan tidak ditemukan.</p>
            </div>
        </div>
    </section>
@endsection
