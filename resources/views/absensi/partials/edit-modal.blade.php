<x-modal id="absensi-edit-modal" title="Ubah Absensi" size="max-w-4xl">
    <form id="absensi-edit-form" method="POST" class="space-y-5" data-absensi-edit-form>
        @csrf
        @method('PUT')

        @include('absensi.partials.form', ['idPrefix' => 'edit-absensi', 'groups' => $groups])

        <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
            <x-button type="button" variant="secondary" data-modal-close="absensi-edit-modal">Batal</x-button>
            <x-button type="submit">Simpan Perubahan</x-button>
        </div>
    </form>
</x-modal>
