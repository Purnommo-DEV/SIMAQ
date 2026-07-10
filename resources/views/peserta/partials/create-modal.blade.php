<x-modal id="peserta-create-modal" title="Tambah Peserta" size="max-w-2xl">
    <form id="peserta-create-form" action="{{ route('peserta.store') }}" method="POST" class="space-y-5" data-peserta-create-form>
        @csrf

        @include('peserta.partials.form', ['idPrefix' => 'create-peserta', 'genders' => $genders, 'statuses' => $statuses])

        <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            <x-button type="button" variant="secondary" data-modal-close="peserta-create-modal">Batal</x-button>
            <x-button type="submit">
                <i data-lucide="save" class="h-4 w-4"></i>
                Simpan
            </x-button>
        </div>
    </form>
</x-modal>
