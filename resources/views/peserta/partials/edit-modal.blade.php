<x-modal id="peserta-edit-modal" title="Ubah Peserta" size="max-w-2xl">
    <form id="peserta-edit-form" method="POST" class="space-y-5" data-peserta-edit-form>
        @csrf
        @method('PUT')

        @include('peserta.partials.form', ['idPrefix' => 'edit-peserta', 'genders' => $genders, 'statuses' => $statuses])

        <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            <x-button type="button" variant="secondary" data-modal-close="peserta-edit-modal">Batal</x-button>
            <x-button type="submit">
                <i data-lucide="save" class="h-4 w-4"></i>
                Simpan Perubahan
            </x-button>
        </div>
    </form>
</x-modal>
