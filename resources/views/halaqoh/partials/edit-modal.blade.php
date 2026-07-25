<x-modal id="halaqoh-edit-modal" title="Ubah Halaqoh" size="max-w-2xl">
    <form id="halaqoh-edit-form" method="POST" class="space-y-5" data-halaqoh-edit-form>
        @csrf
        @method('PUT')

        @include('halaqoh.partials.form', ['idPrefix' => 'edit-halaqoh', 'days' => $days, 'statuses' => $statuses, 'teachers' => $teachers, 'genders' => $genders])

        <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            <x-button type="button" variant="secondary" data-modal-close="halaqoh-edit-modal">Batal</x-button>
            <x-button type="submit">
                <i data-lucide="save" class="h-4 w-4"></i>
                Simpan Perubahan
            </x-button>
        </div>
    </form>
</x-modal>
