<x-modal id="registration-show-modal" title="Detail Pendaftaran" size="max-w-2xl">
    <div class="space-y-5">
        <div class="rounded-2xl border border-emerald-100 bg-emerald-50 p-4">
            <p class="text-xs font-black uppercase text-emerald-700">Calon User</p>
            <h3 class="mt-2 break-words text-xl font-black text-emerald-950" data-registration-show="full_name">-</h3>
            <p class="mt-1 break-words text-sm font-bold text-emerald-800">@<span data-registration-show="username">-</span></p>
        </div>

        <dl class="grid gap-4 sm:grid-cols-2">
            @foreach ([
                ['label' => 'Jenis Kelamin', 'key' => 'gender_label'],
                ['label' => 'Nomor WhatsApp', 'key' => 'phone'],
                ['label' => 'Tanggal Lahir', 'key' => 'birth_date_label'],
                ['label' => 'Halaqoh Pilihan', 'key' => 'group_label'],
                ['label' => 'Status', 'key' => 'status_label'],
                ['label' => 'Dikirim', 'key' => 'created_at'],
                ['label' => 'Direview Oleh', 'key' => 'reviewer_name'],
                ['label' => 'Waktu Review', 'key' => 'reviewed_at'],
            ] as $item)
                <div class="min-w-0">
                    <dt class="text-xs font-bold text-slate-500">{{ $item['label'] }}</dt>
                    <dd class="mt-1 break-words text-sm font-black text-slate-900" data-registration-show="{{ $item['key'] }}">-</dd>
                </div>
            @endforeach
            <div class="min-w-0 sm:col-span-2">
                <dt class="text-xs font-bold text-slate-500">Alamat</dt>
                <dd class="mt-1 whitespace-pre-line break-words text-sm font-semibold text-slate-900" data-registration-show="address">-</dd>
            </div>
            <div class="min-w-0 sm:col-span-2">
                <dt class="text-xs font-bold text-slate-500">Catatan Pendaftar</dt>
                <dd class="mt-1 whitespace-pre-line break-words text-sm font-semibold text-slate-900" data-registration-show="notes">-</dd>
            </div>
            <div class="min-w-0 sm:col-span-2">
                <dt class="text-xs font-bold text-slate-500">Catatan Keputusan</dt>
                <dd class="mt-1 whitespace-pre-line break-words text-sm font-semibold text-slate-900" data-registration-show="decision_notes">-</dd>
            </div>
        </dl>

        <div class="flex justify-end">
            <x-button type="button" variant="secondary" data-modal-close="registration-show-modal">Tutup</x-button>
        </div>
    </div>
</x-modal>
