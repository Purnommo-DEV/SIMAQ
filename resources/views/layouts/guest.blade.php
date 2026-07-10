<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="theme-color" content="#047857">
        <meta name="mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
        <meta name="apple-mobile-web-app-title" content="HAQU">

        <title>@yield('title', 'HAQU')</title>

        <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
        <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('pwa/favicon-32x32.png') }}">
        <link rel="icon" type="image/png" sizes="192x192" href="{{ asset('pwa/icon-192x192.png') }}">
        <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('pwa/apple-touch-icon.png') }}">
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700" rel="stylesheet">

        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @stack('styles')
    </head>
    <body class="simaq-page-shell min-h-screen text-slate-900 antialiased">
        <main class="relative flex min-h-screen items-center justify-center overflow-hidden px-4 py-8 sm:px-6 lg:px-8">
            <div class="pointer-events-none absolute -left-24 top-10 h-72 w-72 rounded-full bg-emerald-300/20 blur-3xl"></div>
            <div class="pointer-events-none absolute -right-24 bottom-10 h-72 w-72 rounded-full bg-amber-300/20 blur-3xl"></div>

            <div class="relative w-full max-w-md">
                <div class="mb-8 flex flex-col items-center text-center">
                    <x-application-logo class="mb-4 h-14 w-14" />
                    <h1 class="text-3xl font-black text-slate-950">HAQU</h1>
                    <p class="mt-2 text-sm font-medium text-slate-600">Platform Manajemen Pembelajaran Al-Qur'an Masjid Ummuh</p>
                    <div class="mt-4 inline-flex items-center gap-2 rounded-full bg-emerald-50 px-3 py-1 text-xs font-bold text-emerald-700 ring-1 ring-emerald-600/10">
                        <i data-lucide="sparkles" class="h-3.5 w-3.5"></i>
                        Premium Halaqoh Suite
                    </div>
                </div>

                @yield('content')
            </div>
        </main>

        @stack('scripts')
    </body>
</html>
