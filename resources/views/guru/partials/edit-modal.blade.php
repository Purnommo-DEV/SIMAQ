<x-modal id="guru-edit-modal" title="Ubah Guru">
    <form id="guru-edit-form" method="POST" class="space-y-5" data-guru-edit-form>
        @csrf
        @method('PUT')

        @include('guru.partials.form', ['idPrefix' => 'edit-guru', 'statuses' => $statuses])

        <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            <x-button type="button" variant="secondary" data-modal-close="guru-edit-modal">Batal</x-button>
            <x-button type="submit">
                <i data-lucide="save" class="h-4 w-4"></i>
                Simpan Perubahan
            </x-button>
        </div>
    </form>
</x-modal>
