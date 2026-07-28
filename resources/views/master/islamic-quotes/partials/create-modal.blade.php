<x-modal id="islamic-quote-create-modal" title="Tambah Kutipan Islami" size="max-w-2xl">
    <form id="islamic-quote-create-form" action="{{ route('islamic-quotes.store') }}" method="POST" class="space-y-5" data-islamic-quote-create-form>
        @csrf

        @include('master.islamic-quotes.partials.form', [
            'idPrefix' => 'create-islamic-quote',
            'categories' => $categories,
            'statuses' => $statuses,
        ])

        <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            <x-button type="button" variant="secondary" data-modal-close="islamic-quote-create-modal">Batal</x-button>
            <x-button type="submit">
                <i data-lucide="save" class="h-4 w-4"></i>
                Simpan Kutipan
            </x-button>
        </div>
    </form>
</x-modal>
