<x-modal id="faq-create-modal" title="Tambah FAQ" size="max-w-3xl">
    <form method="POST" action="{{ route('faq.store') }}" data-faq-create-form>
        @csrf
        @include('settings.faq.partials.form', [
            'idPrefix' => 'faq-create',
            'categories' => $categories,
            'statuses' => $statuses,
        ])

        <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
            <x-button type="button" variant="secondary" data-modal-close="faq-create-modal">Batal</x-button>
            <x-button type="submit">
                <i data-lucide="save" class="h-4 w-4"></i>
                Simpan FAQ
            </x-button>
        </div>
    </form>
</x-modal>
