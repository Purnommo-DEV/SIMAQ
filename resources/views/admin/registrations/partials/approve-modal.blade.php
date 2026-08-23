<x-modal id="registration-approve-modal" title="Setujui Pendaftaran" size="max-w-lg">
    <form method="POST" class="space-y-5" data-registration-approve-form>
        @csrf
        @method('PUT')

        <div class="rounded-2xl border border-emerald-100 bg-emerald-50 p-4">
            <p class="text-sm font-black text-emerald-950">Aktifkan akun untuk <span data-registration-approve-name>-</span></p>
            <p class="mt-1 text-xs font-semibold leading-5 text-emerald-800">Password sementara diberikan kepada User setelah proses approval selesai.</p>
        </div>

        <div>
            <x-label for="registration-password" value="Password Sementara" required />
            <div class="relative mt-2">
                <x-input id="registration-password" class="pr-12" type="password" name="password" required minlength="8" autocomplete="new-password" />
                <button type="button" data-password-toggle="registration-password" class="absolute inset-y-0 right-0 inline-flex min-h-11 w-11 items-center justify-center text-slate-500 hover:text-slate-700 focus:outline-none focus:ring-2 focus:ring-inset focus:ring-emerald-600" aria-label="Tampilkan password" aria-pressed="false"><i data-lucide="eye" class="h-4 w-4"></i></button>
            </div>
        </div>
        <div>
            <x-label for="registration-password-confirmation" value="Konfirmasi Password" required />
            <div class="relative mt-2">
                <x-input id="registration-password-confirmation" class="pr-12" type="password" name="password_confirmation" required minlength="8" autocomplete="new-password" />
                <button type="button" data-password-toggle="registration-password-confirmation" class="absolute inset-y-0 right-0 inline-flex min-h-11 w-11 items-center justify-center text-slate-500 hover:text-slate-700 focus:outline-none focus:ring-2 focus:ring-inset focus:ring-emerald-600" aria-label="Tampilkan password" aria-pressed="false"><i data-lucide="eye" class="h-4 w-4"></i></button>
            </div>
        </div>

        <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
            <x-button type="button" variant="secondary" data-modal-close="registration-approve-modal">Batal</x-button>
            <x-button type="submit">
                <i data-lucide="user-check" class="h-4 w-4"></i>
                Setujui & Aktifkan
            </x-button>
        </div>
    </form>
</x-modal>
