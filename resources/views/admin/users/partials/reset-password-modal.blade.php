<x-modal id="user-reset-password-modal" title="Reset Password">
    <form id="user-reset-password-form" method="POST" class="space-y-5" data-user-reset-password-form>
        @csrf
        @method('PUT')

        <div>
            <x-label for="reset-user-password" value="Password Baru" required />
            <x-input id="reset-user-password" class="mt-2" type="password" name="password" required minlength="8" autocomplete="new-password" />
        </div>

        <div>
            <x-label for="reset-user-password-confirmation" value="Konfirmasi Password Baru" required />
            <x-input id="reset-user-password-confirmation" class="mt-2" type="password" name="password_confirmation" required minlength="8" autocomplete="new-password" />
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
