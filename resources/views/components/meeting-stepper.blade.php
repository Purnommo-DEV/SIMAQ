@props([
    'active' => 'absensi',
])

@php
    $steps = [
        [
            'key' => 'absensi',
            'number' => '1',
            'label' => 'Pertemuan',
            'description' => 'Catat kehadiran anggota',
            'href' => route('absensi.index'),
            'icon' => 'clipboard-check',
        ],
        [
            'key' => 'learning-notes',
            'number' => '2',
            'label' => 'Catatan Belajar Anggota',
            'description' => 'Baca riwayat dan isi catatan',
            'href' => route('jurnal-pembinaan.index'),
            'icon' => 'notebook-pen',
        ],
        [
            'key' => 'selesai',
            'number' => '3',
            'label' => 'Selesai',
            'description' => 'Tutup pertemuan hari ini',
            'href' => route('dashboard'),
            'icon' => 'layout-dashboard',
            'finish' => true,
        ],
    ];

    $activeIndex = collect($steps)->search(fn ($step) => $step['key'] === $active);
    $activeIndex = $activeIndex === false ? 0 : $activeIndex;
@endphp

<section {{ $attributes->merge(['class' => 'mb-6 overflow-hidden rounded-3xl border border-emerald-200 bg-white/90 p-3 shadow-xl shadow-emerald-900/5 sm:p-4']) }}>
    <div class="mb-3 flex items-center justify-between gap-3 px-1">
        <div class="min-w-0">
            <p class="text-xs font-black uppercase text-emerald-700">Meeting Workflow</p>
            <h2 class="mt-1 truncate text-lg font-black text-slate-950">Pertemuan Halaqoh</h2>
        </div>
        <span class="hidden rounded-full bg-emerald-50 px-3 py-1 text-xs font-black text-emerald-700 ring-1 ring-emerald-600/10 sm:inline-flex">
            Guided Mode
        </span>
    </div>

    <div class="grid gap-2 md:grid-cols-3">
        @foreach ($steps as $index => $step)
            @php
                $isActive = $index === $activeIndex;
                $isComplete = $index < $activeIndex;
                $classes = $isActive
                    ? 'border-emerald-500 bg-emerald-600 text-white shadow-lg shadow-emerald-700/18'
                    : ($isComplete
                        ? 'border-emerald-200 bg-emerald-50 text-emerald-900'
                        : 'border-slate-200 bg-slate-50 text-slate-700');
                $iconClasses = $isActive
                    ? 'bg-white/18 text-white ring-white/25'
                    : ($isComplete ? 'bg-emerald-600 text-white ring-emerald-600/20' : 'bg-white text-slate-500 ring-slate-200');
            @endphp

            @if ($step['finish'] ?? false)
                <button type="button" data-focus-end data-focus-finish-url="{{ $step['href'] }}" class="flex min-h-16 min-w-0 items-center gap-3 rounded-2xl border p-3 text-left transition hover:-translate-y-0.5 focus:outline-none focus:ring-2 focus:ring-emerald-500 {{ $classes }}">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl text-sm font-black ring-1 {{ $iconClasses }}">
                        {{ $step['number'] }}
                    </span>
                    <span class="min-w-0">
                        <span class="flex items-center gap-2 text-sm font-black">
                            <i data-lucide="{{ $step['icon'] }}" class="h-4 w-4"></i>
                            {{ $step['label'] }}
                        </span>
                        <span class="mt-1 block truncate text-xs font-semibold opacity-78">{{ $step['description'] }}</span>
                    </span>
                </button>
            @else
                <a href="{{ $step['href'] }}" class="flex min-h-16 min-w-0 items-center gap-3 rounded-2xl border p-3 transition hover:-translate-y-0.5 focus:outline-none focus:ring-2 focus:ring-emerald-500 {{ $classes }}">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl text-sm font-black ring-1 {{ $iconClasses }}">
                        {{ $step['number'] }}
                    </span>
                    <span class="min-w-0">
                        <span class="flex items-center gap-2 text-sm font-black">
                            <i data-lucide="{{ $step['icon'] }}" class="h-4 w-4"></i>
                            {{ $step['label'] }}
                        </span>
                        <span class="mt-1 block truncate text-xs font-semibold opacity-78">{{ $step['description'] }}</span>
                    </span>
                </a>
            @endif
        @endforeach
    </div>
</section>
