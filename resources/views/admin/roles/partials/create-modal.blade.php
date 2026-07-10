<x-modal id="role-create-modal" title="Tambah Role" size="max-w-4xl">
    <form id="role-create-form" action="{{ route('roles.store') }}" method="POST" class="space-y-5" data-role-create-form>
        @csrf

        @include('admin.roles.partials.form', [
            'idPrefix' => 'create-role',
            'permissionGroups' => $permissionGroups,
        ])

        <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            <x-button type="button" variant="secondary" data-modal-close="role-create-modal">Batal</x-button>
            <x-button type="submit">
                <i data-lucide="save" class="h-4 w-4"></i>
                Simpan
            </x-button>
        </div>
    </form>
</x-modal>
