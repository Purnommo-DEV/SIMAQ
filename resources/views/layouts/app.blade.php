<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="login-url" content="{{ route('login') }}">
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
        <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800" rel="stylesheet">

        @vite(['resources/js/app.js', 'resources/css/app.css'])
        @stack('styles')
    </head>
    <body @class([
        'simaq-page-shell min-h-screen text-slate-900 antialiased',
        'simaq-guided-meeting-page' => request()->routeIs('absensi.index') && (auth()->user()?->isTeacher() ?? false),
    ])>
        @php
            $currentUser = auth()->user();
            $currentRoleCode = \App\Enums\RoleCode::tryFrom((string) $currentUser?->role?->code);
            $currentRoleLabel = $currentRoleCode?->label() ?? $currentUser?->role?->name ?? 'Akun SIMAQ';
            $canDashboard = $currentUser?->can('dashboard.view') ?? false;
            $canHalaqoh = $currentUser?->can('viewAny', \App\Models\Group::class) ?? false;
            $canKeanggotaan = $currentUser?->can('viewAny', \App\Models\GroupMember::class) ?? false;
            $canJadwal = $currentUser?->can('viewAny', \App\Models\Schedule::class) ?? false;
            $canAbsensi = $currentUser?->can('viewAny', \App\Models\AttendanceSession::class) ?? false;
            $canJurnal = $currentUser?->can('viewAny', \App\Models\LearningJournal::class) ?? false;
            $canTimeline = $currentUser?->can('viewLearningHistoryAny', \App\Models\User::class) ?? false;
            $canReports = $currentUser?->can('viewReports') ?? false;
            $canUsers = $currentUser?->can('user.view') ?? false;
            $canRoles = $currentUser?->can('role.view') ?? false;
            $canFaq = $currentUser?->can('viewAny', \App\Models\Faq::class) ?? false;
            $canIslamicQuotes = $currentUser?->can('viewAny', \App\Models\IslamicQuote::class) ?? false;
            $canProfile = $currentUser?->can('profile.view') ?? false;
            $isTeacher = $currentUser?->isTeacher() ?? false;
            $isMember = $currentUser?->isMember() ?? false;
            $brandHref = $canDashboard ? route('dashboard') : ($canProfile ? route('profile.show') : '#');
            $userInitial = strtoupper(mb_substr($currentUser?->name ?? 'S', 0, 1));
            $teacherPertemuanHref = $canAbsensi ? route('absensi.index') : ($canJadwal ? route('jadwal-halaqoh.index') : '#');
            $meetingActive = request()->routeIs('absensi.*') || request()->routeIs('jurnal-pembinaan.*') || request()->routeIs('learning-history.*');
            $isGuidedMeetingPage = $isTeacher && request()->routeIs('absensi.index');

            $navSections = [
                [
                    'label' => 'Utama',
                    'items' => [
                        ['label' => 'Dashboard', 'href' => route('dashboard'), 'active' => request()->routeIs('dashboard'), 'icon' => 'layout-dashboard', 'visible' => $canDashboard],
                    ],
                ],
                [
                    'label' => 'Master',
                    'items' => [
                        ['label' => 'User', 'href' => route('users.index'), 'active' => request()->routeIs('users.*'), 'icon' => 'users-round', 'visible' => $canUsers],
                        ['label' => 'Pendaftaran', 'href' => route('registrations.index'), 'active' => request()->routeIs('registrations.*'), 'icon' => 'user-check', 'visible' => $canUsers],
                        ['label' => 'Halaqoh', 'href' => route('halaqoh.index'), 'active' => request()->routeIs('halaqoh.*'), 'icon' => 'book-open-check', 'visible' => $canHalaqoh],
                        ['label' => 'Kutipan Islami', 'href' => route('islamic-quotes.index'), 'active' => request()->routeIs('islamic-quotes.*'), 'icon' => 'quote', 'visible' => $canIslamicQuotes],
                    ],
                ],
                [
                    'label' => 'Operasional',
                    'items' => [
                        ['label' => 'Jadwal', 'href' => route('jadwal-halaqoh.index'), 'active' => request()->routeIs('jadwal-halaqoh.*'), 'icon' => 'calendar-days', 'visible' => $canJadwal],
                        ['label' => 'Pertemuan', 'href' => route('absensi.index'), 'active' => $meetingActive, 'icon' => 'clipboard-check', 'visible' => $canAbsensi],
                    ],
                ],
                [
                    'label' => 'Laporan',
                    'items' => [
                        ['label' => 'Laporan', 'href' => route('laporan.index'), 'active' => request()->routeIs('laporan.*'), 'icon' => 'bar-chart-3', 'visible' => $canReports],
                    ],
                ],
                [
                    'label' => 'Settings',
                    'items' => [
                        ['label' => 'Role', 'href' => route('roles.index'), 'active' => request()->routeIs('roles.*'), 'icon' => 'shield-check', 'visible' => $canRoles],
                        ['label' => 'FAQ', 'href' => route('faq.index'), 'active' => request()->routeIs('faq.*'), 'icon' => 'info', 'visible' => $canFaq],
                        ['label' => 'Profile', 'href' => route('profile.show'), 'active' => request()->routeIs('profile.*'), 'icon' => 'circle-user-round', 'visible' => $canProfile],
                    ],
                ],
            ];

            if ($isTeacher) {
                $navSections = [
                    [
                        'label' => 'Utama',
                        'items' => [
                            ['label' => 'Dashboard', 'href' => route('dashboard'), 'active' => request()->routeIs('dashboard'), 'icon' => 'layout-dashboard', 'visible' => $canDashboard],
                            ['label' => 'Pertemuan', 'href' => $teacherPertemuanHref, 'active' => $meetingActive || request()->routeIs('jadwal-halaqoh.*'), 'icon' => 'clipboard-check', 'visible' => $canAbsensi || $canJadwal],
                        ],
                    ],
                    [
                        'label' => 'Pembelajaran',
                        'items' => [
                            ['label' => 'Halaqoh Saya', 'href' => route('jurnal-pembinaan.index'), 'active' => request()->routeIs('jurnal-pembinaan.*'), 'icon' => 'users-round', 'visible' => $canJurnal],
                            ['label' => 'Jadwal Saya', 'href' => route('jadwal-halaqoh.index'), 'active' => request()->routeIs('jadwal-halaqoh.*'), 'icon' => 'calendar-days', 'visible' => $canJadwal],
                        ],
                    ],
                    [
                        'label' => 'Akun',
                        'items' => [
                            ['label' => 'FAQ', 'href' => route('faq.index'), 'active' => request()->routeIs('faq.*'), 'icon' => 'info', 'visible' => $canFaq],
                            ['label' => 'Profil & Pengaturan', 'href' => route('profile.show'), 'active' => request()->routeIs('profile.*'), 'icon' => 'circle-user-round', 'visible' => $canProfile],
                        ],
                    ],
                ];
            }

            if ($isMember) {
                $navSections = [
                    [
                        'label' => 'Belajar Saya',
                        'items' => [
                            ['label' => 'Beranda', 'href' => route('dashboard'), 'active' => request()->routeIs('dashboard'), 'icon' => 'layout-dashboard', 'visible' => true],
                            ['label' => 'Halaqoh Saya', 'href' => route('member.halaqoh'), 'active' => request()->routeIs('member.halaqoh'), 'icon' => 'book-open-check', 'visible' => true],
                            ['label' => 'Jadwal Saya', 'href' => route('member.schedules'), 'active' => request()->routeIs('member.schedules'), 'icon' => 'calendar-days', 'visible' => true],
                            ['label' => 'Riwayat Belajar', 'href' => route('member.history'), 'active' => request()->routeIs('member.history'), 'icon' => 'history', 'visible' => true],
                        ],
                    ],
                    [
                        'label' => 'Akun',
                        'items' => [
                            ['label' => 'Profil & Pengaturan', 'href' => route('profile.show'), 'active' => request()->routeIs('profile.*'), 'icon' => 'circle-user-round', 'visible' => $canProfile],
                        ],
                    ],
                ];
            }

            $navSections = collect($navSections)
                ->map(function ($section) {
                    $section['items'] = array_values(array_filter($section['items'], fn ($item) => $item['visible']));

                    return $section;
                })
                ->filter(fn ($section) => count($section['items']) > 0)
                ->values()
                ->all();

            $defaultBottomNavItems = array_values(array_filter([
                ['label' => 'Dashboard', 'href' => route('dashboard'), 'active' => request()->routeIs('dashboard'), 'icon' => 'layout-dashboard', 'visible' => $canDashboard],
                ['label' => 'User', 'href' => route('users.index'), 'active' => request()->routeIs('users.*'), 'icon' => 'users-round', 'visible' => $canUsers],
                ['label' => 'Halaqoh', 'href' => route('halaqoh.index'), 'active' => request()->routeIs('halaqoh.*'), 'icon' => 'book-open-check', 'visible' => $canHalaqoh],
                ['label' => 'Pertemuan', 'href' => route('absensi.index'), 'active' => $meetingActive, 'icon' => 'clipboard-check', 'visible' => $canAbsensi],
                ['label' => 'Menu', 'href' => null, 'active' => false, 'icon' => 'menu', 'visible' => true, 'sheet' => 'mobile-menu-sheet'],
            ], fn ($item) => $item['visible']));

            $teacherBottomNavItems = array_values(array_filter([
                ['label' => 'Dashboard', 'href' => route('dashboard'), 'active' => request()->routeIs('dashboard'), 'icon' => 'layout-dashboard', 'visible' => $canDashboard],
                ['label' => 'Pertemuan', 'href' => $teacherPertemuanHref, 'active' => $meetingActive || request()->routeIs('jadwal-halaqoh.*'), 'icon' => 'clipboard-check', 'visible' => $canAbsensi || $canJadwal],
                ['label' => 'Menu', 'href' => null, 'active' => false, 'icon' => 'menu', 'visible' => true, 'sheet' => 'mobile-menu-sheet'],
            ], fn ($item) => $item['visible']));

            $memberBottomNavItems = [
                ['label' => 'Beranda', 'href' => route('dashboard'), 'active' => request()->routeIs('dashboard'), 'icon' => 'layout-dashboard'],
                ['label' => 'Halaqoh', 'href' => route('member.halaqoh'), 'active' => request()->routeIs('member.halaqoh'), 'icon' => 'book-open-check'],
                ['label' => 'Jadwal', 'href' => route('member.schedules'), 'active' => request()->routeIs('member.schedules'), 'icon' => 'calendar-days'],
                ['label' => 'Riwayat', 'href' => route('member.history'), 'active' => request()->routeIs('member.history'), 'icon' => 'history'],
                ['label' => 'Menu', 'href' => null, 'active' => false, 'icon' => 'menu', 'sheet' => 'mobile-menu-sheet'],
            ];

            $bottomNavItems = $isMember
                ? $memberBottomNavItems
                : ($isTeacher ? $teacherBottomNavItems : $defaultBottomNavItems);

            $defaultMenuSheetSections = [
                [
                    'label' => 'Operasional',
                    'items' => [
                        ['label' => 'Jadwal', 'href' => route('jadwal-halaqoh.index'), 'active' => request()->routeIs('jadwal-halaqoh.*'), 'icon' => 'calendar-days', 'visible' => $canJadwal],
                        ['label' => 'Pertemuan', 'href' => route('absensi.index'), 'active' => $meetingActive, 'icon' => 'clipboard-check', 'visible' => $canAbsensi],
                    ],
                ],
                [
                    'label' => 'Laporan & Settings',
                    'items' => [
                        ['label' => 'Laporan', 'href' => route('laporan.index'), 'active' => request()->routeIs('laporan.*'), 'icon' => 'bar-chart-3', 'visible' => $canReports],
                        ['label' => 'User', 'href' => route('users.index'), 'active' => request()->routeIs('users.*'), 'icon' => 'users-round', 'visible' => $canUsers],
                        ['label' => 'Pendaftaran', 'href' => route('registrations.index'), 'active' => request()->routeIs('registrations.*'), 'icon' => 'user-check', 'visible' => $canUsers],
                        ['label' => 'Role', 'href' => route('roles.index'), 'active' => request()->routeIs('roles.*'), 'icon' => 'shield-check', 'visible' => $canRoles],
                        ['label' => 'FAQ', 'href' => route('faq.index'), 'active' => request()->routeIs('faq.*'), 'icon' => 'info', 'visible' => $canFaq],
                        ['label' => 'Kutipan Islami', 'href' => route('islamic-quotes.index'), 'active' => request()->routeIs('islamic-quotes.*'), 'icon' => 'quote', 'visible' => $canIslamicQuotes],
                    ],
                ],
                [
                    'label' => 'Akun',
                    'items' => [
                        ['label' => 'Profile', 'href' => route('profile.show'), 'active' => request()->routeIs('profile.*'), 'icon' => 'circle-user-round', 'visible' => $canProfile],
                    ],
                ],
            ];

            $teacherMenuSheetSections = [
                [
                    'label' => 'Pembelajaran',
                    'items' => [
                        ['label' => 'Jadwal Saya', 'href' => route('jadwal-halaqoh.index'), 'active' => request()->routeIs('jadwal-halaqoh.*'), 'icon' => 'calendar-days', 'visible' => $canJadwal],
                        ['label' => 'Halaqoh Saya', 'href' => route('jurnal-pembinaan.index'), 'active' => request()->routeIs('jurnal-pembinaan.*'), 'icon' => 'users-round', 'visible' => $canJurnal],
                    ],
                ],
                [
                    'label' => 'Laporan Saya',
                    'items' => [
                        ['label' => 'Laporan', 'href' => route('laporan.index'), 'active' => request()->routeIs('laporan.*'), 'icon' => 'bar-chart-3', 'visible' => $canReports],
                    ],
                ],
                [
                    'label' => 'Akun',
                    'items' => [
                        ['label' => 'FAQ', 'href' => route('faq.index'), 'active' => request()->routeIs('faq.*'), 'icon' => 'info', 'visible' => $canFaq],
                        ['label' => 'Profil & Pengaturan', 'href' => route('profile.show'), 'active' => request()->routeIs('profile.*'), 'icon' => 'circle-user-round', 'visible' => $canProfile],
                    ],
                ],
            ];

            $memberMenuSheetSections = [
                [
                    'label' => 'Akun & Bantuan',
                    'items' => [
                        ['label' => 'Profil & Pengaturan', 'href' => route('profile.show'), 'active' => request()->routeIs('profile.*'), 'icon' => 'circle-user-round', 'visible' => $canProfile],
                        ['label' => 'FAQ', 'href' => route('public.faq'), 'active' => false, 'icon' => 'circle-help', 'visible' => true],
                    ],
                ],
            ];

            $menuSheetSections = $isMember
                ? $memberMenuSheetSections
                : ($isTeacher ? $teacherMenuSheetSections : $defaultMenuSheetSections);

            $menuSheetSections = collect($menuSheetSections)
                ->map(function ($section) {
                    $section['items'] = array_values(array_filter($section['items'], fn ($item) => $item['visible']));

                    return $section;
                })
                ->filter(fn ($section) => count($section['items']) > 0)
                ->values()
                ->all();

            $quickActionItems = array_values(array_filter([
                ['label' => 'Buka Pertemuan', 'description' => 'Mulai alur pertemuan dan catatan belajar', 'href' => route('absensi.index'), 'icon' => 'clipboard-check', 'visible' => $canAbsensi],
                ['label' => 'Kelola Jadwal', 'description' => 'Atur pertemuan halaqah mendatang', 'href' => route('jadwal-halaqoh.index'), 'icon' => 'calendar-days', 'visible' => $canJadwal && ! $isTeacher],
                ['label' => 'Kelola Halaqoh', 'description' => 'Atur informasi, guru, jadwal, dan anggota', 'href' => route('halaqoh.index'), 'icon' => 'book-open-check', 'visible' => $canHalaqoh && ! $isTeacher],
                ['label' => 'Kelola User', 'description' => 'Kelola akun, role, dan data anggota', 'href' => route('users.index'), 'icon' => 'users-round', 'visible' => $canUsers && ! $isTeacher],
                ['label' => 'Laporan', 'description' => 'Buka rekap operasional', 'href' => route('laporan.index'), 'icon' => 'bar-chart-3', 'visible' => $canReports && ! $isTeacher],
            ], fn ($item) => $item['visible']));
        @endphp

        <div data-app-loading aria-hidden="true" class="pointer-events-none fixed inset-x-0 top-0 z-[80] hidden">
            <div class="h-1 w-full overflow-hidden bg-emerald-50">
                <div class="simaq-loading-bar h-full w-1/3 rounded-r-full bg-gradient-to-r from-emerald-500 via-teal-500 to-amber-400"></div>
            </div>
        </div>

        <div data-page-skeleton aria-hidden="true" class="pointer-events-none fixed inset-0 z-[70] hidden bg-slate-50/92 px-3 pb-6 pt-[4.75rem] backdrop-blur-sm sm:px-6 sm:pt-[5.5rem] lg:pl-[calc(var(--simaq-sidebar-width,18rem)+2rem)] lg:pr-8 lg:pt-[6rem]">
            <div class="mx-auto grid w-full max-w-[1440px] gap-5">
                <div class="grid gap-4 lg:grid-cols-[minmax(0,1.4fr)_minmax(0,0.6fr)]">
                    <div class="simaq-skeleton-card h-44 rounded-3xl"></div>
                    <div class="simaq-skeleton-card h-44 rounded-3xl"></div>
                </div>
                <div class="grid gap-4 min-[420px]:grid-cols-2 xl:grid-cols-4">
                    @for ($i = 0; $i < 4; $i++)
                        <div class="simaq-skeleton-card h-32 rounded-3xl"></div>
                    @endfor
                </div>
                <div class="grid gap-5 xl:grid-cols-[minmax(0,1.35fr)_minmax(0,0.65fr)]">
                    <div class="simaq-skeleton-card h-80 rounded-3xl"></div>
                    <div class="grid gap-5">
                        <div class="simaq-skeleton-card h-44 rounded-3xl"></div>
                        <div class="simaq-skeleton-card h-44 rounded-3xl"></div>
                    </div>
                </div>
            </div>
        </div>

        <div data-offline-banner role="status" aria-live="polite" class="fixed inset-x-3 top-[4.25rem] z-[75] hidden rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm font-bold text-amber-900 shadow-xl shadow-amber-900/10 sm:top-20 lg:left-[calc(var(--simaq-sidebar-width,18rem)+1.5rem)] lg:right-6">
            <div class="flex items-start gap-3">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-2xl bg-amber-100 text-amber-700">
                    <i data-lucide="wifi-off" class="h-4 w-4"></i>
                </span>
                <span class="min-w-0">
                    <span class="block">Mode offline aktif</span>
                    <span class="mt-0.5 block text-xs font-semibold text-amber-800/80">Data terbaru akan dimuat kembali setelah koneksi tersedia.</span>
                </span>
            </div>
        </div>

        <div data-app-shell data-sidebar-collapsed="false" class="simaq-app-shell min-h-screen">
            <aside id="app-sidebar" data-sidebar data-sidebar-state="closed" aria-label="Navigasi utama" class="fixed bottom-0 left-0 top-0 z-40 hidden w-[var(--simaq-sidebar-width)] flex-col overflow-hidden border-r border-emerald-400/10 bg-slate-950 text-white shadow-2xl shadow-emerald-950/30 transition-[width] duration-300 ease-out will-change-auto lg:flex">
                <div class="simaq-pattern pointer-events-none absolute inset-0 opacity-25"></div>
                <div class="pointer-events-none absolute inset-x-0 top-0 h-32 bg-gradient-to-b from-emerald-400/12 to-transparent"></div>

                <div class="relative flex min-h-20 items-center justify-between gap-2 border-b border-white/10 px-4">
                    <a href="{{ $brandHref }}" class="simaq-sidebar-brand group flex min-w-0 items-center gap-3">
                        <x-application-logo class="shrink-0 ring-2 ring-white/15 transition group-hover:scale-105" />
                        <span class="simaq-sidebar-brand-copy min-w-0">
                            <span class="block truncate text-base font-black text-white">SIMAQ</span>
                            <span class="block truncate text-xs font-semibold text-emerald-100/80">Premium Halaqoh Suite</span>
                        </span>
                    </a>

                    <div class="flex shrink-0 items-center gap-2">
                        <button type="button" data-sidebar-collapse-toggle class="inline-flex h-11 w-11 items-center justify-center rounded-2xl text-emerald-50 transition hover:bg-white/10 focus:outline-none focus:ring-2 focus:ring-emerald-300" aria-label="Collapse sidebar" aria-pressed="false">
                            <i data-lucide="panel-left-close" data-sidebar-collapse-icon class="h-4 w-4"></i>
                        </button>
                    </div>
                </div>

                <nav class="relative flex-1 space-y-6 overflow-y-auto px-4 py-5">
                    @foreach ($navSections as $section)
                        <div class="simaq-sidebar-section">
                            <p class="simaq-sidebar-section-title px-3 text-xs font-black uppercase text-emerald-200/70">{{ $section['label'] }}</p>
                            <div class="mt-2 space-y-1">
                                @foreach ($section['items'] as $item)
                                    <x-sidebar-link :href="$item['href']" :active="$item['active']" :icon="$item['icon']">
                                        {{ $item['label'] }}
                                    </x-sidebar-link>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </nav>

                <div class="relative border-t border-white/10 p-4">
                    @if ($canProfile)
                        <a href="{{ route('profile.show') }}" class="simaq-sidebar-profile flex items-center gap-3 rounded-3xl border border-white/10 bg-white/10 p-3 shadow-lg shadow-slate-950/20 transition hover:bg-white/15 focus:outline-none focus:ring-2 focus:ring-emerald-300">
                            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-emerald-300 to-amber-200 text-sm font-black text-emerald-950 shadow-lg shadow-emerald-950/20">
                                {{ $userInitial }}
                            </span>
                            <span class="simaq-sidebar-profile-meta min-w-0">
                                <span class="block truncate text-sm font-bold text-white" data-current-user-name>{{ $currentUser->name }}</span>
                                <span class="mt-1 block truncate text-xs text-emerald-100/75">{{ $currentRoleLabel }}</span>
                            </span>
                        </a>
                    @else
                        <div class="simaq-sidebar-profile rounded-3xl border border-white/10 bg-white/10 p-3">
                            <p class="simaq-sidebar-profile-meta truncate text-sm font-bold text-white" data-current-user-name>{{ $currentUser->name }}</p>
                            <p class="simaq-sidebar-profile-meta mt-1 truncate text-xs text-emerald-100/75">{{ $currentRoleLabel }}</p>
                        </div>
                    @endif
                </div>
            </aside>

            <div data-main-shell class="min-h-screen transition-[padding-left] duration-300 ease-out">
                <header data-app-header data-header-state="top" class="fixed left-0 right-0 top-0 z-50 border-b border-white/60 bg-white/86 shadow-none backdrop-blur-xl transition-[background-color,border-color,box-shadow,left] duration-300 ease-out lg:z-20">
                    <div class="flex min-h-14 items-center justify-between gap-2 px-3 sm:min-h-16 sm:gap-3 sm:px-5 lg:min-h-[4.5rem] lg:px-6 xl:px-8">
                        <a href="{{ $brandHref }}" class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-emerald-600 to-teal-600 text-white shadow-lg shadow-emerald-700/18 ring-1 ring-white/70 lg:hidden" aria-label="Dashboard SIMAQ">
                            <i data-lucide="book-open-check" class="h-5 w-5"></i>
                        </a>

                        <div class="min-w-0 flex-1">
                            <p class="truncate text-[0.68rem] font-black uppercase text-emerald-700 sm:text-xs">HAQU Halaqoh</p>
                            <p class="truncate text-[0.95rem] font-black leading-5 text-slate-950 sm:text-base lg:text-lg">@yield('page-title', 'Dashboard')</p>
                        </div>

                        <label data-global-search-container class="hidden max-w-lg flex-1 items-center rounded-2xl border border-slate-200 bg-slate-50/90 px-3 py-2 text-sm text-slate-500 shadow-inner shadow-slate-950/5 transition focus-within:border-emerald-300 focus-within:bg-white focus-within:ring-4 focus-within:ring-emerald-500/10 xl:flex">
                            <i data-lucide="search" class="mr-2 h-4 w-4 text-emerald-600"></i>
                            <input data-global-search type="search" class="min-w-0 flex-1 border-0 bg-transparent p-0 text-sm font-semibold text-slate-700 placeholder:text-slate-400 focus:outline-none focus:ring-0" placeholder="Cari di halaman aktif">
                        </label>

                        <div class="flex items-center gap-1.5 sm:gap-2">
                            <div data-header-date class="hidden items-center gap-2 rounded-2xl border border-slate-200 bg-white px-3 py-2 text-sm font-semibold text-slate-600 shadow-sm md:flex">
                                <i data-lucide="calendar-days" class="h-4 w-4 text-amber-500"></i>
                                <span>{{ now()->translatedFormat('d M Y') }}</span>
                            </div>

                            <div data-notification-menu class="relative hidden sm:block">
                                <button type="button" data-notification-menu-toggle class="relative inline-flex h-11 w-11 items-center justify-center rounded-2xl border border-slate-200 bg-white text-slate-600 shadow-sm transition hover:bg-emerald-50 focus:outline-none focus:ring-2 focus:ring-emerald-600" aria-label="Notifikasi" aria-expanded="false">
                                    <i data-lucide="bell" class="h-5 w-5"></i>
                                    <span class="absolute right-2 top-2 h-2.5 w-2.5 rounded-full bg-amber-400 ring-2 ring-white"></span>
                                </button>
                                <div data-notification-menu-panel class="absolute right-0 top-full mt-3 hidden w-80 max-w-[calc(100vw-1.5rem)] overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-2xl shadow-slate-950/12">
                                    <div class="border-b border-slate-100 bg-gradient-to-r from-emerald-50 to-amber-50 px-4 py-3">
                                        <p class="text-sm font-black text-slate-950">Notifikasi</p>
                                        <p class="mt-1 text-xs font-semibold text-slate-500">Status operasional SIMAQ</p>
                                    </div>
                                    <div class="p-4">
                                        <div class="rounded-2xl border border-dashed border-emerald-200 bg-emerald-50/70 p-4 text-sm font-semibold text-emerald-800">
                                            Tidak ada notifikasi baru.
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div data-profile-menu class="relative">
                                <button type="button" data-profile-menu-toggle class="inline-flex h-11 items-center justify-center gap-2 rounded-2xl border border-slate-200 bg-white px-2 text-sm font-bold text-slate-700 shadow-sm transition hover:bg-emerald-50 focus:outline-none focus:ring-2 focus:ring-emerald-600 sm:px-2.5" aria-label="Menu profile" aria-expanded="false">
                                    <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-gradient-to-br from-emerald-500 to-amber-300 text-xs font-black text-white shadow-md shadow-emerald-700/15">{{ $userInitial }}</span>
                                    <span class="hidden max-w-28 truncate text-left lg:inline">{{ $currentUser->name }}</span>
                                    <i data-lucide="chevron-down" class="hidden h-4 w-4 text-slate-400 sm:block"></i>
                                </button>
                                <div data-profile-menu-panel class="absolute right-0 top-full mt-3 hidden w-72 max-w-[calc(100vw-1.5rem)] overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-2xl shadow-slate-950/12">
                                    <div class="bg-gradient-to-r from-emerald-700 to-teal-700 p-4 text-white">
                                        <p class="truncate text-sm font-black">{{ $currentUser->name }}</p>
                                        <p class="mt-1 truncate text-xs font-semibold text-emerald-50/80">{{ $currentRoleLabel }}</p>
                                    </div>
                                    <div class="grid gap-2 p-3">
                                        @if ($canProfile)
                                            <a href="{{ route('profile.show') }}" class="flex min-h-11 items-center gap-3 rounded-2xl px-3 text-sm font-bold text-slate-700 transition hover:bg-emerald-50 hover:text-emerald-800">
                                                <i data-lucide="circle-user-round" class="h-4 w-4 text-emerald-600"></i>
                                                Profile
                                            </a>
                                        @endif
                                        <form method="POST" action="{{ route('logout') }}">
                                            @csrf
                                            <button type="submit" class="flex min-h-11 w-full items-center gap-3 rounded-2xl px-3 text-left text-sm font-bold text-red-700 transition hover:bg-red-50">
                                                <i data-lucide="log-out" class="h-4 w-4"></i>
                                                Keluar
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </header>

                <div data-focus-banner aria-hidden="true" class="fixed left-0 right-0 top-14 z-30 hidden border-b border-emerald-200/80 bg-emerald-950/94 px-3 py-2 text-white shadow-xl shadow-emerald-950/20 backdrop-blur-xl transition-[left,transform,opacity] duration-300 sm:top-16 sm:px-5 lg:top-[4.5rem] lg:px-6 xl:px-8">
                    <div class="mx-auto flex max-w-[1440px] flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                        <div class="min-w-0">
                            <div class="flex min-w-0 items-center gap-2">
                                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-2xl bg-amber-300 text-emerald-950">
                                    <i data-lucide="clipboard-check" class="h-4 w-4"></i>
                                </span>
                                <div class="min-w-0">
                                    <p class="truncate text-xs font-black uppercase text-emerald-100/75">Pertemuan Sedang Berlangsung</p>
                                    <p class="truncate text-sm font-black"><span data-focus-group>Halaqoh</span> <span class="text-emerald-100/60">-</span> <span data-focus-time>Hari ini</span></p>
                                </div>
                            </div>
                            <p class="mt-1 hidden truncate text-xs font-semibold text-emerald-50/70 sm:block" data-focus-topic>Pandu pertemuan, catatan belajar anggota, lalu selesaikan pertemuan.</p>
                        </div>
                        <div class="grid {{ $isGuidedMeetingPage ? 'grid-cols-2' : 'grid-cols-3' }} gap-1.5 text-[0.68rem] font-black sm:flex sm:text-xs">
                            @if ($isGuidedMeetingPage)
                                <a href="{{ url()->full() }}" data-focus-link="absensi" class="inline-flex min-h-10 items-center justify-center gap-1 rounded-2xl bg-white/10 px-2 text-emerald-50 ring-1 ring-white/10 transition hover:bg-white/15 sm:px-3">
                                    <i data-lucide="clipboard-check" class="h-3.5 w-3.5"></i>
                                    Pertemuan
                                </a>
                            @else
                            <a href="{{ route('absensi.index') }}" data-focus-link="absensi" class="inline-flex min-h-10 items-center justify-center gap-1 rounded-2xl bg-white/10 px-2 text-emerald-50 ring-1 ring-white/10 transition hover:bg-white/15 sm:px-3">
                                <i data-lucide="clipboard-check" class="h-3.5 w-3.5"></i>
                                Pertemuan
                            </a>
                            <a href="{{ route('jurnal-pembinaan.index') }}" data-focus-link="learning-notes" class="inline-flex min-h-10 items-center justify-center gap-1 rounded-2xl bg-white/10 px-2 text-emerald-50 ring-1 ring-white/10 transition hover:bg-white/15 sm:px-3">
                                <i data-lucide="notebook-pen" class="h-3.5 w-3.5"></i>
                                Catatan
                            </a>
                            @endif
                            <button type="button" data-focus-end class="inline-flex min-h-10 items-center justify-center gap-1 rounded-2xl bg-amber-300 px-2 text-emerald-950 transition hover:bg-amber-200 sm:px-3">
                                <i data-lucide="x" class="h-3.5 w-3.5"></i>
                                {{ $isGuidedMeetingPage ? 'Keluar' : 'Selesai' }}
                            </button>
                        </div>
                    </div>
                </div>

                <main @class([
                    'mx-auto w-full max-w-[1440px] px-3 pb-[7rem] pt-[4.75rem] sm:px-6 sm:pb-[7.25rem] sm:pt-[5.5rem] lg:px-8 lg:pb-8 lg:pt-[6rem]',
                    'overflow-x-visible' => $isGuidedMeetingPage,
                ])>
                    @yield('content')
                </main>
            </div>

            @if (count($quickActionItems))
                <button type="button" data-bottom-sheet-open="quick-action-sheet" class="simaq-quick-action-fab fixed bottom-[5.85rem] right-4 z-40 inline-flex h-14 w-14 items-center justify-center rounded-2xl bg-gradient-to-br from-emerald-600 to-teal-600 text-white shadow-2xl shadow-emerald-900/28 transition hover:-translate-y-0.5 focus:outline-none focus:ring-4 focus:ring-emerald-500/25 lg:hidden" aria-label="Aksi cepat">
                    <i data-lucide="plus" class="h-6 w-6"></i>
                </button>
            @endif

            <nav data-mobile-bottom-nav aria-label="Navigasi bawah" class="fixed inset-x-0 bottom-0 z-40 lg:hidden">
                <div class="mx-auto max-w-md px-2 pb-[max(0.5rem,env(safe-area-inset-bottom))]">
                    <div @class([
                        'grid overflow-hidden rounded-[1.6rem] border border-white/80 bg-white/92 p-1.5 shadow-2xl shadow-slate-950/12 backdrop-blur-xl',
                        'grid-cols-5' => count($bottomNavItems) >= 5,
                        'grid-cols-4' => count($bottomNavItems) === 4,
                        'grid-cols-3' => count($bottomNavItems) === 3,
                        'grid-cols-2' => count($bottomNavItems) === 2,
                        'grid-cols-1' => count($bottomNavItems) <= 1,
                    ])>
                        @foreach ($bottomNavItems as $item)
                            @if (isset($item['sheet']))
                                <button type="button" data-bottom-sheet-open="{{ $item['sheet'] }}" @class([
                                    'flex min-h-14 min-w-0 flex-col items-center justify-center gap-1 rounded-2xl px-1 text-[0.66rem] font-black transition focus:outline-none focus:ring-2 focus:ring-emerald-500',
                                    'bg-emerald-50 text-emerald-800' => $item['active'],
                                    'text-slate-500 hover:bg-slate-50 hover:text-emerald-800' => ! $item['active'],
                                ])>
                                    <i data-lucide="{{ $item['icon'] }}" class="h-5 w-5"></i>
                                    <span class="truncate">{{ $item['label'] }}</span>
                                </button>
                            @else
                                <a href="{{ $item['href'] }}" @class([
                                    'flex min-h-14 min-w-0 flex-col items-center justify-center gap-1 rounded-2xl px-1 text-[0.66rem] font-black transition focus:outline-none focus:ring-2 focus:ring-emerald-500',
                                    'bg-emerald-50 text-emerald-800 shadow-inner shadow-emerald-900/5' => $item['active'],
                                    'text-slate-500 hover:bg-slate-50 hover:text-emerald-800' => ! $item['active'],
                                ])>
                                    <i data-lucide="{{ $item['icon'] }}" class="h-5 w-5"></i>
                                    <span class="truncate">{{ $item['label'] }}</span>
                                </a>
                            @endif
                        @endforeach
                    </div>
                </div>
            </nav>

            <div data-bottom-sheet-overlay aria-hidden="true" class="fixed inset-0 z-50 hidden bg-slate-950/55 opacity-0 backdrop-blur-sm transition-opacity duration-200 lg:hidden"></div>

            <section id="mobile-menu-sheet" data-bottom-sheet data-bottom-sheet-state="closed" aria-hidden="true" aria-label="Menu SIMAQ" class="fixed inset-x-0 bottom-0 z-[60] max-h-[84dvh] overflow-hidden rounded-t-[2rem] border border-white/80 bg-white shadow-2xl shadow-slate-950/20 transition-transform duration-300 ease-out lg:hidden">
                <div class="flex items-center justify-center py-3">
                    <span class="h-1.5 w-12 rounded-full bg-slate-300"></span>
                </div>
                <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-5 pb-4">
                    <div class="min-w-0">
                        <p class="text-lg font-black text-slate-950">Menu</p>
                        <p class="mt-1 truncate text-xs font-semibold text-slate-500">Navigasi lengkap SIMAQ</p>
                    </div>
                    <button type="button" data-bottom-sheet-close class="inline-flex h-11 w-11 items-center justify-center rounded-2xl bg-slate-100 text-slate-600 transition hover:bg-slate-200 focus:outline-none focus:ring-2 focus:ring-emerald-500" aria-label="Tutup menu">
                        <i data-lucide="x" class="h-5 w-5"></i>
                    </button>
                </div>
                <div class="max-h-[calc(84dvh-7.5rem)] overflow-y-auto overscroll-contain px-4 py-4">
                    <div class="space-y-5">
                        @foreach ($menuSheetSections as $section)
                            <div>
                                <p class="px-1 text-xs font-black uppercase text-emerald-700">{{ $section['label'] }}</p>
                                <div class="mt-2 grid gap-2">
                                    @foreach ($section['items'] as $item)
                                        <a href="{{ $item['href'] }}" @class([
                                            'flex min-h-14 items-center gap-3 rounded-2xl border px-3 text-sm font-black transition focus:outline-none focus:ring-2 focus:ring-emerald-500',
                                            'border-emerald-200 bg-emerald-50 text-emerald-900' => $item['active'],
                                            'border-slate-200 bg-white text-slate-700 hover:bg-slate-50' => ! $item['active'],
                                        ])>
                                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl bg-emerald-100 text-emerald-700">
                                                <i data-lucide="{{ $item['icon'] }}" class="h-5 w-5"></i>
                                            </span>
                                            <span class="min-w-0 truncate">{{ $item['label'] }}</span>
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach

                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="flex min-h-14 w-full items-center gap-3 rounded-2xl border border-red-100 bg-red-50 px-3 text-left text-sm font-black text-red-700 transition hover:bg-red-100 focus:outline-none focus:ring-2 focus:ring-red-500">
                                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl bg-white text-red-600">
                                    <i data-lucide="log-out" class="h-5 w-5"></i>
                                </span>
                                Keluar
                            </button>
                        </form>
                    </div>
                </div>
            </section>

            @if (count($quickActionItems))
                <section id="quick-action-sheet" data-bottom-sheet data-bottom-sheet-state="closed" aria-hidden="true" aria-label="Aksi cepat" class="fixed inset-x-0 bottom-0 z-[60] max-h-[82dvh] overflow-hidden rounded-t-[2rem] border border-white/80 bg-white shadow-2xl shadow-slate-950/20 transition-transform duration-300 ease-out lg:hidden">
                    <div class="flex items-center justify-center py-3">
                        <span class="h-1.5 w-12 rounded-full bg-slate-300"></span>
                    </div>
                    <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-5 pb-4">
                        <div class="min-w-0">
                            <p class="text-lg font-black text-slate-950">Aksi Cepat</p>
                            <p class="mt-1 truncate text-xs font-semibold text-slate-500">Mulai pekerjaan harian</p>
                        </div>
                        <button type="button" data-bottom-sheet-close class="inline-flex h-11 w-11 items-center justify-center rounded-2xl bg-slate-100 text-slate-600 transition hover:bg-slate-200 focus:outline-none focus:ring-2 focus:ring-emerald-500" aria-label="Tutup aksi cepat">
                            <i data-lucide="x" class="h-5 w-5"></i>
                        </button>
                    </div>
                    <div class="grid min-w-0 gap-3 px-3 py-4 min-[360px]:px-4">
                        @foreach ($quickActionItems as $item)
                            <a href="{{ $item['href'] }}" class="flex min-h-16 min-w-0 max-w-full items-center gap-3 overflow-hidden rounded-3xl border border-slate-200 bg-gradient-to-br from-white to-emerald-50/50 p-3 text-slate-800 shadow-sm transition hover:-translate-y-0.5 hover:shadow-lg hover:shadow-emerald-900/10 focus:outline-none focus:ring-2 focus:ring-emerald-500">
                                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-emerald-600 to-teal-600 text-white shadow-lg shadow-emerald-700/18">
                                    <i data-lucide="{{ $item['icon'] }}" class="h-5 w-5"></i>
                                </span>
                                <span class="min-w-0">
                                    <span class="block truncate text-sm font-black">{{ $item['label'] }}</span>
                                    <span class="mt-1 block truncate text-xs font-semibold text-slate-500">{{ $item['description'] }}</span>
                                </span>
                            </a>
                        @endforeach
                    </div>
                </section>
            @endif

            <section data-pwa-install-prompt aria-hidden="true" class="fixed inset-x-3 bottom-[5.9rem] z-[55] hidden rounded-[1.65rem] border border-emerald-100 bg-white/95 p-3 shadow-2xl shadow-emerald-950/16 backdrop-blur-xl sm:bottom-6 sm:left-auto sm:right-6 sm:w-[24rem] lg:bottom-6">
                <div class="flex gap-3">
                    <x-application-logo class="h-12 w-12 shrink-0" />
                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-black text-slate-950">Install SIMAQ</p>
                        <p class="mt-1 text-xs font-semibold leading-5 text-slate-500">Buka lebih cepat seperti aplikasi native, lengkap dengan halaman offline.</p>
                    </div>
                    <button type="button" data-pwa-install-dismiss class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl text-slate-500 transition hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-emerald-500" aria-label="Tutup prompt install">
                        <i data-lucide="x" class="h-4 w-4"></i>
                    </button>
                </div>
                <div class="mt-3 grid grid-cols-2 gap-2">
                    <button type="button" data-pwa-install-accept class="inline-flex min-h-11 items-center justify-center gap-2 rounded-2xl bg-gradient-to-r from-emerald-600 to-teal-600 px-3 text-sm font-black text-white shadow-lg shadow-emerald-900/18 transition hover:from-emerald-500 hover:to-teal-500 focus:outline-none focus:ring-2 focus:ring-emerald-500">
                        <i data-lucide="download" class="h-4 w-4"></i>
                        Install
                    </button>
                    <button type="button" data-pwa-install-dismiss class="inline-flex min-h-11 items-center justify-center rounded-2xl border border-slate-200 bg-white px-3 text-sm font-black text-slate-700 transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-emerald-500">
                        Nanti saja
                    </button>
                </div>
            </section>
        </div>

        @stack('scripts')
    </body>
</html>
