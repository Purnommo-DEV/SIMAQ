<x-modal id="user-show-modal" title="Detail User" size="max-w-xl">
    <dl class="grid gap-4 text-sm sm:grid-cols-2">
        <div class="sm:col-span-2">
            <dt class="font-medium text-slate-500">Nama</dt>
            <dd class="mt-1 font-semibold text-slate-900" data-user-show="name">-</dd>
        </div>
        <div>
            <dt class="font-medium text-slate-500">Username</dt>
            <dd class="mt-1 text-slate-900" data-user-show="username">-</dd>
        </div>
        <div>
            <dt class="font-medium text-slate-500">Email</dt>
            <dd class="mt-1 text-slate-900" data-user-show="email">-</dd>
        </div>
        <div>
            <dt class="font-medium text-slate-500">Role</dt>
            <dd class="mt-1 text-slate-900" data-user-show="role_name">-</dd>
        </div>
        <div data-user-show-section="teacher">
            <dt class="font-medium text-slate-500">Guru</dt>
            <dd class="mt-1 text-slate-900" data-user-show="teacher_name">-</dd>
        </div>
        <div data-user-show-section="participant">
            <dt class="font-medium text-slate-500">Profil Peserta</dt>
            <dd class="mt-1 text-slate-900" data-user-show="participant_name">-</dd>
        </div>
        <div>
            <dt class="font-medium text-slate-500">Nomor HP</dt>
            <dd class="mt-1 text-slate-900" data-user-show="phone">-</dd>
        </div>
        <div data-user-show-section="participant">
            <dt class="font-medium text-slate-500">Jenis Kelamin</dt>
            <dd class="mt-1 text-slate-900" data-user-show="gender_label">-</dd>
        </div>
        <div data-user-show-section="participant" class="sm:col-span-2">
            <dt class="font-medium text-slate-500">Alamat</dt>
            <dd class="mt-1 whitespace-pre-line text-slate-900" data-user-show="address">-</dd>
        </div>
        <div>
            <dt class="font-medium text-slate-500">Status</dt>
            <dd class="mt-1 text-slate-900" data-user-show="status_label">-</dd>
        </div>
        <div>
            <dt class="font-medium text-slate-500">Login Terakhir</dt>
            <dd class="mt-1 text-slate-900" data-user-show="last_login_at">-</dd>
        </div>
        <div>
            <dt class="font-medium text-slate-500">Dibuat</dt>
            <dd class="mt-1 text-slate-900" data-user-show="created_at">-</dd>
        </div>
        <div>
            <dt class="font-medium text-slate-500">Diubah</dt>
            <dd class="mt-1 text-slate-900" data-user-show="updated_at">-</dd>
        </div>
    </dl>
</x-modal>
