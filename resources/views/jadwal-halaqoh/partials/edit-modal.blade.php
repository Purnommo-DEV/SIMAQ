<x-modal id="jadwal-halaqoh-edit-modal" title="Ubah Jadwal Halaqoh" size="max-w-2xl">
    <form id="jadwal-halaqoh-edit-form" method="POST" class="space-y-5" data-jadwal-halaqoh-edit-form>
        @csrf
        @method('PUT')

        @include('jadwal-halaqoh.partials.form', ['idPrefix' => 'edit-jadwal-halaqoh', 'groups' => $groups, 'statuses' => $statuses, 'days' => $days, 'teachers' => $teachers])

        <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
            <x-button type="button" variant="secondary" data-modal-close="jadwal-halaqoh-edit-modal">Batal</x-button>
            <x-button type="submit">Simpan Perubahan</x-button>
        </div>
    </form>
</x-modal>
