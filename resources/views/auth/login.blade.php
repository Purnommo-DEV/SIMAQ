@extends('layouts.guest')

@section('title', 'Masuk - HAQU')

@section('content')
    <x-card>
        <div class="mb-6">
            <h2 class="text-xl font-semibold text-slate-900">Masuk</h2>
            <p class="mt-2 text-sm text-slate-600">Gunakan akun yang telah terdaftar di HAQU.</p>
        </div>

        @if (session('status'))
            <div class="mb-5 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700">
                {{ session('status') }}
            </div>
        @endif

        <form method="POST" action="{{ route('login.store') }}" class="space-y-5">
            @csrf

            <div>
                <x-label for="email" value="Email atau Username" required />
                <x-input id="email" class="mt-2" type="text" name="email" :value="old('email')" required autofocus autocomplete="username" placeholder="nama@email.com" />
                <x-input-error :messages="$errors->get('email')" />
            </div>

            <div>
                <x-label for="password" value="Password" required />
                <div class="relative mt-2">
                    <x-input id="password" type="password" name="password" required autocomplete="current-password" placeholder="Password" class="pr-12" />
                    <button type="button" data-password-toggle="password" class="absolute inset-y-0 right-0 inline-flex min-h-11 w-11 items-center justify-center text-slate-500 hover:text-slate-700 focus:outline-none focus:ring-2 focus:ring-inset focus:ring-emerald-600" aria-label="Tampilkan password" aria-pressed="false">
                        <i data-lucide="eye" class="h-5 w-5"></i>
                    </button>
                </div>
                <x-input-error :messages="$errors->get('password')" />
            </div>

            <label class="flex min-h-11 items-center gap-3 text-sm text-slate-700">
                <input type="checkbox" name="remember" value="1" @checked(old('remember')) class="h-5 w-5 rounded border-slate-300 text-emerald-600 focus:ring-emerald-600">
                <span>Ingat saya</span>
            </label>

            <x-button type="submit" class="w-full">
                <i data-lucide="log-in" class="h-4 w-4"></i>
                Masuk
            </x-button>
        </form>
    </x-card>
@endsection
