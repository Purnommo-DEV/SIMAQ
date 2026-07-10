<x-modal id="guru-create-modal" title="Tambah Guru">
    <form id="guru-create-form" action="{{ route('guru.store') }}" method="POST" class="space-y-5" data-guru-create-form>
        @csrf

        @include('guru.partials.form', ['idPrefix' => 'create-guru', 'statuses' => $statuses])

        <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            <x-button type="button" variant="secondary" data-modal-close="guru-create-modal">Batal</x-button>
            <x-button type="submit">
                <i data-lucide="save" class="h-4 w-4"></i>
                Simpan
            </x-button>
        </div>
    </form>
</x-modal>
