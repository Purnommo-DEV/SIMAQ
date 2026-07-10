<x-modal id="role-edit-modal" title="Ubah Role" size="max-w-4xl">
    <form id="role-edit-form" method="POST" class="space-y-5" data-role-edit-form>
        @csrf
        @method('PUT')

        @include('admin.roles.partials.form', [
            'idPrefix' => 'edit-role',
            'permissionGroups' => $permissionGroups,
        ])

        <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            <x-button type="button" variant="secondary" data-modal-close="role-edit-modal">Batal</x-button>
            <x-button type="submit">
                <i data-lucide="save" class="h-4 w-4"></i>
                Simpan Perubahan
            </x-button>
        </div>
    </form>
</x-modal>
