<x-modal id="user-create-modal" title="Tambah User" size="max-w-2xl">
    <form id="user-create-form" action="{{ route('users.store') }}" method="POST" class="space-y-5" data-user-create-form>
        @csrf

        @include('admin.users.partials.form', [
            'idPrefix' => 'create-user',
            'roles' => $roles,
            'teachers' => $teachers,
            'participants' => $participants,
            'genders' => $genders,
            'statuses' => $statuses,
            'withPassword' => true,
        ])

        <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            <x-button type="button" variant="secondary" data-modal-close="user-create-modal">Batal</x-button>
            <x-button type="submit">
                <i data-lucide="save" class="h-4 w-4"></i>
                Simpan
            </x-button>
        </div>
    </form>
</x-modal>
