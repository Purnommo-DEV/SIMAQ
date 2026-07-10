<x-modal id="jurnal-pembinaan-edit-modal" title="Ubah Pembinaan Peserta" size="max-w-3xl">
    <form id="jurnal-pembinaan-edit-form" method="POST" class="space-y-5" data-jurnal-pembinaan-edit-form>
        @csrf
        @method('PUT')

        @include('jurnal-pembinaan.partials.form', ['idPrefix' => 'edit-jurnal-pembinaan', 'groups' => $groups])

        <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
            <x-button type="button" variant="secondary" data-modal-close="jurnal-pembinaan-edit-modal">Batal</x-button>
            <x-button type="submit">Simpan Perubahan Pembinaan</x-button>
        </div>
    </form>
</x-modal>
