<x-modal id="absensi-create-modal" title="Input Absensi" size="max-w-4xl">
    <form id="absensi-create-form" action="{{ route('absensi.store') }}" method="POST" class="space-y-5" data-absensi-create-form>
        @csrf

        @include('absensi.partials.form', ['idPrefix' => 'create-absensi', 'groups' => $groups])

        <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
            <x-button type="button" variant="secondary" data-modal-close="absensi-create-modal">Batal</x-button>
            <x-button type="submit">Simpan</x-button>
        </div>
    </form>
</x-modal>
