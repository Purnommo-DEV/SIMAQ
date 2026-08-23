@extends('layouts.public')

@section('title', 'Pendaftaran - HAQU')

@section('content')
    <section class="border-b border-emerald-100 bg-emerald-50 py-12 sm:py-16">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <p class="text-sm font-black uppercase tracking-[0.14em] text-emerald-700">Pendaftaran Publik</p>
            <h1 class="mt-3 text-3xl font-black text-emerald-950 sm:text-5xl">Daftar Halaqoh HAQU</h1>
            <p class="mt-4 max-w-2xl text-base font-medium leading-7 text-slate-600">Isi data Anda untuk membuat akun HAQU yang langsung aktif.</p>
        </div>
    </section>

    <section class="py-12 sm:py-16">
        <div class="mx-auto grid max-w-7xl gap-8 px-4 sm:px-6 lg:grid-cols-[minmax(0,0.7fr)_minmax(0,1.3fr)] lg:px-8">
            <aside class="min-w-0">
                <div class="rounded-2xl bg-emerald-950 p-6 text-white shadow-sm">
                    <i data-lucide="book-open-check" class="h-7 w-7 text-amber-300"></i>
                    <h2 class="mt-5 text-xl font-black">Cara bergabung</h2>
                    <ol class="mt-5 space-y-4 text-sm font-semibold leading-6 text-emerald-100">
                        <li class="flex gap-3"><span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-amber-300 text-xs font-black text-emerald-950">1</span><span>Isi data dan pilih halaqoh sesuai jenis kelamin.</span></li>
                        <li class="flex gap-3"><span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-amber-300 text-xs font-black text-emerald-950">2</span><span>Pilih satu atau beberapa halaqoh yang sesuai.</span></li>
                        <li class="flex gap-3"><span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-amber-300 text-xs font-black text-emerald-950">3</span><span>Akun aktif dan dapat digunakan untuk masuk.</span></li>
                    </ol>
                </div>
            </aside>

            <div class="min-w-0">
                <div data-public-registration-success class="hidden rounded-2xl border border-emerald-200 bg-emerald-50 p-5" role="status" aria-live="polite">
                    <div class="flex items-start gap-3">
                        <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-emerald-700 text-white">
                            <i data-lucide="clipboard-check" class="h-5 w-5"></i>
                        </div>
                        <div class="min-w-0">
                            <h2 class="text-lg font-black text-emerald-950">Registrasi berhasil.</h2>
                            <p class="mt-1 break-words text-sm font-semibold leading-6 text-emerald-800"><span data-public-registration-name></span>, akun Anda sudah aktif untuk halaqoh <span data-public-registration-group></span>.</p>
                        </div>
                    </div>
                    <a href="{{ route('login') }}" data-public-registration-login class="mt-4 inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-emerald-700 px-4 text-sm font-black text-white hover:bg-emerald-800 focus:outline-none focus:ring-4 focus:ring-emerald-600/20">Masuk ke HAQU <i data-lucide="arrow-right" class="h-4 w-4"></i></a>
                </div>

                <form action="{{ route('public.registration.store') }}" method="POST" data-public-registration-form class="mt-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
                    @csrf
                    <div class="absolute -left-[10000px] top-auto h-px w-px overflow-hidden" aria-hidden="true">
                        <label for="website">Website</label>
                        <input id="website" type="text" name="website" value="" tabindex="-1" autocomplete="off">
                    </div>

                    <div class="mb-6">
                        <h2 class="text-xl font-black text-slate-950">Form Pendaftaran</h2>
                        <p class="mt-2 text-sm leading-6 text-slate-600">Akun User dibuat aktif setelah formulir berhasil dikirim.</p>
                    </div>

                    <div class="grid gap-5 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <x-label for="public-full-name" value="Nama Lengkap" required />
                            <x-input id="public-full-name" class="mt-2" type="text" name="full_name" maxlength="150" required autocomplete="name" placeholder="Nama sesuai identitas" />
                        </div>
                        <div>
                            <x-label for="public-username" value="Username" required />
                            <x-input id="public-username" class="mt-2" type="text" name="username" minlength="3" maxlength="100" required autocomplete="username" placeholder="Contoh: ahmad123" data-public-username data-username-url="{{ route('public.registration.username') }}" />
                            <p class="mt-2 min-h-5 text-xs font-bold text-slate-500" data-public-username-feedback>Username digunakan untuk login</p>
                        </div>
                        <div>
                            <x-label for="public-gender" value="Jenis Kelamin" required />
                            <select id="public-gender" name="gender" required data-public-gender class="mt-2 block min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20">
                                <option value="">Pilih jenis kelamin</option>
                                @foreach ($genders as $gender)
                                    <option value="{{ $gender->value }}">{{ $gender === \App\Enums\MemberGender::Male ? 'Ikhwan' : 'Akhwat' }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <x-label for="public-password" value="Password" required />
                            <div class="relative mt-2">
                                <x-input id="public-password" class="pr-12" type="password" name="password" required minlength="8" autocomplete="new-password" placeholder="Minimal 8 karakter" />
                                <button type="button" data-password-toggle="public-password" class="absolute inset-y-0 right-0 inline-flex min-h-11 w-11 items-center justify-center text-slate-500 hover:text-slate-700 focus:outline-none focus:ring-2 focus:ring-inset focus:ring-emerald-600" aria-label="Tampilkan password">
                                    <i data-lucide="eye" class="h-4 w-4"></i>
                                </button>
                            </div>
                        </div>
                        <div>
                            <x-label for="public-password-confirmation" value="Konfirmasi Password" required />
                            <div class="relative mt-2">
                                <x-input id="public-password-confirmation" class="pr-12" type="password" name="password_confirmation" required minlength="8" autocomplete="new-password" placeholder="Ulangi password" />
                                <button type="button" data-password-toggle="public-password-confirmation" class="absolute inset-y-0 right-0 inline-flex min-h-11 w-11 items-center justify-center text-slate-500 hover:text-slate-700 focus:outline-none focus:ring-2 focus:ring-inset focus:ring-emerald-600" aria-label="Tampilkan password">
                                    <i data-lucide="eye" class="h-4 w-4"></i>
                                </button>
                            </div>
                        </div>
                        <div class="sm:col-span-2">
                            <x-label for="public-phone" value="Nomor WhatsApp" required />
                            <x-input id="public-phone" class="mt-2" type="tel" name="phone" maxlength="20" required autocomplete="tel" placeholder="08xxxxxxxxxx" />
                        </div>
                        <div class="sm:col-span-2">
                            <x-label for="public-group" value="Halaqoh" required />
                            <div id="public-group" data-public-group class="mt-2 grid gap-3 sm:grid-cols-2" role="group" aria-describedby="public-group-feedback">
                                <p class="rounded-xl border border-dashed border-slate-300 p-4 text-sm font-semibold text-slate-500">Pilih jenis kelamin terlebih dahulu.</p>
                            </div>
                            <p id="public-group-feedback" class="mt-2 min-h-5 text-xs font-bold text-slate-500" data-public-group-feedback>{{ $groups->isEmpty() ? 'Belum ada halaqoh aktif.' : 'Halaqoh akan difilter otomatis.' }}</p>
                        </div>
                        <div class="sm:col-span-2">
                            <x-label for="public-address" value="Alamat" />
                            <textarea id="public-address" name="address" rows="3" maxlength="1000" class="mt-2 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20" placeholder="Alamat domisili (opsional)"></textarea>
                        </div>
                        <div class="sm:col-span-2">
                            <x-label for="public-notes" value="Catatan" />
                            <textarea id="public-notes" name="notes" rows="3" maxlength="1000" class="mt-2 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20" placeholder="Catatan tambahan (opsional)"></textarea>
                        </div>
                    </div>

                    <label class="mt-5 flex min-h-11 items-start gap-3 text-sm leading-6 text-slate-600">
                        <input type="checkbox" name="consent" value="1" required class="mt-1 h-5 w-5 shrink-0 rounded border-slate-300 text-emerald-600 focus:ring-emerald-600">
                        <span>Saya menyetujui data ini digunakan untuk operasional pembelajaran HAQU.</span>
                    </label>

                    <button type="submit" @disabled($groups->isEmpty()) data-public-registration-submit class="mt-6 inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-xl bg-emerald-700 px-5 text-sm font-black text-white shadow-lg shadow-emerald-950/15 hover:bg-emerald-800 focus:outline-none focus:ring-4 focus:ring-emerald-600/20 disabled:cursor-not-allowed disabled:opacity-50 sm:w-auto">
                        <i data-lucide="send" class="h-4 w-4"></i>
                        Kirim Pendaftaran
                    </button>
                </form>
            </div>
        </div>
    </section>

    <script type="application/json" data-public-group-options>
        {!! json_encode($groups, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}
    </script>
@endsection
