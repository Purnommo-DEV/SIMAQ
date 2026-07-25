<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="theme-color" content="#064e3b">
        <meta name="mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
        <meta name="apple-mobile-web-app-title" content="HAQU">
        <meta name="description" content="HAQU adalah platform pembelajaran Al-Qur'an Masjid Ummuh untuk halaqoh rutin.">

        <title>@yield('title', 'HAQU - Platform Pembelajaran Al-Qur\'an')</title>

        <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
        <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('pwa/favicon-32x32.png') }}">
        <link rel="icon" type="image/png" sizes="192x192" href="{{ asset('pwa/icon-192x192.png') }}">
        <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('pwa/apple-touch-icon.png') }}">
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800" rel="stylesheet">

        @vite(['resources/js/app.js', 'resources/css/app.css'])
        @stack('styles')
    </head>
    <body class="min-h-screen overflow-x-hidden bg-white text-slate-900 antialiased">
        @php
            $accountHref = auth()->check() && auth()->user()?->can('dashboard.view') ? route('dashboard') : route('login');
            $accountLabel = auth()->check() && auth()->user()?->can('dashboard.view') ? 'Dashboard' : 'Masuk';
            $publicNav = [
                ['label' => 'Beranda', 'route' => 'home', 'href' => route('home'), 'icon' => 'layout-dashboard'],
                ['label' => 'Jadwal', 'route' => 'public.schedules', 'href' => route('public.schedules'), 'icon' => 'calendar-days'],
                ['label' => 'Pendaftaran', 'route' => 'public.registration', 'href' => route('public.registration'), 'icon' => 'user-plus'],
                ['label' => 'FAQ', 'route' => 'public.faq', 'href' => route('public.faq'), 'icon' => 'info'],
            ];
        @endphp

        <div data-public-loading aria-hidden="true" class="pointer-events-none fixed inset-x-0 top-0 z-[80] hidden">
            <div class="h-1 overflow-hidden bg-emerald-100">
                <div class="simaq-loading-bar h-full w-1/3 rounded-r-full bg-emerald-600"></div>
            </div>
        </div>

        <div data-offline-banner role="status" aria-live="polite" class="fixed inset-x-3 top-[4.75rem] z-[70] hidden rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm font-bold text-amber-900 shadow-xl sm:left-auto sm:right-6 sm:w-96">
            <div class="flex items-center gap-3">
                <i data-lucide="wifi-off" class="h-5 w-5 shrink-0"></i>
                <span>Mode offline aktif. Beberapa data publik mungkin belum terbaru.</span>
            </div>
        </div>

        <header class="sticky top-0 z-50 border-b border-emerald-950/10 bg-white/95 backdrop-blur-xl">
            <div class="mx-auto flex h-16 max-w-7xl items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
                <a href="{{ route('home') }}" data-public-link class="flex min-w-0 items-center gap-3 focus:outline-none focus:ring-2 focus:ring-emerald-600">
                    <x-application-logo class="h-10 w-10 shrink-0" />
                    <span class="min-w-0">
                        <span class="block text-base font-extrabold text-emerald-950">HAQU</span>
                        <span class="block truncate text-[11px] font-semibold text-slate-500">Masjid Ummuh</span>
                    </span>
                </a>

                <nav aria-label="Navigasi publik" class="hidden items-center gap-1 lg:flex">
                    @foreach ($publicNav as $item)
                        <a href="{{ $item['href'] }}" data-public-link @class([
                            'inline-flex min-h-11 items-center px-3 text-sm font-bold transition focus:outline-none focus:ring-2 focus:ring-emerald-600',
                            'text-emerald-700' => request()->routeIs($item['route']),
                            'text-slate-600 hover:text-emerald-700' => ! request()->routeIs($item['route']),
                        ])>
                            {{ $item['label'] }}
                        </a>
                    @endforeach
                </nav>

                <a href="{{ $accountHref }}" data-public-link class="inline-flex min-h-11 shrink-0 items-center justify-center gap-2 rounded-xl bg-emerald-700 px-3 text-sm font-bold text-white shadow-sm transition hover:bg-emerald-800 focus:outline-none focus:ring-4 focus:ring-emerald-600/20 sm:px-4">
                    <i data-lucide="{{ $accountLabel === 'Dashboard' ? 'layout-dashboard' : 'log-in' }}" class="h-4 w-4"></i>
                    <span class="hidden sm:inline">{{ $accountLabel }}</span>
                </a>
            </div>
        </header>

        <main data-public-main class="simaq-public-page min-h-[calc(100vh-4rem)] pb-24 lg:pb-0">
            @yield('content')
        </main>

        <footer class="border-t border-slate-200 bg-slate-950 pb-[calc(6rem+env(safe-area-inset-bottom))] pt-12 text-white lg:pb-10">
            <div class="mx-auto grid max-w-7xl gap-10 px-4 sm:px-6 md:grid-cols-[minmax(0,1fr)_auto] lg:px-8">
                <div class="max-w-xl">
                    <div class="flex items-center gap-3">
                        <x-application-logo class="h-11 w-11" />
                        <div>
                            <p class="text-xl font-extrabold">HAQU</p>
                            <p class="text-sm font-semibold text-emerald-300">Platform Pembelajaran Al-Qur'an</p>
                        </div>
                    </div>
                    <p class="mt-5 text-sm leading-7 text-slate-300">Program pembelajaran Al-Qur'an Masjid Ummuh untuk mendampingi perjalanan belajar yang terarah, tertib, dan berkelanjutan.</p>
                </div>

                <nav aria-label="Navigasi footer" class="grid grid-cols-2 gap-x-8 gap-y-3 text-sm font-semibold text-slate-300">
                    <a href="{{ route('public.faq') }}" data-public-link class="min-h-11 py-3 hover:text-emerald-300">FAQ</a>
                    <a href="{{ route('public.schedules') }}" data-public-link class="min-h-11 py-3 hover:text-emerald-300">Jadwal</a>
                    <a href="{{ route('public.registration') }}" data-public-link class="min-h-11 py-3 hover:text-emerald-300">Pendaftaran</a>
                    <a href="{{ route('login') }}" data-public-link class="min-h-11 py-3 hover:text-emerald-300">Login</a>
                </nav>
            </div>
            <div class="mx-auto mt-10 max-w-7xl border-t border-white/10 px-4 pt-6 text-xs font-medium text-slate-400 sm:px-6 lg:px-8">
                &copy; {{ now()->year }} HAQU · Masjid Ummuh
            </div>
        </footer>

        <nav aria-label="Navigasi bawah publik" class="fixed inset-x-0 bottom-0 z-40 border-t border-slate-200 bg-white/96 pb-[env(safe-area-inset-bottom)] shadow-[0_-8px_24px_rgba(15,23,42,0.08)] backdrop-blur-xl lg:hidden">
            <div class="mx-auto grid h-[4.75rem] max-w-lg grid-cols-4 px-1">
                @foreach ($publicNav as $item)
                    <a href="{{ $item['href'] }}" data-public-link @class([
                        'flex min-w-0 flex-col items-center justify-center gap-1 px-1 text-[10px] font-bold focus:outline-none focus:ring-2 focus:ring-inset focus:ring-emerald-600',
                        'text-emerald-700' => request()->routeIs($item['route']),
                        'text-slate-500' => ! request()->routeIs($item['route']),
                    ])>
                        <i data-lucide="{{ $item['icon'] }}" class="h-5 w-5"></i>
                        <span class="max-w-full truncate">{{ $item['label'] }}</span>
                    </a>
                @endforeach
            </div>
        </nav>

        <button type="button" data-pwa-install-trigger class="fixed bottom-[calc(6rem+env(safe-area-inset-bottom))] right-4 z-[54] hidden min-h-12 items-center gap-2 rounded-full bg-amber-300 px-4 text-sm font-black text-emerald-950 shadow-xl shadow-emerald-950/20 transition hover:bg-amber-200 focus:outline-none focus:ring-4 focus:ring-amber-200/50 sm:right-6 lg:bottom-6" aria-label="Install HAQU">
            <i data-lucide="download" class="h-4 w-4"></i>
            Install HAQU
        </button>

        <section data-pwa-install-prompt aria-hidden="true" class="fixed inset-x-3 bottom-[5.5rem] z-[55] hidden max-h-[calc(100dvh-7rem)] overflow-y-auto rounded-2xl border border-emerald-100 bg-white/96 p-4 shadow-2xl backdrop-blur-xl sm:left-auto sm:right-6 sm:w-96 lg:bottom-6">
            <div class="flex gap-3">
                <x-application-logo class="h-11 w-11 shrink-0" />
                <div class="min-w-0 flex-1">
                    <p class="text-sm font-extrabold text-slate-950">Install HAQU</p>
                    <p class="mt-1 text-xs font-semibold leading-5 text-slate-500">Akses jadwal dan informasi HAQU lebih cepat dari layar utama.</p>
                </div>
                <button type="button" data-pwa-install-dismiss class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-slate-500 hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-emerald-500" aria-label="Tutup prompt install">
                    <i data-lucide="x" class="h-4 w-4"></i>
                </button>
            </div>
            <div data-pwa-native-action class="mt-3">
                <button type="button" data-pwa-install-accept class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-xl bg-emerald-700 px-3 text-sm font-bold text-white hover:bg-emerald-800 focus:outline-none focus:ring-2 focus:ring-emerald-500">
                    <i data-lucide="download" class="h-4 w-4"></i>
                    Install
                </button>
            </div>
            <div data-pwa-fallback class="mt-4 hidden border-t border-slate-200 pt-4">
                <p class="text-xs font-black uppercase text-slate-500">Install dari browser</p>
                <div class="mt-3 space-y-3 text-sm font-semibold leading-6 text-slate-600">
                    <p data-pwa-android-guide><strong class="text-slate-900">Android:</strong> buka menu <span aria-hidden="true">⋮</span>, pilih <strong class="text-slate-900">Add to Home screen</strong> atau <strong class="text-slate-900">Install app</strong>, lalu ikuti langkahnya.</p>
                    <p data-pwa-ios-guide><strong class="text-slate-900">iPhone:</strong> tekan tombol <strong class="text-slate-900">Share</strong>, pilih <strong class="text-slate-900">Add to Home Screen</strong>, lalu tekan Add.</p>
                </div>
            </div>
            <button type="button" data-pwa-install-dismiss class="mt-4 inline-flex min-h-11 w-full items-center justify-center rounded-xl border border-slate-200 bg-white px-3 text-sm font-bold text-slate-700 hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-emerald-500">
                Nanti saja
            </button>
        </section>

        @stack('scripts')
    </body>
</html>
