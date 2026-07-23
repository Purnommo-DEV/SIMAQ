@extends('layouts.app')

@section('title', 'Riwayat Belajar Saya - HAQU')
@section('page-title', 'Riwayat Belajar')

@section('content')
    <x-page-header title="Riwayat Belajar Saya" subtitle="Catatan belajar permanen dari seluruh guru, ditampilkan dari yang terbaru." />

    @if ($history->isEmpty())
        <x-card>
            <x-empty-state title="Belum ada riwayat belajar" description="Catatan materi dan arahan guru akan tampil di sini setelah pertemuan." icon="history" />
        </x-card>
    @else
        <div class="mx-auto max-w-4xl">
            <div class="grid min-w-0 gap-4">
                @foreach ($history as $journal)
                    <article class="min-w-0 border-l-4 border-emerald-500 bg-white p-4 shadow-sm ring-1 ring-slate-200 sm:p-6">
                        <div class="min-w-0">
                            <p class="flex min-w-0 items-center gap-2 break-words text-sm font-black text-emerald-700">
                                <i data-lucide="calendar-days" class="h-4 w-4 shrink-0"></i>
                                {{ $journal->journal_date?->translatedFormat('l, d F Y') ?? '-' }}
                            </p>
                            <p class="mt-2 flex min-w-0 items-center gap-2 break-words text-sm font-semibold text-slate-600">
                                <i data-lucide="graduation-cap" class="h-4 w-4 shrink-0 text-amber-600"></i>
                                {{ $journal->teacherLabel() }}
                            </p>
                        </div>

                        <dl class="mt-5 grid min-w-0 gap-5">
                            <div>
                                <dt class="flex items-center gap-2 text-xs font-black uppercase text-slate-500">
                                    <i data-lucide="book-open" class="h-4 w-4 text-emerald-600"></i>
                                    Materi
                                </dt>
                                <dd class="mt-2 break-words text-base font-black leading-7 text-slate-950">{{ $journal->topic }}</dd>
                            </div>
                            <div class="border-t border-slate-100 pt-5">
                                <dt class="flex items-center gap-2 text-xs font-black uppercase text-slate-500">
                                    <i data-lucide="notebook-pen" class="h-4 w-4 text-amber-600"></i>
                                    Catatan Guru
                                </dt>
                                <dd class="mt-2 whitespace-pre-line break-words text-sm font-medium leading-7 text-slate-700">{{ $journal->note ?: 'Tidak ada catatan tambahan.' }}</dd>
                            </div>
                        </dl>
                    </article>
                @endforeach
            </div>

            <div class="mt-6">
                {{ $history->links() }}
            </div>
        </div>
    @endif
@endsection
