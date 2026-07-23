@extends('layouts.public')

@section('title', 'HAQU - Platform Pembelajaran Al-Qur\'an Masjid Ummuh')

@section('content')
    <div class="haqu-page">

        {{-- =====================================================
            HERO
        ====================================================== --}}
        <section class="haqu-hero">
            <img
                src="{{ asset('images/haqu-hero-halaqah.webp') }}"
                alt="Kegiatan halaqah Al-Qur'an di Masjid Ummuh"
                class="haqu-hero-image"
                fetchpriority="high"
            >

            <div class="haqu-hero-overlay"></div>
            <div class="haqu-dot-pattern"></div>
            <div class="haqu-glow haqu-glow-one"></div>
            <div class="haqu-glow haqu-glow-two"></div>

            <div class="haqu-container haqu-hero-grid">
                {{-- Hero content --}}
                <div class="haqu-hero-content">
                    <div class="haqu-badge haqu-badge-light">
                        <span class="haqu-badge-icon">✦</span>
                        <span>Masjid Ummuh</span>
                    </div>

                    <h1 class="haqu-hero-title">
                        HAQU
                    </h1>

                    <h2 class="haqu-hero-subtitle">
                        Platform Pembelajaran

                        <span class="haqu-gradient-text haqu-gradient-text-light">
                            Al-Qur'an
                        </span>
                    </h2>

                    <p class="haqu-hero-description">
                        Mendampingi halaqah, tahsin, tahfizh, dan perjalanan
                        belajar Al-Qur'an dalam satu ekosistem yang tertib,
                        terarah, dan berkelanjutan.
                    </p>

                    <div class="haqu-hero-actions">
                        <a
                            href="{{ route('public.registration') }}"
                            data-public-link
                            class="haqu-button haqu-button-primary"
                        >
                            <i data-lucide="user-plus"></i>
                            <span>Daftar Sekarang</span>
                            <span class="haqu-button-arrow">→</span>
                        </a>

                        <a
                            href="{{ route('public.schedules') }}"
                            data-public-link
                            class="haqu-button haqu-button-glass"
                        >
                            <i data-lucide="calendar-days"></i>
                            <span>Lihat Jadwal</span>
                        </a>
                    </div>

                    {{-- Mobile statistics --}}
                    <div class="haqu-mobile-stats">
                        <div class="haqu-stat-card">
                            <strong
                                class="haqu-counter"
                                data-count="{{ (int) ($stats['teachers'] ?? 0) }}"
                            >
                                {{ number_format($stats['teachers'] ?? 0) }}
                            </strong>
                            <span>Guru</span>
                        </div>

                        <div class="haqu-stat-card">
                            <strong
                                class="haqu-counter"
                                data-count="{{ (int) ($stats['groups'] ?? 0) }}"
                            >
                                {{ number_format($stats['groups'] ?? 0) }}
                            </strong>
                            <span>Halaqah</span>
                        </div>

                        <div class="haqu-stat-card">
                            <strong
                                class="haqu-counter"
                                data-count="{{ (int) ($stats['memberships'] ?? 0) }}"
                            >
                                {{ number_format($stats['memberships'] ?? 0) }}
                            </strong>
                            <span>Anggota</span>
                        </div>
                    </div>
                </div>

                {{-- Desktop summary --}}
                <div class="haqu-hero-panel-wrapper">
                    <div class="haqu-glass-panel haqu-interactive-card" data-haqu-tilt>
                        <div class="haqu-panel-header">
                            <div>
                                <p class="haqu-panel-eyebrow">
                                    Ringkasan HAQU
                                </p>

                                <h3>
                                    Perjalanan belajar
                                    <span>lebih tertata</span>
                                </h3>
                            </div>

                            <div class="haqu-panel-main-icon">
                                <i data-lucide="book-open-check"></i>
                            </div>
                        </div>

                        <div class="haqu-panel-list">
                            <div class="haqu-panel-item">
                                <span class="haqu-panel-item-icon haqu-icon-amber">
                                    <i data-lucide="book-open-check"></i>
                                </span>

                                <p>
                                    Halaqah, tahsin, dan tahfizh dalam satu
                                    sistem pembelajaran.
                                </p>
                            </div>

                            <div class="haqu-panel-item">
                                <span class="haqu-panel-item-icon haqu-icon-green">
                                    <i data-lucide="users-round"></i>
                                </span>

                                <p>
                                    Kelompok dan jadwal belajar lebih mudah
                                    dipantau.
                                </p>
                            </div>

                            <div class="haqu-panel-item">
                                <span class="haqu-panel-item-icon haqu-icon-cyan">
                                    <i data-lucide="chart-no-axes-combined"></i>
                                </span>

                                <p>
                                    Perkembangan anggota tercatat secara
                                    berkelanjutan.
                                </p>
                            </div>
                        </div>

                        <div class="haqu-desktop-stats">
                            <div class="haqu-stat-card">
                                <strong
                                    class="haqu-counter"
                                    data-count="{{ (int) ($stats['teachers'] ?? 0) }}"
                                >
                                    {{ number_format($stats['teachers'] ?? 0) }}
                                </strong>
                                <span>Guru</span>
                            </div>

                            <div class="haqu-stat-card">
                                <strong
                                    class="haqu-counter"
                                    data-count="{{ (int) ($stats['groups'] ?? 0) }}"
                                >
                                    {{ number_format($stats['groups'] ?? 0) }}
                                </strong>
                                <span>Halaqah</span>
                            </div>

                            <div class="haqu-stat-card">
                                <strong
                                    class="haqu-counter"
                                    data-count="{{ (int) ($stats['memberships'] ?? 0) }}"
                                >
                                    {{ number_format($stats['memberships'] ?? 0) }}
                                </strong>
                                <span>Anggota</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- =====================================================
            TENTANG HAQU
        ====================================================== --}}
        <section class="haqu-about-section">
            <div class="haqu-about-glow haqu-about-glow-left"></div>
            <div class="haqu-about-glow haqu-about-glow-right"></div>

            <div class="haqu-container haqu-about-grid">
                <div data-haqu-reveal>
                    <div class="haqu-badge haqu-badge-green">
                        <span class="haqu-badge-icon">
                            <i data-lucide="book-open"></i>
                        </span>
                        <span>Tentang HAQU</span>
                    </div>

                    <h2 class="haqu-section-title">
                        Belajar Al-Qur'an dengan

                        <span class="haqu-gradient-text">
                            pendampingan terarah
                        </span>
                    </h2>

                    <p class="haqu-section-description">
                        HAQU adalah platform pembelajaran Al-Qur'an di Masjid
                        Ummuh yang membantu pengelolaan halaqah, tahsin,
                        tahfizh, serta perjalanan belajar agar lebih tertib dan
                        berkelanjutan.
                    </p>

                    <div class="haqu-tags">
                        <span class="haqu-tag haqu-tag-green">
                            <i data-lucide="circle-check-big"></i>
                            Tertib
                        </span>

                        <span class="haqu-tag haqu-tag-teal">
                            <i data-lucide="circle-check-big"></i>
                            Terarah
                        </span>

                        <span class="haqu-tag haqu-tag-amber">
                            <i data-lucide="circle-check-big"></i>
                            Berkelanjutan
                        </span>
                    </div>
                </div>

                <div class="haqu-feature-list" data-haqu-reveal>
                    @foreach ([
                        [
                            'icon' => 'book-open-check',
                            'title' => 'Pembelajaran Terarah',
                            'copy' => 'Setiap proses belajar dibimbing oleh guru pengampu dan berjalan berdasarkan tahapan yang jelas.',
                        ],
                        [
                            'icon' => 'users-round',
                            'title' => 'Halaqah Lebih Tertib',
                            'copy' => 'Kelompok, jadwal, guru, dan kehadiran dapat dikelola secara lebih rapi dan efisien.',
                        ],
                        [
                            'icon' => 'chart-no-axes-combined',
                            'title' => 'Perkembangan Terpantau',
                            'copy' => 'Perjalanan belajar dapat dipantau untuk membantu evaluasi dan perkembangan anggota.',
                        ],
                    ] as $feature)
                        <article
                            class="haqu-feature-card haqu-feature-card-{{ $loop->iteration }} haqu-interactive-card"
                        >
                            <div class="haqu-feature-icon">
                                <i data-lucide="{{ $feature['icon'] }}"></i>
                            </div>

                            <div class="haqu-feature-content">
                                <h3>{{ $feature['title'] }}</h3>
                                <p>{{ $feature['copy'] }}</p>
                            </div>

                            <span class="haqu-feature-arrow">
                                <i data-lucide="arrow-up-right"></i>
                            </span>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- =====================================================
            JADWAL HALAQAH
        ====================================================== --}}
        <section class="haqu-schedule-section">
            <div class="haqu-dot-pattern haqu-dot-pattern-soft"></div>
            <div class="haqu-schedule-glow haqu-schedule-glow-left"></div>
            <div class="haqu-schedule-glow haqu-schedule-glow-right"></div>

            <div class="haqu-container haqu-schedule-container">
                <div class="haqu-schedule-heading" data-haqu-reveal>
                    <div>
                        <div class="haqu-badge haqu-badge-light">
                            <span class="haqu-badge-icon">
                                <i data-lucide="calendar-days"></i>
                            </span>
                            <span>Jadwal Halaqah</span>
                        </div>

                        <h2 class="haqu-section-title haqu-section-title-light">
                            Pertemuan hari ini

                            <span>dan berikutnya</span>
                        </h2>

                        <p class="haqu-schedule-description">
                            Lihat jadwal belajar yang akan berlangsung bersama
                            guru dan kelompok halaqah masing-masing.
                        </p>
                    </div>

                    <a
                        href="{{ route('public.schedules') }}"
                        data-public-link
                        class="haqu-button haqu-button-light"
                    >
                        <span>Lihat Semua Jadwal</span>
                        <i data-lucide="arrow-up-right"></i>
                    </a>
                </div>

                @if ($scheduleGroups->isEmpty())
                    <div class="haqu-empty-schedule" data-haqu-reveal>
                        <div class="haqu-empty-icon">
                            <i data-lucide="calendar-x"></i>
                        </div>

                        <h3>Belum ada jadwal mendatang</h3>

                        <p>
                            Jadwal halaqah berikutnya akan ditampilkan di bagian
                            ini setelah tersedia.
                        </p>

                        <a
                            href="{{ route('public.schedules') }}"
                            data-public-link
                            class="haqu-empty-link"
                        >
                            Lihat halaman jadwal
                            <i data-lucide="arrow-right"></i>
                        </a>
                    </div>
                @else
                    <div class="haqu-schedule-groups">
                        @foreach ($scheduleGroups as $teacher => $schedules)
                            <section
                                class="haqu-schedule-group"
                                data-haqu-reveal
                                aria-labelledby="landing-schedule-{{ $loop->index }}"
                            >
                                <div class="haqu-teacher-heading">
                                    <span class="haqu-teacher-icon">
                                        <i data-lucide="user-round"></i>
                                    </span>

                                    <h3 id="landing-schedule-{{ $loop->index }}">
                                        {{ $teacher }}
                                    </h3>

                                    <span class="haqu-teacher-line"></span>
                                </div>

                                <div class="haqu-schedule-grid">
                                    @foreach ($schedules as $schedule)
                                        <article class="haqu-schedule-card haqu-interactive-card">
                                            <div class="haqu-schedule-card-top">
                                                <div>
                                                    <span class="haqu-date-badge">
                                                        <i data-lucide="calendar"></i>
                                                        {{ $schedule['date'] }}
                                                    </span>

                                                    <h4>{{ $schedule['group'] }}</h4>
                                                </div>

                                                <span class="haqu-status-badge">
                                                    {{ $schedule['status'] }}
                                                </span>
                                            </div>

                                            <div class="haqu-schedule-meta">
                                                <div>
                                                    <span class="haqu-meta-icon">
                                                        <i data-lucide="clock-3"></i>
                                                    </span>

                                                    <span>{{ $schedule['time'] }}</span>
                                                </div>

                                                <div>
                                                    <span class="haqu-meta-icon">
                                                        <i data-lucide="map-pin"></i>
                                                    </span>

                                                    <span>
                                                        {{ $schedule['location'] ?: 'Masjid Ummuh' }}
                                                    </span>
                                                </div>
                                            </div>
                                        </article>
                                    @endforeach
                                </div>
                            </section>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>

        {{-- =====================================================
            FAQ
        ====================================================== --}}
        <section class="haqu-faq-section">
            <div class="haqu-faq-glow haqu-faq-glow-left"></div>
            <div class="haqu-faq-glow haqu-faq-glow-right"></div>

            <div class="haqu-container haqu-faq-container">
                <div class="haqu-section-heading-center" data-haqu-reveal>
                    <div class="haqu-badge haqu-badge-green">
                        <span class="haqu-badge-icon">?</span>
                        <span>FAQ</span>
                    </div>

                    <h2 class="haqu-section-title">
                        Pertanyaan yang sering

                        <span class="haqu-gradient-text">
                            ditanyakan
                        </span>
                    </h2>

                    <p class="haqu-section-description haqu-description-center">
                        Temukan jawaban mengenai pendaftaran, halaqah, jadwal,
                        dan kegiatan pembelajaran HAQU.
                    </p>
                </div>

                <div class="haqu-faq-list" data-haqu-reveal>
                    @forelse ($faqItems as $faq)
                        <article
                            class="haqu-faq-item {{ $loop->first ? 'is-open' : '' }}"
                        >
                            <button
                                type="button"
                                class="haqu-faq-button"
                                aria-expanded="{{ $loop->first ? 'true' : 'false' }}"
                                aria-controls="haqu-faq-panel-{{ $loop->index }}"
                            >
                                <span class="haqu-faq-question">
                                    <span class="haqu-faq-question-icon">
                                            <svg
                                                xmlns="http://www.w3.org/2000/svg"
                                                viewBox="0 0 24 24"
                                                fill="none"
                                                stroke="currentColor"
                                                stroke-width="2"
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                            >
                                                <path d="M21 12a8.4 8.4 0 0 1-9 8 9.5 9.5 0 0 1-4.3-1L3 21l1.3-4A8.6 8.6 0 0 1 3 12a8.4 8.4 0 0 1 9-8 8.4 8.4 0 0 1 9 8Z" />
                                                <path d="M9.75 9a2.25 2.25 0 1 1 3.8 1.63C12.72 11.42 12 11.8 12 13" />
                                                <path d="M12 16h.01" />
                                            </svg>
                                    </span>

                                    <span>{{ $faq->question }}</span>
                                </span>

                                <span class="haqu-faq-chevron">
                                    <i data-lucide="chevron-down"></i>
                                </span>
                            </button>

                            <div
                                id="haqu-faq-panel-{{ $loop->index }}"
                                class="haqu-faq-panel"
                            >
                                <div class="haqu-faq-answer">
                                    {!! nl2br(e($faq->answer)) !!}
                                </div>
                            </div>
                        </article>
                    @empty
                        <div class="haqu-faq-empty">
                            <div class="haqu-faq-empty-icon">
                                <i data-lucide="info"></i>
                            </div>

                            <p>FAQ belum tersedia.</p>
                        </div>
                    @endforelse
                </div>

                <div class="haqu-faq-footer" data-haqu-reveal>
                    <a
                        href="{{ route('public.faq') }}"
                        data-public-link
                        class="haqu-button haqu-button-outline"
                    >
                        <span>Lihat Semua FAQ</span>
                        <i data-lucide="arrow-up-right"></i>
                    </a>
                </div>
            </div>
        </section>

        {{-- =====================================================
            CTA
        ====================================================== --}}
        <section class="haqu-cta-section">
            <div class="haqu-container">
                <div class="haqu-cta-card haqu-interactive-card" data-haqu-reveal>
                    <div class="haqu-dot-pattern haqu-dot-pattern-soft"></div>
                    <div class="haqu-cta-glow haqu-cta-glow-left"></div>
                    <div class="haqu-cta-glow haqu-cta-glow-right"></div>

                    <div class="haqu-cta-content">
                        <div class="haqu-badge haqu-badge-light">
                            <span class="haqu-badge-icon">✦</span>
                            <span>Siap Bergabung?</span>
                        </div>

                        <h2>
                            Mulai perjalanan belajar

                            <span>bersama HAQU</span>
                        </h2>

                        <p>
                            Daftarkan diri untuk mengikuti pembelajaran
                            Al-Qur'an yang lebih tertib, terarah, dan
                            berkelanjutan bersama lingkungan Masjid Ummuh.
                        </p>

                        <a
                            href="{{ route('public.registration') }}"
                            data-public-link
                            class="haqu-button haqu-button-white"
                        >
                            <i data-lucide="user-plus"></i>
                            <span>Daftar Sekarang</span>
                            <span class="haqu-button-arrow">→</span>
                        </a>
                    </div>
                </div>
            </div>
        </section>
    </div>

    <style>
        /*
        |--------------------------------------------------------------------------
        | Base
        |--------------------------------------------------------------------------
        */

        .haqu-page {
            --haqu-green-950: #022c22;
            --haqu-green-900: #064e3b;
            --haqu-green-800: #065f46;
            --haqu-green-700: #047857;
            --haqu-green-600: #059669;
            --haqu-green-500: #10b981;
            --haqu-green-300: #6ee7b7;
            --haqu-green-200: #a7f3d0;
            --haqu-green-100: #d1fae5;
            --haqu-green-50: #ecfdf5;

            --haqu-teal-600: #0d9488;
            --haqu-cyan-500: #06b6d4;

            --haqu-slate-950: #020617;
            --haqu-slate-900: #0f172a;
            --haqu-slate-700: #334155;
            --haqu-slate-600: #475569;
            --haqu-slate-500: #64748b;
            --haqu-slate-200: #e2e8f0;
            --haqu-slate-100: #f1f5f9;
            --haqu-slate-50: #f8fafc;

            color: var(--haqu-slate-900);
            overflow: hidden;
        }

        .haqu-page *,
        .haqu-page *::before,
        .haqu-page *::after {
            box-sizing: border-box;
        }

        .haqu-page svg {
            width: 20px;
            height: 20px;
            stroke-width: 2;
        }

        .haqu-container {
            position: relative;
            width: 100%;
            max-width: 1280px;
            margin-left: auto;
            margin-right: auto;
            padding-left: 20px;
            padding-right: 20px;
        }

        /*
        |--------------------------------------------------------------------------
        | Common components
        |--------------------------------------------------------------------------
        */

        .haqu-badge {
            display: inline-flex;
            align-items: center;
            gap: 9px;
            min-height: 42px;
            padding: 7px 15px 7px 8px;
            border-radius: 999px;
            font-size: 11px;
            line-height: 1;
            font-weight: 900;
            letter-spacing: 0.13em;
            text-transform: uppercase;
        }

        .haqu-badge-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 28px;
            height: 28px;
            flex: 0 0 28px;
            border-radius: 999px;
        }

        .haqu-badge-icon svg {
            width: 14px;
            height: 14px;
        }

        .haqu-badge-light {
            color: #ecfdf5;
            border: 1px solid rgba(255, 255, 255, 0.16);
            background: rgba(255, 255, 255, 0.1);
            box-shadow: 0 15px 40px rgba(2, 44, 34, 0.18);
            backdrop-filter: blur(16px);
        }

        .haqu-badge-light .haqu-badge-icon {
            color: #fde68a;
            background: rgba(253, 230, 138, 0.14);
            border: 1px solid rgba(253, 230, 138, 0.14);
        }

        .haqu-badge-green {
            color: #ffffff;
            background: linear-gradient(135deg, #059669, #0d9488);
            box-shadow: 0 15px 35px rgba(5, 150, 105, 0.2);
        }

        .haqu-badge-green .haqu-badge-icon {
            background: rgba(255, 255, 255, 0.16);
        }

        .haqu-section-title {
            margin: 22px 0 0;
            color: var(--haqu-slate-950);
            font-family: Georgia, "Times New Roman", serif;
            font-size: clamp(36px, 5vw, 60px);
            line-height: 1.08;
            letter-spacing: -0.035em;
            font-weight: 900;
        }

        .haqu-gradient-text {
            display: block;
            width: fit-content;
            max-width: 100%;
            color: #059669;
            background: linear-gradient(90deg, #059669, #0d9488, #06b6d4);
            -webkit-background-clip: text;
            background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .haqu-gradient-text-light {
            background: linear-gradient(90deg, #fde68a, #a7f3d0, #a5f3fc);
            -webkit-background-clip: text;
            background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .haqu-section-description {
            max-width: 720px;
            margin: 24px 0 0;
            color: var(--haqu-slate-600);
            font-size: 17px;
            line-height: 1.9;
        }

        .haqu-button {
            position: relative;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            min-height: 52px;
            padding: 12px 22px;
            overflow: hidden;
            border: 0;
            border-radius: 16px;
            font-size: 14px;
            line-height: 1;
            font-weight: 900;
            text-decoration: none;
            cursor: pointer;
            transition:
                transform 220ms ease,
                box-shadow 220ms ease,
                background-color 220ms ease,
                border-color 220ms ease;
        }

        .haqu-button:hover {
            transform: translateY(-3px);
        }

        .haqu-button svg {
            width: 19px;
            height: 19px;
        }

        .haqu-button-arrow {
            display: inline-block;
            transition: transform 220ms ease;
        }

        .haqu-button:hover .haqu-button-arrow {
            transform: translateX(4px);
        }

        .haqu-button-primary {
            color: #ffffff;
            background: linear-gradient(135deg, #059669, #0d9488);
            box-shadow: 0 18px 40px rgba(2, 44, 34, 0.32);
        }

        .haqu-button-primary:hover {
            box-shadow: 0 22px 45px rgba(16, 185, 129, 0.25);
        }

        .haqu-button-glass {
            color: #ffffff;
            border: 1px solid rgba(255, 255, 255, 0.22);
            background: rgba(255, 255, 255, 0.1);
            box-shadow: 0 18px 35px rgba(2, 6, 23, 0.18);
            backdrop-filter: blur(14px);
        }

        .haqu-button-light {
            color: #064e3b;
            background: #ffffff;
            box-shadow: 0 18px 35px rgba(2, 6, 23, 0.2);
        }

        .haqu-button-outline {
            color: #047857;
            border: 1px solid #d1fae5;
            background: #ffffff;
            box-shadow: 0 12px 30px rgba(6, 95, 70, 0.08);
        }

        .haqu-button-white {
            color: #065f46;
            background: #ffffff;
            box-shadow: 0 20px 45px rgba(2, 6, 23, 0.2);
        }

        .haqu-interactive-card {
            --mouse-x: 50%;
            --mouse-y: 50%;
            position: relative;
            isolation: isolate;
        }

        .haqu-interactive-card::after {
            position: absolute;
            z-index: -1;
            content: "";
            inset: 0;
            border-radius: inherit;
            pointer-events: none;
            opacity: 0;
            background:
                radial-gradient(
                    circle 250px at var(--mouse-x) var(--mouse-y),
                    rgba(255, 255, 255, 0.16),
                    transparent 65%
                );
            transition: opacity 250ms ease;
        }

        .haqu-interactive-card:hover::after {
            opacity: 1;
        }

        /*
        |--------------------------------------------------------------------------
        | Hero
        |--------------------------------------------------------------------------
        */

        .haqu-hero {
            position: relative;
            min-height: 820px;
            display: flex;
            align-items: center;
            isolation: isolate;
            overflow: hidden;
            background: var(--haqu-slate-950);
        }

        .haqu-hero-image {
            position: absolute;
            z-index: -4;
            inset: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
            object-position: 62% center;
        }

        .haqu-hero-overlay {
            position: absolute;
            z-index: -3;
            inset: 0;
            background:
                radial-gradient(
                    circle at 18% 22%,
                    rgba(16, 185, 129, 0.27),
                    transparent 34%
                ),
                radial-gradient(
                    circle at 85% 18%,
                    rgba(251, 191, 36, 0.14),
                    transparent 27%
                ),
                linear-gradient(
                    115deg,
                    rgba(2, 6, 23, 0.96) 0%,
                    rgba(2, 44, 34, 0.87) 48%,
                    rgba(2, 6, 23, 0.76) 100%
                );
        }

        .haqu-dot-pattern {
            position: absolute;
            z-index: -2;
            inset: 0;
            pointer-events: none;
            opacity: 0.08;
            background-image:
                radial-gradient(
                    rgba(255, 255, 255, 0.9) 1px,
                    transparent 1px
                );
            background-size: 25px 25px;
        }

        .haqu-dot-pattern-soft {
            opacity: 0.055;
        }

        .haqu-glow {
            position: absolute;
            z-index: -1;
            width: 380px;
            height: 380px;
            border-radius: 999px;
            filter: blur(90px);
            pointer-events: none;
            animation: haquFloating 8s ease-in-out infinite;
        }

        .haqu-glow-one {
            left: -170px;
            bottom: 0;
            background: rgba(16, 185, 129, 0.18);
        }

        .haqu-glow-two {
            right: -170px;
            top: 40px;
            background: rgba(251, 191, 36, 0.1);
            animation-delay: 1.4s;
        }

        .haqu-hero-grid {
            display: grid;
            align-items: center;
            grid-template-columns: minmax(0, 1.05fr) minmax(350px, 0.75fr);
            gap: 64px;
            padding-top: 120px;
            padding-bottom: 90px;
        }

        .haqu-hero-content {
            min-width: 0;
            max-width: 760px;
        }

        .haqu-hero-title {
            margin: 24px 0 0;
            color: #ffffff;
            font-family: Georgia, "Times New Roman", serif;
            font-size: clamp(72px, 9vw, 116px);
            line-height: 0.88;
            letter-spacing: -0.065em;
            font-weight: 900;
        }

        .haqu-hero-subtitle {
            margin: 28px 0 0;
            color: #ffffff;
            font-size: clamp(31px, 4vw, 51px);
            line-height: 1.12;
            letter-spacing: -0.035em;
            font-weight: 900;
        }

        .haqu-hero-subtitle .haqu-gradient-text {
            margin-top: 3px;
        }

        .haqu-hero-description {
            max-width: 670px;
            margin: 25px 0 0;
            color: #dbeafe;
            font-size: 18px;
            line-height: 1.8;
        }

        .haqu-hero-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 13px;
            margin-top: 34px;
        }

        .haqu-glass-panel {
            overflow: hidden;
            padding: 10px;
            border: 1px solid rgba(255, 255, 255, 0.17);
            border-radius: 30px;
            color: #ffffff;
            background: rgba(255, 255, 255, 0.09);
            box-shadow: 0 35px 80px rgba(2, 6, 23, 0.35);
            backdrop-filter: blur(24px);
            transform-style: preserve-3d;
            transition: transform 180ms ease;
        }

        .haqu-glass-panel > * {
            position: relative;
        }

        .haqu-glass-panel::before {
            position: absolute;
            content: "";
            inset: 10px;
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 22px;
            background: rgba(2, 44, 34, 0.28);
        }

        .haqu-panel-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 24px;
            padding: 25px 25px 0;
        }

        .haqu-panel-eyebrow {
            margin: 0;
            color: #a7f3d0;
            font-size: 11px;
            font-weight: 900;
            letter-spacing: 0.15em;
            text-transform: uppercase;
        }

        .haqu-panel-header h3 {
            margin: 10px 0 0;
            font-size: 27px;
            line-height: 1.18;
            font-weight: 900;
        }

        .haqu-panel-header h3 span {
            display: block;
            color: #a7f3d0;
        }

        .haqu-panel-main-icon {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 58px;
            height: 58px;
            flex: 0 0 58px;
            border: 1px solid rgba(255, 255, 255, 0.15);
            border-radius: 18px;
            color: #a7f3d0;
            background: rgba(255, 255, 255, 0.09);
        }

        .haqu-panel-main-icon svg {
            width: 26px;
            height: 26px;
        }

        .haqu-panel-list {
            display: grid;
            gap: 10px;
            padding: 22px 20px 0;
        }

        .haqu-panel-item {
            display: flex;
            align-items: center;
            gap: 13px;
            padding: 13px;
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 17px;
            background: rgba(255, 255, 255, 0.07);
            transition:
                transform 220ms ease,
                background-color 220ms ease;
        }

        .haqu-panel-item:hover {
            transform: translateX(4px);
            background: rgba(255, 255, 255, 0.12);
        }

        .haqu-panel-item p {
            margin: 0;
            color: #f1f5f9;
            font-size: 14px;
            line-height: 1.55;
            font-weight: 700;
        }

        .haqu-panel-item-icon {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            flex: 0 0 40px;
            border-radius: 13px;
        }

        .haqu-panel-item-icon svg {
            width: 18px;
            height: 18px;
        }

        .haqu-icon-amber {
            color: #fde68a;
            background: rgba(253, 230, 138, 0.11);
        }

        .haqu-icon-green {
            color: #a7f3d0;
            background: rgba(167, 243, 208, 0.11);
        }

        .haqu-icon-cyan {
            color: #a5f3fc;
            background: rgba(165, 243, 252, 0.11);
        }

        .haqu-desktop-stats,
        .haqu-mobile-stats {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 10px;
        }

        .haqu-desktop-stats {
            padding: 17px 20px 20px;
        }

        .haqu-mobile-stats {
            display: none;
            margin-top: 27px;
        }

        .haqu-stat-card {
            min-width: 0;
            padding: 15px 8px;
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 17px;
            text-align: center;
            background: rgba(255, 255, 255, 0.07);
        }

        .haqu-stat-card strong {
            display: block;
            color: #ffffff;
            font-size: 25px;
            line-height: 1;
            font-weight: 900;
        }

        .haqu-stat-card span {
            display: block;
            margin-top: 7px;
            color: #a7f3d0;
            font-size: 10px;
            font-weight: 800;
        }

        /*
        |--------------------------------------------------------------------------
        | About
        |--------------------------------------------------------------------------
        */

        .haqu-about-section {
            position: relative;
            overflow: hidden;
            padding: 100px 0;
            background:
                linear-gradient(
                    135deg,
                    #ffffff 0%,
                    rgba(236, 253, 245, 0.72) 52%,
                    rgba(236, 254, 255, 0.65) 100%
                );
        }

        .haqu-about-glow,
        .haqu-faq-glow {
            position: absolute;
            width: 380px;
            height: 380px;
            border-radius: 999px;
            filter: blur(100px);
            pointer-events: none;
        }

        .haqu-about-glow-left {
            left: -190px;
            top: 20px;
            background: rgba(167, 243, 208, 0.42);
        }

        .haqu-about-glow-right {
            right: -190px;
            bottom: -80px;
            background: rgba(165, 243, 252, 0.35);
        }

        .haqu-about-grid {
            display: grid;
            grid-template-columns: minmax(0, 0.92fr) minmax(420px, 0.88fr);
            align-items: center;
            gap: 75px;
        }

        .haqu-tags {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 30px;
        }

        .haqu-tag {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            min-height: 42px;
            padding: 8px 16px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 900;
            background: #ffffff;
            box-shadow: 0 8px 22px rgba(15, 23, 42, 0.06);
        }

        .haqu-tag svg {
            width: 16px;
            height: 16px;
        }

        .haqu-tag-green {
            color: #047857;
            border: 1px solid #d1fae5;
        }

        .haqu-tag-teal {
            color: #0f766e;
            border: 1px solid #ccfbf1;
        }

        .haqu-tag-amber {
            color: #b45309;
            border: 1px solid #fef3c7;
        }

        .haqu-feature-list {
            display: grid;
            gap: 15px;
        }

        .haqu-feature-card {
            position: relative;
            display: flex;
            align-items: center;
            gap: 18px;
            min-width: 0;
            overflow: hidden;
            padding: 22px;
            border: 1px solid rgba(209, 250, 229, 0.9);
            border-radius: 23px;
            background: rgba(255, 255, 255, 0.92);
            box-shadow: 0 18px 50px rgba(6, 95, 70, 0.07);
            transition:
                transform 260ms ease,
                box-shadow 260ms ease,
                border-color 260ms ease;
        }

        .haqu-feature-card:hover {
            transform: translateY(-5px);
            border-color: #a7f3d0;
            box-shadow: 0 24px 60px rgba(16, 185, 129, 0.16);
        }

        .haqu-feature-icon {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 54px;
            height: 54px;
            flex: 0 0 54px;
            border-radius: 17px;
            color: #ffffff;
            box-shadow: 0 13px 28px rgba(5, 150, 105, 0.2);
            transition: transform 260ms ease;
        }

        .haqu-feature-card:hover .haqu-feature-icon {
            transform: scale(1.08) rotate(-4deg);
        }

        .haqu-feature-card-1 .haqu-feature-icon {
            background: linear-gradient(135deg, #059669, #14b8a6);
        }

        .haqu-feature-card-2 .haqu-feature-icon {
            background: linear-gradient(135deg, #0d9488, #06b6d4);
        }

        .haqu-feature-card-3 .haqu-feature-icon {
            background: linear-gradient(135deg, #f59e0b, #fb923c);
        }

        .haqu-feature-content {
            flex: 1;
            min-width: 0;
        }

        .haqu-feature-content h3 {
            margin: 0;
            color: var(--haqu-slate-950);
            font-size: 18px;
            line-height: 1.35;
            font-weight: 900;
        }

        .haqu-feature-content p {
            margin: 7px 0 0;
            color: var(--haqu-slate-600);
            font-size: 14px;
            line-height: 1.7;
        }

        .haqu-feature-arrow {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 35px;
            height: 35px;
            flex: 0 0 35px;
            border-radius: 999px;
            color: #047857;
            background: #ecfdf5;
            opacity: 0;
            transform: translateX(-5px);
            transition:
                opacity 220ms ease,
                transform 220ms ease;
        }

        .haqu-feature-arrow svg {
            width: 16px;
            height: 16px;
        }

        .haqu-feature-card:hover .haqu-feature-arrow {
            opacity: 1;
            transform: translateX(0);
        }

        /*
        |--------------------------------------------------------------------------
        | Schedule
        |--------------------------------------------------------------------------
        */

        .haqu-schedule-section {
            position: relative;
            isolation: isolate;
            overflow: hidden;
            padding: 100px 0;
            color: #ffffff;
            background:
                linear-gradient(
                    135deg,
                    #022c22 0%,
                    #064e3b 50%,
                    #115e59 100%
                );
        }

        .haqu-schedule-glow {
            position: absolute;
            z-index: -1;
            width: 420px;
            height: 420px;
            border-radius: 999px;
            filter: blur(110px);
            pointer-events: none;
        }

        .haqu-schedule-glow-left {
            left: -220px;
            top: -60px;
            background: rgba(52, 211, 153, 0.18);
        }

        .haqu-schedule-glow-right {
            right: -220px;
            bottom: -100px;
            background: rgba(34, 211, 238, 0.12);
        }

        .haqu-schedule-heading {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            gap: 40px;
        }

        .haqu-section-title-light {
            color: #ffffff;
        }

        .haqu-section-title-light > span {
            display: block;
            color: #a7f3d0;
        }

        .haqu-schedule-description {
            max-width: 660px;
            margin: 20px 0 0;
            color: rgba(209, 250, 229, 0.76);
            font-size: 16px;
            line-height: 1.8;
        }

        .haqu-empty-schedule {
            margin-top: 42px;
            padding: 58px 25px;
            border: 1px solid rgba(255, 255, 255, 0.14);
            border-radius: 28px;
            text-align: center;
            background: rgba(255, 255, 255, 0.075);
            box-shadow: 0 25px 65px rgba(2, 6, 23, 0.2);
            backdrop-filter: blur(18px);
        }

        .haqu-empty-icon {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 62px;
            height: 62px;
            margin: 0 auto;
            border: 1px solid rgba(255, 255, 255, 0.13);
            border-radius: 19px;
            color: #6ee7b7;
            background: rgba(255, 255, 255, 0.08);
        }

        .haqu-empty-icon svg {
            width: 28px;
            height: 28px;
        }

        .haqu-empty-schedule h3 {
            margin: 20px 0 0;
            color: #ffffff;
            font-size: 19px;
            font-weight: 900;
        }

        .haqu-empty-schedule p {
            max-width: 520px;
            margin: 10px auto 0;
            color: rgba(209, 250, 229, 0.72);
            font-size: 14px;
            line-height: 1.7;
        }

        .haqu-empty-link {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin-top: 24px;
            color: #a7f3d0;
            font-size: 13px;
            font-weight: 900;
            text-decoration: none;
        }

        .haqu-empty-link svg {
            width: 16px;
            height: 16px;
            transition: transform 200ms ease;
        }

        .haqu-empty-link:hover svg {
            transform: translateX(4px);
        }

        .haqu-schedule-groups {
            display: grid;
            gap: 42px;
            margin-top: 45px;
        }

        .haqu-teacher-heading {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .haqu-teacher-icon {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 38px;
            height: 38px;
            flex: 0 0 38px;
            border-radius: 13px;
            color: #fde68a;
            background: rgba(253, 230, 138, 0.1);
            border: 1px solid rgba(253, 230, 138, 0.13);
        }

        .haqu-teacher-icon svg {
            width: 17px;
            height: 17px;
        }

        .haqu-teacher-heading h3 {
            margin: 0;
            color: #d1fae5;
            font-size: 16px;
            font-weight: 900;
        }

        .haqu-teacher-line {
            height: 1px;
            flex: 1;
            background:
                linear-gradient(
                    90deg,
                    rgba(255, 255, 255, 0.16),
                    transparent
                );
        }

        .haqu-schedule-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 15px;
            margin-top: 16px;
        }

        .haqu-schedule-card {
            overflow: hidden;
            padding: 21px;
            border: 1px solid rgba(255, 255, 255, 0.14);
            border-radius: 22px;
            background: rgba(255, 255, 255, 0.075);
            box-shadow: 0 18px 45px rgba(2, 6, 23, 0.12);
            backdrop-filter: blur(18px);
            transition:
                transform 260ms ease,
                border-color 260ms ease,
                background-color 260ms ease,
                box-shadow 260ms ease;
        }

        .haqu-schedule-card:hover {
            transform: translateY(-5px);
            border-color: rgba(255, 255, 255, 0.24);
            background: rgba(255, 255, 255, 0.115);
            box-shadow: 0 25px 60px rgba(2, 6, 23, 0.22);
        }

        .haqu-schedule-card-top {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 15px;
        }

        .haqu-date-badge,
        .haqu-status-badge {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            min-height: 28px;
            padding: 6px 10px;
            border-radius: 999px;
            font-size: 10px;
            line-height: 1;
            font-weight: 900;
        }

        .haqu-date-badge {
            color: #fde68a;
            border: 1px solid rgba(253, 230, 138, 0.14);
            background: rgba(253, 230, 138, 0.1);
        }

        .haqu-date-badge svg {
            width: 13px;
            height: 13px;
        }

        .haqu-status-badge {
            flex: 0 0 auto;
            color: #a7f3d0;
            border: 1px solid rgba(167, 243, 208, 0.13);
            background: rgba(167, 243, 208, 0.1);
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }

        .haqu-schedule-card h4 {
            margin: 14px 0 0;
            color: #ffffff;
            font-size: 19px;
            line-height: 1.35;
            font-weight: 900;
            overflow-wrap: anywhere;
        }

        .haqu-schedule-meta {
            display: grid;
            gap: 9px;
            margin-top: 20px;
        }

        .haqu-schedule-meta > div {
            display: flex;
            align-items: center;
            gap: 10px;
            min-width: 0;
            padding: 11px 12px;
            border-radius: 13px;
            color: #e2e8f0;
            font-size: 13px;
            font-weight: 700;
            background: rgba(2, 6, 23, 0.13);
        }

        .haqu-schedule-meta > div > span:last-child {
            min-width: 0;
            overflow-wrap: anywhere;
        }

        .haqu-meta-icon {
            display: flex;
            flex: 0 0 auto;
            color: #6ee7b7;
        }

        .haqu-meta-icon svg {
            width: 16px;
            height: 16px;
        }

        /*
        |--------------------------------------------------------------------------
        | FAQ
        |--------------------------------------------------------------------------
        */

        .haqu-faq-section {
            position: relative;
            overflow: hidden;
            padding: 100px 0;
            background:
                linear-gradient(
                    135deg,
                    #ffffff,
                    #f8fafc 45%,
                    rgba(236, 253, 245, 0.68)
                );
        }

        .haqu-faq-glow-left {
            left: -190px;
            top: 0;
            background: rgba(209, 250, 229, 0.7);
        }

        .haqu-faq-glow-right {
            right: -190px;
            bottom: -80px;
            background: rgba(207, 250, 254, 0.65);
        }

        .haqu-faq-container {
            max-width: 1024px;
        }

        .haqu-section-heading-center {
            text-align: center;
        }

        .haqu-section-heading-center .haqu-gradient-text {
            margin-left: auto;
            margin-right: auto;
        }

        .haqu-description-center {
            margin-left: auto;
            margin-right: auto;
        }

        .haqu-faq-list {
            display: grid;
            gap: 12px;
            margin-top: 43px;
        }

        .haqu-faq-item {
            overflow: hidden;
            border: 1px solid #d1fae5;
            border-radius: 21px;
            background: rgba(255, 255, 255, 0.94);
            box-shadow: 0 14px 38px rgba(6, 95, 70, 0.055);
            transition:
                border-color 240ms ease,
                box-shadow 240ms ease,
                transform 240ms ease;
        }

        .haqu-faq-item:hover {
            transform: translateY(-2px);
            box-shadow: 0 20px 45px rgba(6, 95, 70, 0.1);
        }

        .haqu-faq-item.is-open {
            border-color: #a7f3d0;
            box-shadow: 0 22px 55px rgba(16, 185, 129, 0.13);
        }

        .haqu-faq-button {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            width: 100%;
            padding: 20px 22px;
            border: 0;
            color: var(--haqu-slate-950);
            text-align: left;
            background: transparent;
            cursor: pointer;
        }

        .haqu-faq-question {
            display: flex;
            align-items: center;
            gap: 14px;
            min-width: 0;
            font-size: 15px;
            line-height: 1.55;
            font-weight: 900;
        }

        .haqu-faq-question-icon {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            flex: 0 0 40px;
            border: 1px solid #d1fae5;
            border-radius: 13px;
            color: #047857;
            background: linear-gradient(135deg, #ecfdf5, #f0fdfa);
        }

        .haqu-faq-question-icon svg {
            width: 19px;
            height: 19px;
        }

        .haqu-faq-chevron {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 36px;
            height: 36px;
            flex: 0 0 36px;
            border: 1px solid #e2e8f0;
            border-radius: 999px;
            color: #64748b;
            background: #f8fafc;
            transition:
                transform 300ms ease,
                color 300ms ease,
                background-color 300ms ease;
        }

        .haqu-faq-chevron svg {
            width: 17px;
            height: 17px;
        }

        .haqu-faq-item.is-open .haqu-faq-chevron {
            color: #047857;
            background: #ecfdf5;
            transform: rotate(180deg);
        }

        .haqu-faq-panel {
            max-height: 0;
            overflow: hidden;
            transition: max-height 400ms ease;
        }

        .haqu-faq-answer {
            padding: 0 22px 22px 76px;
            color: var(--haqu-slate-600);
            font-size: 14px;
            line-height: 1.8;
        }

        .haqu-faq-empty {
            padding: 50px 20px;
            border: 1px dashed #a7f3d0;
            border-radius: 24px;
            text-align: center;
            background: rgba(255, 255, 255, 0.85);
        }

        .haqu-faq-empty-icon {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 56px;
            height: 56px;
            margin: 0 auto;
            border-radius: 17px;
            color: #047857;
            background: #ecfdf5;
        }

        .haqu-faq-empty p {
            margin: 15px 0 0;
            color: #64748b;
            font-size: 14px;
            font-weight: 800;
        }

        .haqu-faq-footer {
            margin-top: 30px;
            text-align: center;
        }

        /*
        |--------------------------------------------------------------------------
        | CTA
        |--------------------------------------------------------------------------
        */

        .haqu-cta-section {
            padding: 0 0 95px;
            background: #ffffff;
        }

        .haqu-cta-card {
            position: relative;
            isolation: isolate;
            overflow: hidden;
            padding: 75px 30px;
            border-radius: 31px;
            text-align: center;
            color: #ffffff;
            background:
                linear-gradient(
                    135deg,
                    #022c22 0%,
                    #047857 55%,
                    #0f766e 100%
                );
            box-shadow: 0 35px 80px rgba(6, 95, 70, 0.24);
        }

        .haqu-cta-glow {
            position: absolute;
            z-index: -1;
            width: 360px;
            height: 360px;
            border-radius: 999px;
            filter: blur(100px);
        }

        .haqu-cta-glow-left {
            left: -180px;
            top: -180px;
            background: rgba(110, 231, 183, 0.2);
        }

        .haqu-cta-glow-right {
            right: -180px;
            bottom: -180px;
            background: rgba(165, 243, 252, 0.18);
        }

        .haqu-cta-content {
            position: relative;
            max-width: 760px;
            margin: 0 auto;
        }

        .haqu-cta-content h2 {
            margin: 22px 0 0;
            font-family: Georgia, "Times New Roman", serif;
            font-size: clamp(37px, 5vw, 59px);
            line-height: 1.07;
            letter-spacing: -0.04em;
            font-weight: 900;
        }

        .haqu-cta-content h2 span {
            display: block;
            color: #a7f3d0;
        }

        .haqu-cta-content p {
            max-width: 670px;
            margin: 22px auto 0;
            color: rgba(236, 253, 245, 0.8);
            font-size: 16px;
            line-height: 1.85;
        }

        .haqu-cta-content .haqu-button {
            margin-top: 30px;
        }

        /*
        |--------------------------------------------------------------------------
        | Animations
        |--------------------------------------------------------------------------
        */

        @keyframes haquFloating {
            0%,
            100% {
                transform: translate3d(0, 0, 0) scale(1);
            }

            50% {
                transform: translate3d(0, -15px, 0) scale(1.04);
            }
        }

        [data-haqu-reveal] {
            opacity: 1;
            transform: translateY(0);
        }

        [data-haqu-reveal].haqu-reveal-pending {
            opacity: 0;
            transform: translateY(24px);
            transition:
                opacity 700ms ease,
                transform 700ms ease;
        }

        [data-haqu-reveal].haqu-reveal-pending.is-visible {
            opacity: 1;
            transform: translateY(0);
        }

        /*
        |--------------------------------------------------------------------------
        | Responsive
        |--------------------------------------------------------------------------
        */

        @media (max-width: 1023px) {
            .haqu-container {
                padding-left: 24px;
                padding-right: 24px;
            }

            .haqu-hero {
                min-height: auto;
            }

            .haqu-hero-grid {
                display: block;
                padding-top: 155px;
                padding-bottom: 65px;
            }

            .haqu-hero-panel-wrapper {
                display: none;
            }

            .haqu-mobile-stats {
                display: grid;
            }

            .haqu-about-grid {
                grid-template-columns: 1fr;
                gap: 48px;
            }

            .haqu-schedule-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 767px) {
            .haqu-container {
                padding-left: 18px;
                padding-right: 18px;
            }

            .haqu-hero-grid {
                padding-top: 125px;
                padding-bottom: 48px;
            }

            .haqu-hero-image {
                object-position: 64% center;
            }

            .haqu-hero-title {
                font-size: 62px;
            }

            .haqu-hero-subtitle {
                margin-top: 20px;
                font-size: 31px;
            }

            .haqu-hero-description {
                margin-top: 20px;
                font-size: 15px;
                line-height: 1.75;
            }

            .haqu-hero-actions {
                display: grid;
                grid-template-columns: 1fr;
            }

            .haqu-button {
                width: 100%;
            }

            .haqu-mobile-stats {
                gap: 7px;
            }

            .haqu-stat-card {
                padding: 14px 5px;
                border-radius: 15px;
            }

            .haqu-stat-card strong {
                font-size: 22px;
            }

            .haqu-about-section,
            .haqu-schedule-section,
            .haqu-faq-section {
                padding-top: 72px;
                padding-bottom: 72px;
            }

            .haqu-section-title {
                font-size: 39px;
            }

            .haqu-gradient-text {
                width: auto;
            }

            .haqu-section-description {
                margin-top: 19px;
                font-size: 15px;
                line-height: 1.8;
            }

            .haqu-feature-card {
                align-items: flex-start;
                padding: 18px;
                border-radius: 20px;
            }

            .haqu-feature-icon {
                width: 48px;
                height: 48px;
                flex-basis: 48px;
                border-radius: 15px;
            }

            .haqu-feature-arrow {
                display: none;
            }

            .haqu-schedule-heading {
                align-items: stretch;
                flex-direction: column;
            }

            .haqu-schedule-heading .haqu-button {
                width: fit-content;
            }

            .haqu-empty-schedule {
                padding: 45px 20px;
                border-radius: 23px;
            }

            .haqu-schedule-grid {
                grid-template-columns: 1fr;
            }

            .haqu-schedule-card {
                border-radius: 20px;
            }

            .haqu-schedule-card-top {
                gap: 10px;
            }

            .haqu-faq-button {
                align-items: flex-start;
                padding: 17px;
            }

            .haqu-faq-question {
                align-items: flex-start;
                gap: 11px;
                font-size: 14px;
            }

            .haqu-faq-question-icon {
                width: 37px;
                height: 37px;
                flex-basis: 37px;
            }

            .haqu-faq-answer {
                padding: 0 17px 20px 65px;
            }

            .haqu-cta-section {
                padding-bottom: 70px;
            }

            .haqu-cta-card {
                padding: 55px 20px;
                border-radius: 25px;
            }

            .haqu-cta-content h2 {
                font-size: 39px;
            }
        }

        @media (max-width: 390px) {
            .haqu-container {
                padding-left: 14px;
                padding-right: 14px;
            }

            .haqu-hero-title {
                font-size: 54px;
            }

            .haqu-hero-subtitle {
                font-size: 27px;
            }

            .haqu-section-title,
            .haqu-cta-content h2 {
                font-size: 34px;
            }

            .haqu-badge {
                font-size: 9px;
            }

            .haqu-date-badge,
            .haqu-status-badge {
                font-size: 9px;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            .haqu-page *,
            .haqu-page *::before,
            .haqu-page *::after {
                scroll-behavior: auto !important;
                animation-duration: 0.01ms !important;
                animation-iteration-count: 1 !important;
                transition-duration: 0.01ms !important;
            }

            [data-haqu-reveal] {
                opacity: 1 !important;
                transform: none !important;
            }

            [data-haqu-tilt] {
                transform: none !important;
            }
        }
    </style>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const reduceMotion = window.matchMedia(
                '(prefers-reduced-motion: reduce)'
            ).matches;

            /*
             * Lucide refresh
             */
            if (window.lucide && typeof window.lucide.createIcons === 'function') {
                window.lucide.createIcons();
            }

            /*
             * Safe scroll reveal
             *
             * Elemen default tetap terlihat.
             * Class transparan baru dipasang setelah JavaScript siap.
             */
            const revealElements = Array.from(
                document.querySelectorAll('[data-haqu-reveal]')
            );

            if (!reduceMotion && 'IntersectionObserver' in window) {
                revealElements.forEach(function (element) {
                    element.classList.add('haqu-reveal-pending');
                });

                const revealObserver = new IntersectionObserver(
                    function (entries, observer) {
                        entries.forEach(function (entry) {
                            if (!entry.isIntersecting) return;

                            entry.target.classList.add('is-visible');
                            observer.unobserve(entry.target);
                        });
                    },
                    {
                        threshold: 0.1,
                        rootMargin: '0px 0px -25px 0px',
                    }
                );

                revealElements.forEach(function (element) {
                    revealObserver.observe(element);
                });

                /*
                 * Fallback agar tidak ada elemen yang tertinggal transparan.
                 */
                window.setTimeout(function () {
                    revealElements.forEach(function (element) {
                        element.classList.add('is-visible');
                    });
                }, 1800);
            }

            /*
             * Counter animation
             */
            const counters = Array.from(
                document.querySelectorAll('.haqu-counter')
            );

            function displayCounterTarget(counter) {
                const target = Number(counter.dataset.count || 0);

                counter.textContent = target.toLocaleString('id-ID');
            }

            function animateCounter(counter) {
                if (counter.dataset.animated === 'true') return;

                counter.dataset.animated = 'true';

                const target = Number(counter.dataset.count || 0);
                const duration = 1000;
                const startedAt = performance.now();

                counter.textContent = '0';

                function updateCounter(now) {
                    const progress = Math.min(
                        (now - startedAt) / duration,
                        1
                    );

                    const easedProgress =
                        1 - Math.pow(1 - progress, 3);

                    counter.textContent = Math.floor(
                        target * easedProgress
                    ).toLocaleString('id-ID');

                    if (progress < 1) {
                        window.requestAnimationFrame(updateCounter);
                        return;
                    }

                    displayCounterTarget(counter);
                }

                window.requestAnimationFrame(updateCounter);
            }

            if (
                !reduceMotion &&
                'IntersectionObserver' in window
            ) {
                const counterObserver = new IntersectionObserver(
                    function (entries, observer) {
                        entries.forEach(function (entry) {
                            if (!entry.isIntersecting) return;

                            animateCounter(entry.target);
                            observer.unobserve(entry.target);
                        });
                    },
                    {
                        threshold: 0.35,
                    }
                );

                counters.forEach(function (counter) {
                    counterObserver.observe(counter);
                });
            } else {
                counters.forEach(displayCounterTarget);
            }

            /*
             * FAQ accordion
             */
            const faqItems = Array.from(
                document.querySelectorAll('.haqu-faq-item')
            );

            function updateFaqPanel(item) {
                const panel = item.querySelector('.haqu-faq-panel');

                if (!panel) return;

                if (item.classList.contains('is-open')) {
                    panel.style.maxHeight = panel.scrollHeight + 'px';
                } else {
                    panel.style.maxHeight = '0px';
                }
            }

            faqItems.forEach(function (item) {
                const button = item.querySelector('.haqu-faq-button');

                updateFaqPanel(item);

                if (!button) return;

                button.addEventListener('click', function () {
                    const shouldOpen =
                        !item.classList.contains('is-open');

                    faqItems.forEach(function (otherItem) {
                        const otherButton =
                            otherItem.querySelector('.haqu-faq-button');

                        if (otherItem !== item) {
                            otherItem.classList.remove('is-open');

                            if (otherButton) {
                                otherButton.setAttribute(
                                    'aria-expanded',
                                    'false'
                                );
                            }

                            updateFaqPanel(otherItem);
                        }
                    });

                    item.classList.toggle('is-open', shouldOpen);

                    button.setAttribute(
                        'aria-expanded',
                        shouldOpen ? 'true' : 'false'
                    );

                    updateFaqPanel(item);
                });
            });

            window.addEventListener('resize', function () {
                faqItems.forEach(updateFaqPanel);
            });

            /*
             * Pointer spotlight
             */
            document
                .querySelectorAll('.haqu-interactive-card')
                .forEach(function (card) {
                    card.addEventListener('pointermove', function (event) {
                        const rect = card.getBoundingClientRect();

                        card.style.setProperty(
                            '--mouse-x',
                            event.clientX - rect.left + 'px'
                        );

                        card.style.setProperty(
                            '--mouse-y',
                            event.clientY - rect.top + 'px'
                        );
                    });
                });

            /*
             * Desktop tilt
             */
            if (
                !reduceMotion &&
                window.matchMedia('(pointer: fine)').matches
            ) {
                document
                    .querySelectorAll('[data-haqu-tilt]')
                    .forEach(function (card) {
                        card.addEventListener('pointermove', function (event) {
                            const rect = card.getBoundingClientRect();

                            const x = event.clientX - rect.left;
                            const y = event.clientY - rect.top;

                            const rotateY =
                                (x / rect.width - 0.5) * 5;

                            const rotateX =
                                (y / rect.height - 0.5) * -5;

                            card.style.transform =
                                'perspective(1000px)' +
                                ' rotateX(' + rotateX + 'deg)' +
                                ' rotateY(' + rotateY + 'deg)';
                        });

                        card.addEventListener('pointerleave', function () {
                            card.style.transform =
                                'perspective(1000px)' +
                                ' rotateX(0deg)' +
                                ' rotateY(0deg)';
                        });
                    });
            }
        });
    </script>
@endsection