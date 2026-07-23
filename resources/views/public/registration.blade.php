@extends('layouts.public')

@section('title', 'Pendaftaran - HAQU')

@section('content')
    <section class="border-b border-emerald-100 bg-emerald-50 py-12 sm:py-16">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <p class="text-sm font-extrabold uppercase text-emerald-700">Pendaftaran Publik</p>
            <h1 class="mt-3 text-3xl font-extrabold text-slate-950 sm:text-4xl">Daftar Halaqah HAQU</h1>
            <p class="mt-4 max-w-2xl text-base leading-7 text-slate-600">Pilih halaqah yang sesuai dan lengkapi identitas untuk memulai proses pendaftaran.</p>
        </div>
    </section>

    <section class="py-12 sm:py-16">
        <div class="mx-auto grid max-w-7xl gap-8 px-4 sm:px-6 lg:grid-cols-[minmax(0,0.75fr)_minmax(0,1.25fr)] lg:px-8">
            <aside class="min-w-0 space-y-6">
                <div class="rounded-2xl border border-emerald-100 bg-emerald-950 p-6 text-white shadow-sm">
                    <i data-lucide="book-open-check" class="h-7 w-7 text-amber-300"></i>
                    <h2 class="mt-5 text-xl font-extrabold">Halaqah Al-Qur'an</h2>
                    <p class="mt-3 text-sm leading-7 text-emerald-100">Pembelajaran kelompok kecil bersama guru pengampu dengan jadwal rutin di Masjid Ummuh.</p>
                </div>

                <div class="border-y border-slate-200 py-5">
                    <h2 class="text-sm font-extrabold text-slate-950">Yang perlu disiapkan</h2>
                    <ul class="mt-4 space-y-3 text-sm font-semibold text-slate-600">
                        <li class="flex gap-3"><i data-lucide="circle" class="mt-0.5 h-4 w-4 shrink-0 text-emerald-600"></i>Nomor WhatsApp aktif.</li>
                        <li class="flex gap-3"><i data-lucide="circle" class="mt-0.5 h-4 w-4 shrink-0 text-emerald-600"></i>Pilihan jadwal halaqah.</li>
                        <li class="flex gap-3"><i data-lucide="circle" class="mt-0.5 h-4 w-4 shrink-0 text-emerald-600"></i>Akun peserta akan disiapkan oleh administrator.</li>
                    </ul>
                </div>
            </aside>

            <div class="min-w-0">
                <div data-public-registration-success class="hidden rounded-2xl border border-emerald-200 bg-emerald-50 p-5 shadow-sm" role="status" aria-live="polite">
                    <div class="flex items-start gap-3">
                        <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-emerald-700 text-white">
                            <i data-lucide="user-check" class="h-5 w-5"></i>
                        </div>
                        <div class="min-w-0">
                            <h2 class="text-lg font-extrabold text-emerald-950">Pendaftaran berhasil</h2>
                            <p class="mt-1 break-words text-sm font-semibold text-emerald-800"><span data-public-registration-name></span> terdaftar di <span data-public-registration-group></span>.</p>
                        </div>
                    </div>

                    <p class="mt-4 border-t border-emerald-200 pt-4 text-sm font-semibold leading-6 text-emerald-900">Administrator akan menghubungi Anda untuk aktivasi akun Peserta.</p>
                </div>

                <form action="{{ route('public.registration.store') }}" method="POST" data-public-registration-form class="mt-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
                    @csrf
                    <div class="absolute -left-[10000px] top-auto h-px w-px overflow-hidden" aria-hidden="true">
                        <label for="website">Website</label>
                        <input id="website" type="text" name="website" value="" tabindex="-1" autocomplete="off">
                    </div>

                    <div class="mb-6">
                        <h2 class="text-xl font-extrabold text-slate-950">Form Pendaftaran</h2>
                        <p class="mt-2 text-sm leading-6 text-slate-600">Data pendaftaran akan terhubung ke halaqah pilihan dan dapat ditautkan ke akun Peserta oleh Administrator.</p>
                    </div>

                    <div class="grid gap-5 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <x-label for="public-full-name" value="Nama Lengkap" required />
                            <x-input id="public-full-name" class="mt-2" type="text" name="full_name" maxlength="150" required autocomplete="name" placeholder="Nama sesuai identitas" />
                        </div>

                        <div>
                            <x-label for="public-gender" value="Jenis Kelamin" required />
                            <select id="public-gender" name="gender" required class="mt-2 block min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20">
                                <option value="">Pilih jenis kelamin</option>
                                @foreach ($genders as $gender)
                                    <option value="{{ $gender->value }}">{{ $gender->label() }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <x-label for="public-phone" value="Nomor WhatsApp" required />
                            <x-input id="public-phone" class="mt-2" type="tel" name="phone" maxlength="20" required autocomplete="tel" placeholder="08xxxxxxxxxx" />
                        </div>

                        <div class="sm:col-span-2">
                            <x-label for="public-group" value="Jadwal Halaqah" required />
                            <select id="public-group" name="group_id" required class="mt-2 block min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20">
                                <option value="">Pilih halaqah dan jadwal</option>
                                @foreach ($groups as $group)
                                    <option value="{{ $group->id }}">{{ $group->name }} · {{ $group->teacherLabel() }} · {{ $group->day?->label() }} {{ $group->start_time?->format('H:i') }}</option>
                                @endforeach
                            </select>
                            @if ($groups->isEmpty())
                                <p class="mt-2 text-sm font-semibold text-amber-700">Belum ada halaqah aktif untuk pendaftaran.</p>
                            @endif
                        </div>

                        <div class="sm:col-span-2">
                            <x-label for="public-address" value="Alamat" />
                            <textarea id="public-address" name="address" rows="3" maxlength="1000" class="mt-2 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm placeholder:text-slate-400 focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20" placeholder="Alamat domisili"></textarea>
                        </div>
                    </div>

                    <label class="mt-5 flex min-h-11 items-start gap-3 text-sm leading-6 text-slate-600">
                        <input type="checkbox" name="consent" value="1" required class="mt-1 h-5 w-5 shrink-0 rounded border-slate-300 text-emerald-600 focus:ring-emerald-600">
                        <span>Saya menyetujui data ini digunakan untuk operasional pembelajaran HAQU.</span>
                    </label>

                    <button type="submit" @disabled($groups->isEmpty()) class="mt-6 inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-xl bg-emerald-700 px-5 text-sm font-extrabold text-white shadow-lg shadow-emerald-950/15 hover:bg-emerald-800 focus:outline-none focus:ring-4 focus:ring-emerald-600/20 disabled:cursor-not-allowed disabled:opacity-50 sm:w-auto">
                        <i data-lucide="save" class="h-4 w-4"></i>
                        Simpan Pendaftaran
                    </button>
                </form>
            </div>
        </div>
    </section>
@endsection
