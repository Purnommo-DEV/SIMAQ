<x-modal id="user-reset-password-modal" title="Reset Password">
    <form id="user-reset-password-form" method="POST" class="space-y-5" data-user-reset-password-form>
        @csrf
        @method('PUT')

        <div>
            <x-label for="reset-user-password" value="Password Baru" required />
            <div class="relative mt-2">
                <x-input id="reset-user-password" class="pr-12" type="password" name="password" required minlength="8" autocomplete="new-password" />
                <button type="button" data-password-toggle="reset-user-password" class="absolute inset-y-0 right-0 inline-flex min-h-11 w-11 items-center justify-center text-slate-500 hover:text-slate-700 focus:outline-none focus:ring-2 focus:ring-inset focus:ring-emerald-600" aria-label="Tampilkan password" aria-pressed="false"><i data-lucide="eye" class="h-4 w-4"></i></button>
            </div>
        </div>

        <div>
            <x-label for="reset-user-password-confirmation" value="Konfirmasi Password Baru" required />
            <div class="relative mt-2">
                <x-input id="reset-user-password-confirmation" class="pr-12" type="password" name="password_confirmation" required minlength="8" autocomplete="new-password" />
                <button type="button" data-password-toggle="reset-user-password-confirmation" class="absolute inset-y-0 right-0 inline-flex min-h-11 w-11 items-center justify-center text-slate-500 hover:text-slate-700 focus:outline-none focus:ring-2 focus:ring-inset focus:ring-emerald-600" aria-label="Tampilkan password" aria-pressed="false"><i data-lucide="eye" class="h-4 w-4"></i></button>
            </div>
        </div>

        <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            <x-button type="button" variant="secondary" data-modal-close="user-reset-password-modal">Batal</x-button>
            <x-button type="submit">
                <i data-lucide="key-round" class="h-4 w-4"></i>
                Reset Password
            </x-button>
        </div>
    </form>
</x-modal>
