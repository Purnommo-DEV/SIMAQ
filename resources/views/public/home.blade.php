@extends('layouts.public')

@section('title', 'HAQU - Platform Pembelajaran Al-Qur\'an Masjid Ummuh')

@section('content')
    <section
        class="relative isolate min-h-[34rem] overflow-hidden bg-emerald-950 sm:min-h-[38rem]"
        style="background-image: url('{{ asset('images/haqu-hero-halaqah.webp') }}'); background-size: cover; background-position: center;"
    >
        <div class="absolute inset-0 bg-emerald-950/65" aria-hidden="true"></div>
        <div class="relative mx-auto flex min-h-[34rem] max-w-7xl items-end px-4 pb-14 pt-24 sm:min-h-[38rem] sm:px-6 sm:pb-20 lg:px-8">
            <div class="max-w-3xl text-white">
                <p class="text-sm font-black uppercase tracking-[0.18em] text-amber-300">Masjid Ummuh</p>
                <h1 class="mt-4 text-5xl font-black leading-none sm:text-7xl">HAQU</h1>
                <p class="mt-5 max-w-xl text-xl font-bold leading-8 text-emerald-50 sm:text-2xl">Platform Pembelajaran Al-Qur'an</p>
                <p class="mt-4 max-w-2xl text-sm font-semibold leading-7 text-emerald-50/85 sm:text-base">Ruang belajar yang membantu jamaah mengikuti halaqoh secara teratur, bersama guru, dan berkelanjutan.</p>
                <a href="{{ route('public.registration') }}" data-public-link class="mt-8 inline-flex min-h-12 items-center justify-center gap-2 rounded-xl bg-amber-300 px-5 text-sm font-black text-emerald-950 shadow-xl shadow-emerald-950/30 transition hover:bg-amber-200 focus:outline-none focus:ring-4 focus:ring-amber-200/50">
                    <i data-lucide="user-plus" class="h-5 w-5"></i>
                    Daftar Sekarang
                </a>
            </div>
        </div>
    </section>

    <section class="border-b border-emerald-100 bg-emerald-50/70 py-14 sm:py-20">
        <div class="mx-auto grid max-w-7xl gap-8 px-4 sm:px-6 lg:grid-cols-[minmax(0,0.8fr)_minmax(0,1.2fr)] lg:px-8">
            <div>
                <p class="text-sm font-black uppercase tracking-[0.14em] text-emerald-700">Tentang HAQU</p>
                <h2 class="mt-3 text-3xl font-black text-emerald-950 sm:text-4xl">Belajar dengan arah yang jelas.</h2>
            </div>
            <div class="max-w-2xl text-base font-medium leading-8 text-slate-600">
                <p>HAQU mendampingi pembelajaran Al-Qur'an melalui halaqoh rutin di Masjid Ummuh. Setiap pertemuan dipandu guru dan dicatat sebagai perjalanan belajar yang dapat dilanjutkan dari waktu ke waktu.</p>
                <p class="mt-4">Pilih jadwal yang sesuai, kirim pendaftaran, dan tim kami akan menghubungi Anda setelah data ditinjau.</p>
            </div>
        </div>
    </section>

    <section class="py-14 sm:py-20">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p class="text-sm font-black uppercase tracking-[0.14em] text-emerald-700">Jadwal Halaqoh</p>
                    <h2 class="mt-3 text-3xl font-black text-slate-950 sm:text-4xl">Temukan ruang belajar Anda.</h2>
                </div>
                <a href="{{ route('public.schedules') }}" data-public-link class="inline-flex min-h-11 items-center gap-2 text-sm font-black text-emerald-700 hover:text-emerald-900">
                    Lihat semua jadwal
                    <i data-lucide="arrow-right" class="h-4 w-4"></i>
                </a>
            </div>

            @if ($halaqohSchedules->isEmpty())
                <div class="mt-8 border-y border-dashed border-emerald-200 py-14 text-center">
                    <i data-lucide="calendar-x" class="mx-auto h-9 w-9 text-emerald-700"></i>
                    <p class="mt-4 text-sm font-bold text-slate-600">Jadwal halaqoh akan tampil di sini.</p>
                </div>
            @else
                <div class="mt-8 grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                    @foreach ($halaqohSchedules as $schedule)
                        <article class="min-w-0 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:border-emerald-200 hover:shadow-lg">
                            <div class="flex min-w-0 items-start justify-between gap-3">
                                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-emerald-100 text-emerald-800">
                                    <i data-lucide="book-open-check" class="h-5 w-5"></i>
                                </span>
                                <span class="inline-flex min-h-8 items-center gap-1.5 rounded-full bg-emerald-50 px-3 text-xs font-black text-emerald-800 ring-1 ring-emerald-600/10">
                                    <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                                    {{ $schedule['status'] }}
                                </span>
                            </div>
                            <h3 class="mt-5 break-words text-lg font-black text-slate-950">{{ $schedule['group_name'] }}</h3>
                            <dl class="mt-5 space-y-3 text-sm">
                                <div class="flex min-w-0 gap-3">
                                    <dt class="shrink-0 text-emerald-700"><i data-lucide="graduation-cap" class="h-4 w-4"></i><span class="sr-only">Guru</span></dt>
                                    <dd class="min-w-0 break-words font-bold text-slate-700">{{ $schedule['teacher_name'] }}</dd>
                                </div>
                                <div class="flex min-w-0 gap-3">
                                    <dt class="shrink-0 text-emerald-700"><i data-lucide="calendar-days" class="h-4 w-4"></i><span class="sr-only">Hari</span></dt>
                                    <dd class="min-w-0 break-words font-bold text-slate-700">{{ implode(' • ', $schedule['meeting_days']) }}</dd>
                                </div>
                                <div class="flex min-w-0 gap-3">
                                    <dt class="shrink-0 text-emerald-700"><i data-lucide="clock-3" class="h-4 w-4"></i><span class="sr-only">Waktu</span></dt>
                                    <dd class="min-w-0 break-words font-bold text-slate-700">{{ $schedule['meeting_time'] }}</dd>
                                </div>
                            </dl>
                        </article>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    <section class="border-y border-slate-200 bg-slate-50 py-14 sm:py-20">
        <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8">
            <div class="text-center">
                <p class="text-sm font-black uppercase tracking-[0.14em] text-emerald-700">FAQ</p>
                <h2 class="mt-3 text-3xl font-black text-slate-950">Pertanyaan umum</h2>
            </div>
            @if ($faqItems->isEmpty())
                <p class="mt-8 text-center text-sm font-semibold text-slate-600">FAQ belum tersedia.</p>
            @else
                <div class="mt-8 divide-y divide-slate-200 border-y border-slate-200">
                    @foreach ($faqItems as $faq)
                        <article class="py-6">
                            <h3 class="flex gap-3 text-base font-black text-slate-950">
                                <i data-lucide="circle-help" class="mt-0.5 h-5 w-5 shrink-0 text-emerald-700"></i>
                                <span class="break-words">{{ $faq->question }}</span>
                            </h3>
                            <p class="mt-3 whitespace-pre-line break-words pl-8 text-sm font-medium leading-7 text-slate-600">{{ $faq->answer }}</p>
                        </article>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    <section class="bg-emerald-950 py-14 text-white sm:py-20">
        <div class="mx-auto flex max-w-7xl flex-col gap-6 px-4 sm:flex-row sm:items-center sm:justify-between sm:px-6 lg:px-8">
            <div>
                <p class="text-sm font-black uppercase tracking-[0.14em] text-amber-300">Mulai belajar</p>
                <h2 class="mt-3 text-3xl font-black">Temukan halaqoh yang sesuai.</h2>
                <p class="mt-3 max-w-xl text-sm font-semibold leading-7 text-emerald-100">Kirim data pendaftaran dan tunggu konfirmasi dari tim HAQU.</p>
            </div>
            <a href="{{ route('public.registration') }}" data-public-link class="inline-flex min-h-12 shrink-0 items-center justify-center gap-2 rounded-xl bg-amber-300 px-5 text-sm font-black text-emerald-950 hover:bg-amber-200 focus:outline-none focus:ring-4 focus:ring-amber-200/50">
                <i data-lucide="user-plus" class="h-5 w-5"></i>
                Daftar Sekarang
            </a>
        </div>
    </section>
@endsection
