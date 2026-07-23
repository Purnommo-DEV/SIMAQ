<x-modal id="keanggotaan-halaqoh-create-modal" title="Tambah Keanggotaan Halaqoh" size="max-w-2xl">
    <form id="keanggotaan-halaqoh-create-form" action="{{ route('keanggotaan-halaqoh.store') }}" method="POST" class="space-y-5" data-keanggotaan-halaqoh-create-form>
        @csrf

        @include('keanggotaan-halaqoh.partials.form', ['idPrefix' => 'create-keanggotaan-halaqoh', 'participants' => $participantAccounts, 'groups' => $groups, 'statuses' => $statuses])

        <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
            <x-button type="button" variant="secondary" data-modal-close="keanggotaan-halaqoh-create-modal">Batal</x-button>
            <x-button type="submit">Simpan</x-button>
        </div>
    </form>
</x-modal>
