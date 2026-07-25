<x-modal id="jadwal-halaqoh-create-modal" title="Tambah Jadwal Halaqoh" size="max-w-2xl">
    <form id="jadwal-halaqoh-create-form" action="{{ route('jadwal-halaqoh.store') }}" method="POST" class="space-y-5" data-jadwal-halaqoh-create-form>
        @csrf

        @include('jadwal-halaqoh.partials.form', ['idPrefix' => 'create-jadwal-halaqoh', 'groups' => $groups, 'statuses' => $statuses, 'days' => $days, 'teachers' => $teachers])

        <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
            <x-button type="button" variant="secondary" data-modal-close="jadwal-halaqoh-create-modal">Batal</x-button>
            <x-button type="submit">Simpan</x-button>
        </div>
    </form>
</x-modal>
