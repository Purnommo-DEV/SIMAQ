@extends('layouts.public')

@section('title', 'Riwayat Belajar - HAQU')

@section('content')
    <section class="border-b border-emerald-100 bg-emerald-50 py-12 sm:py-16">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <p class="text-sm font-extrabold uppercase text-emerald-700">Portal Peserta</p>
            <h1 class="mt-3 text-3xl font-extrabold text-slate-950 sm:text-4xl">Riwayat Belajar</h1>
            <p class="mt-4 max-w-2xl text-base leading-7 text-slate-600">Akses catatan belajar pribadi menggunakan kode peserta dan nomor WhatsApp yang terdaftar.</p>
        </div>
    </section>

    <section class="py-12 sm:py-16">
        <div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8">
            <form action="{{ route('public.history.lookup') }}" method="POST" data-public-history-form class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
                @csrf
                <div class="grid gap-5 md:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_auto] md:items-end">
                    <div>
                        <x-label for="participant-code" value="Kode Peserta" required />
                        <x-input id="participant-code" class="mt-2 uppercase" type="text" name="participant_code" maxlength="40" required autocomplete="off" placeholder="HAQ-XXXX-XXXXXXXXXXXX" />
                    </div>
                    <div>
                        <x-label for="history-phone" value="Nomor WhatsApp" required />
                        <x-input id="history-phone" class="mt-2" type="tel" name="phone" maxlength="20" required autocomplete="tel" placeholder="08xxxxxxxxxx" />
                    </div>
                    <button type="submit" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-emerald-700 px-5 text-sm font-extrabold text-white hover:bg-emerald-800 focus:outline-none focus:ring-4 focus:ring-emerald-600/20">
                        <i data-lucide="search" class="h-4 w-4"></i>
                        Lihat Riwayat
                    </button>
                </div>
            </form>

            <section data-public-history-result class="mt-10 hidden" aria-live="polite">
                <div class="border-b border-slate-200 pb-6">
                    <p class="text-xs font-extrabold uppercase text-emerald-700">Peserta</p>
                    <h2 data-public-history-participant class="mt-2 break-words text-2xl font-extrabold text-slate-950"></h2>
                    <p data-public-history-meta class="mt-2 text-sm font-semibold text-slate-600"></p>
                </div>

                <div class="mt-8">
                    <h3 class="text-lg font-extrabold text-slate-950">Halaqah Aktif</h3>
                    <div data-public-history-memberships class="mt-4 grid gap-4 md:grid-cols-2"></div>
                    <div data-public-history-memberships-empty class="mt-4 hidden border-y border-slate-200 py-8 text-center text-sm font-semibold text-slate-500">Belum ada halaqah aktif.</div>
                </div>

                <div class="mt-10">
                    <h3 class="text-lg font-extrabold text-slate-950">Catatan Belajar</h3>
                    <div data-public-history-journals class="mt-4 space-y-4"></div>
                    <div data-public-history-journals-empty class="mt-4 hidden border-y border-slate-200 py-8 text-center text-sm font-semibold text-slate-500">Belum ada catatan belajar.</div>
                </div>
            </section>
        </div>
    </section>

    <template data-public-membership-template>
        <article class="min-w-0 rounded-2xl border border-emerald-100 bg-emerald-50 p-5">
            <p data-membership-group class="break-words text-base font-extrabold text-emerald-950"></p>
            <dl class="mt-4 space-y-3 text-sm">
                <div>
                    <dt class="font-bold text-slate-500">Guru</dt>
                    <dd data-membership-teacher class="mt-1 break-words font-semibold text-slate-800"></dd>
                </div>
                <div>
                    <dt class="font-bold text-slate-500">Jadwal</dt>
                    <dd data-membership-schedule class="mt-1 break-words font-semibold text-slate-800"></dd>
                </div>
                <div>
                    <dt class="font-bold text-slate-500">Lokasi</dt>
                    <dd data-membership-location class="mt-1 break-words font-semibold text-slate-800"></dd>
                </div>
            </dl>
        </article>
    </template>

    <template data-public-journal-template>
        <article class="min-w-0 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <dl class="grid gap-5 sm:grid-cols-2">
                <div>
                    <dt class="text-xs font-extrabold uppercase text-emerald-700">Hari & Tanggal</dt>
                    <dd data-journal-date class="mt-2 break-words text-sm font-bold text-slate-900"></dd>
                </div>
                <div>
                    <dt class="text-xs font-extrabold uppercase text-emerald-700">Nama Guru</dt>
                    <dd data-journal-teacher class="mt-2 break-words text-sm font-bold text-slate-900"></dd>
                </div>
                <div>
                    <dt class="text-xs font-extrabold uppercase text-emerald-700">Materi</dt>
                    <dd data-journal-topic class="mt-2 whitespace-pre-line break-words text-sm leading-6 text-slate-700"></dd>
                </div>
                <div>
                    <dt class="text-xs font-extrabold uppercase text-emerald-700">Catatan Guru</dt>
                    <dd data-journal-note class="mt-2 whitespace-pre-line break-words text-sm leading-6 text-slate-700"></dd>
                </div>
            </dl>
        </article>
    </template>
@endsection
