<x-modal id="halaqoh-create-modal" title="Tambah Halaqoh" size="max-w-2xl">
    <form id="halaqoh-create-form" action="{{ route('halaqoh.store') }}" method="POST" class="space-y-5" data-halaqoh-create-form>
        @csrf

        @include('halaqoh.partials.form', ['idPrefix' => 'create-halaqoh', 'days' => $days, 'statuses' => $statuses, 'teachers' => $teachers, 'genders' => $genders])

        <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            <x-button type="button" variant="secondary" data-modal-close="halaqoh-create-modal">Batal</x-button>
            <x-button type="submit">
                <i data-lucide="save" class="h-4 w-4"></i>
                Simpan
            </x-button>
        </div>
    </form>
</x-modal>
