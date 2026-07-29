<x-modal id="jurnal-pembinaan-create-modal" title="Form Catatan Belajar" size="max-w-3xl">
    <form id="jurnal-pembinaan-create-form" action="{{ route('jurnal-pembinaan.store') }}" method="POST" class="space-y-5" data-jurnal-pembinaan-create-form>
        @csrf

        @include('jurnal-pembinaan.partials.form', ['idPrefix' => 'create-jurnal-pembinaan', 'groups' => $groups, 'isTeacherWorkflow' => $isTeacherWorkflow])

        <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
            <x-button type="button" variant="secondary" data-modal-close="jurnal-pembinaan-create-modal">Batal</x-button>
            <x-button type="submit">Simpan Catatan</x-button>
        </div>
    </form>
</x-modal>
