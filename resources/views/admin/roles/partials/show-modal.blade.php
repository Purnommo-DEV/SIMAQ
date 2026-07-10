<x-modal id="role-show-modal" title="Detail Role" size="max-w-2xl">
    <dl class="grid gap-4 text-sm sm:grid-cols-2">
        <div>
            <dt class="font-medium text-slate-500">Role</dt>
            <dd class="mt-1 font-semibold text-slate-900" data-role-show="name">-</dd>
        </div>
        <div>
            <dt class="font-medium text-slate-500">Kode</dt>
            <dd class="mt-1 text-slate-900" data-role-show="code">-</dd>
        </div>
        <div class="sm:col-span-2">
            <dt class="font-medium text-slate-500">Deskripsi</dt>
            <dd class="mt-1 text-slate-900" data-role-show="description">-</dd>
        </div>
        <div>
            <dt class="font-medium text-slate-500">Dibuat</dt>
            <dd class="mt-1 text-slate-900" data-role-show="created_at">-</dd>
        </div>
        <div>
            <dt class="font-medium text-slate-500">Diubah</dt>
            <dd class="mt-1 text-slate-900" data-role-show="updated_at">-</dd>
        </div>
    </dl>

    <div class="mt-5">
        <p class="text-sm font-semibold text-slate-900">Permission</p>
        <div class="mt-3 flex flex-wrap gap-2" data-role-show="permissions"></div>
    </div>
</x-modal>
