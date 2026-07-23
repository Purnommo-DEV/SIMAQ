<x-modal id="keanggotaan-halaqoh-edit-modal" title="Ubah Keanggotaan Halaqoh" size="max-w-2xl">
    <form id="keanggotaan-halaqoh-edit-form" method="POST" class="space-y-5" data-keanggotaan-halaqoh-edit-form>
        @csrf
        @method('PUT')

        @include('keanggotaan-halaqoh.partials.form', ['idPrefix' => 'edit-keanggotaan-halaqoh', 'participants' => $membershipCandidates, 'groups' => $groups, 'statuses' => $statuses, 'withLeftAt' => true])

        <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
            <x-button type="button" variant="secondary" data-modal-close="keanggotaan-halaqoh-edit-modal">Batal</x-button>
            <x-button type="submit">Simpan Perubahan</x-button>
        </div>
    </form>
</x-modal>
