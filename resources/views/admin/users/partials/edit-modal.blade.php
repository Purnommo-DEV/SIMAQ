<x-modal id="user-edit-modal" title="Ubah User" size="max-w-2xl">
    <form id="user-edit-form" method="POST" class="space-y-5" data-user-edit-form>
        @csrf
        @method('PUT')

        @include('admin.users.partials.form', [
            'idPrefix' => 'edit-user',
            'roles' => $roles,
            'teachers' => $teachers,
            'participants' => $participants,
            'genders' => $genders,
            'statuses' => $statuses,
        ])

        <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            <x-button type="button" variant="secondary" data-modal-close="user-edit-modal">Batal</x-button>
            <x-button type="submit">
                <i data-lucide="save" class="h-4 w-4"></i>
                Simpan Perubahan
            </x-button>
        </div>
    </form>
</x-modal>
