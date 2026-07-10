@props([
    'id',
    'title' => null,
    'size' => 'max-w-lg',
])

<div id="{{ $id }}" data-modal aria-hidden="true" class="fixed inset-0 z-50 hidden overflow-hidden">
    <div class="flex min-h-dvh items-end justify-center bg-slate-950/60 p-2 backdrop-blur-sm sm:items-center sm:p-4">
        <div data-modal-panel class="flex max-h-[calc(100dvh-1rem)] w-full {{ $size }} flex-col overflow-hidden rounded-3xl bg-white shadow-2xl shadow-slate-950/20 ring-1 ring-white/60 sm:max-h-[calc(100dvh-2rem)]">
            @if ($title)
                <div class="relative flex shrink-0 items-center justify-between gap-3 border-b border-slate-200 bg-gradient-to-r from-emerald-50 via-white to-amber-50 px-5 py-4">
                    <div class="simaq-pattern pointer-events-none absolute inset-0 opacity-15"></div>
                    <h2 class="relative min-w-0 break-words text-base font-black text-slate-950">{{ $title }}</h2>
                    <button type="button" data-modal-close="{{ $id }}" class="relative inline-flex h-11 w-11 items-center justify-center rounded-2xl text-slate-500 transition hover:bg-white hover:text-slate-900 focus:outline-none focus:ring-2 focus:ring-emerald-600" aria-label="Tutup modal">
                        <i data-lucide="x" class="h-5 w-5"></i>
                    </button>
                </div>
            @endif

            <div class="min-h-0 flex-1 overflow-y-auto overscroll-contain px-4 py-5 sm:px-6 sm:py-6">
                {{ $slot }}
            </div>
        </div>
    </div>
</div>
