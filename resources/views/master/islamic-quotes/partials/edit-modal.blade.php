<x-modal id="islamic-quote-edit-modal" title="Ubah Kutipan Islami" size="max-w-2xl">
    <form id="islamic-quote-edit-form" method="POST" class="space-y-5" data-islamic-quote-edit-form>
        @csrf
        @method('PUT')

        @include('master.islamic-quotes.partials.form', [
            'idPrefix' => 'edit-islamic-quote',
            'categories' => $categories,
            'statuses' => $statuses,
        ])

        <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            <x-button type="button" variant="secondary" data-modal-close="islamic-quote-edit-modal">Batal</x-button>
            <x-button type="submit">
                <i data-lucide="save" class="h-4 w-4"></i>
                Simpan Perubahan
            </x-button>
        </div>
    </form>
</x-modal>
