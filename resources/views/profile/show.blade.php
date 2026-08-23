@extends('layouts.app')

@section('title', 'Profile - HAQU')
@section('page-title', 'Profile')

@section('content')
    <x-page-header
        title="Profile"
        subtitle="Kelola informasi akun dan password."
    />

    <div class="grid gap-5 lg:grid-cols-2">
        <x-card>
            <form action="{{ route('profile.update') }}" method="POST" class="space-y-5" data-profile-form>
                @csrf
                @method('PUT')

                <div>
                    <x-label for="profile-name" value="Nama" required />
                    <x-input id="profile-name" class="mt-2" type="text" name="name" required maxlength="150" :value="$user->name" />
                </div>

                <div>
                    <x-label for="profile-username" value="Username" required />
                    <x-input id="profile-username" class="mt-2" type="text" name="username" required maxlength="100" :value="$user->username" />
                </div>

                <div>
                    <x-label for="profile-email" value="Email" required />
                    <x-input id="profile-email" class="mt-2" type="email" name="email" required maxlength="150" :value="$user->email" />
                </div>

                <div class="flex justify-end">
                    <x-button type="submit">
                        <i data-lucide="save" class="h-4 w-4"></i>
                        Simpan Profile
                    </x-button>
                </div>
            </form>
        </x-card>

        <x-card>
            <form action="{{ route('profile.password') }}" method="POST" class="space-y-5" data-profile-password-form>
                @csrf
                @method('PUT')

                <div>
                    <x-label for="profile-current-password" value="Password Saat Ini" required />
                    <div class="relative mt-2">
                        <x-input id="profile-current-password" class="pr-12" type="password" name="current_password" required autocomplete="current-password" />
                        <button type="button" data-password-toggle="profile-current-password" class="absolute inset-y-0 right-0 inline-flex min-h-11 w-11 items-center justify-center text-slate-500 hover:text-slate-700 focus:outline-none focus:ring-2 focus:ring-inset focus:ring-emerald-600" aria-label="Tampilkan password" aria-pressed="false"><i data-lucide="eye" class="h-4 w-4"></i></button>
                    </div>
                </div>

                <div>
                    <x-label for="profile-password" value="Password Baru" required />
                    <div class="relative mt-2">
                        <x-input id="profile-password" class="pr-12" type="password" name="password" required minlength="8" autocomplete="new-password" />
                        <button type="button" data-password-toggle="profile-password" class="absolute inset-y-0 right-0 inline-flex min-h-11 w-11 items-center justify-center text-slate-500 hover:text-slate-700 focus:outline-none focus:ring-2 focus:ring-inset focus:ring-emerald-600" aria-label="Tampilkan password" aria-pressed="false"><i data-lucide="eye" class="h-4 w-4"></i></button>
                    </div>
                </div>

                <div>
                    <x-label for="profile-password-confirmation" value="Konfirmasi Password Baru" required />
                    <div class="relative mt-2">
                        <x-input id="profile-password-confirmation" class="pr-12" type="password" name="password_confirmation" required minlength="8" autocomplete="new-password" />
                        <button type="button" data-password-toggle="profile-password-confirmation" class="absolute inset-y-0 right-0 inline-flex min-h-11 w-11 items-center justify-center text-slate-500 hover:text-slate-700 focus:outline-none focus:ring-2 focus:ring-inset focus:ring-emerald-600" aria-label="Tampilkan password" aria-pressed="false"><i data-lucide="eye" class="h-4 w-4"></i></button>
                    </div>
                </div>

                <div class="flex justify-end">
                    <x-button type="submit">
                        <i data-lucide="key-round" class="h-4 w-4"></i>
                        Ubah Password
                    </x-button>
                </div>
            </form>
        </x-card>
    </div>
@endsection
