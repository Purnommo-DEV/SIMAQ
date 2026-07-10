<x-modal id="faq-edit-modal" title="Edit FAQ" size="max-w-3xl">
    <form method="POST" action="#" data-faq-edit-form>
        @csrf
        @method('PUT')
        @include('settings.faq.partials.form', [
            'idPrefix' => 'faq-edit',
            'categories' => $categories,
            'statuses' => $statuses,
        ])

        <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
            <x-button type="button" variant="secondary" data-modal-close="faq-edit-modal">Batal</x-button>
            <x-button type="submit">
                <i data-lucide="save" class="h-4 w-4"></i>
                Perbarui FAQ
            </x-button>
        </div>
    </form>
</x-modal>
