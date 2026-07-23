@extends('layouts.public')

@section('title', 'Direktori Halaqah - HAQU')

@section('content')
    <section class="border-b border-emerald-100 bg-emerald-50 py-12 sm:py-16">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <p class="text-sm font-extrabold uppercase text-emerald-700">Direktori Publik</p>
            <h1 class="mt-3 text-3xl font-extrabold text-slate-950 sm:text-4xl">Halaqah Aktif</h1>
            <p class="mt-4 max-w-2xl text-base leading-7 text-slate-600">Temukan kelompok belajar, guru pengampu, jadwal rutin, dan lokasi pertemuan.</p>
        </div>
    </section>

    <section class="py-12 sm:py-16">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            @forelse ($halaqohGroups as $teacher => $groups)
                <section aria-labelledby="directory-teacher-{{ $loop->index }}" class="mb-12 last:mb-0">
                    <div class="flex items-center gap-3 border-b border-slate-200 pb-4">
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-amber-100 text-amber-800">
                            <i data-lucide="graduation-cap" class="h-5 w-5"></i>
                        </div>
                        <div>
                            <p class="text-xs font-bold uppercase text-slate-500">Guru Pengampu</p>
                            <h2 id="directory-teacher-{{ $loop->index }}" class="text-lg font-extrabold text-slate-950">{{ $teacher }}</h2>
                        </div>
                    </div>

                    <div class="mt-5 grid gap-4 md:grid-cols-2">
                        @foreach ($groups as $group)
                            <article class="min-w-0 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="text-xs font-extrabold uppercase text-emerald-700">{{ $group['program_name'] }}</p>
                                        <h3 class="mt-2 break-words text-lg font-extrabold text-slate-950">{{ $group['group_name'] }}</h3>
                                    </div>
                                    <span class="shrink-0 text-xs font-extrabold text-emerald-700">{{ $group['status'] }}</span>
                                </div>

                                <dl class="mt-5 grid gap-4 sm:grid-cols-3">
                                    <div class="min-w-0">
                                        <dt class="text-xs font-bold text-slate-500">Jadwal</dt>
                                        <dd class="mt-1 break-words text-sm font-bold text-slate-800">{{ $group['schedule'] }}</dd>
                                    </div>
                                    <div class="min-w-0">
                                        <dt class="text-xs font-bold text-slate-500">Lokasi</dt>
                                        <dd class="mt-1 break-words text-sm font-bold text-slate-800">{{ $group['location'] ?: 'Masjid Ummuh' }}</dd>
                                    </div>
                                    <div>
                                        <dt class="text-xs font-bold text-slate-500">Peserta</dt>
                                        <dd class="mt-1 text-sm font-bold text-slate-800">{{ number_format($group['participant_count']) }} aktif</dd>
                                    </div>
                                </dl>
                            </article>
                        @endforeach
                    </div>
                </section>
            @empty
                <div class="border-y border-slate-200 py-14 text-center">
                    <i data-lucide="book-open-check" class="mx-auto h-9 w-9 text-emerald-700"></i>
                    <h2 class="mt-4 text-lg font-extrabold text-slate-950">Belum ada halaqah aktif</h2>
                </div>
            @endforelse
        </div>
    </section>
@endsection
