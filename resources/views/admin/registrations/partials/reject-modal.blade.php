<x-modal id="registration-reject-modal" title="Tolak Pendaftaran" size="max-w-lg">
    <form method="POST" class="space-y-5" data-registration-reject-form>
        @csrf
        @method('PUT')

        <div class="rounded-2xl border border-red-100 bg-red-50 p-4">
            <p class="text-sm font-black text-red-950">Tolak pendaftaran <span data-registration-reject-name>-</span>?</p>
            <p class="mt-1 text-xs font-semibold leading-5 text-red-800">Data intake tetap tersimpan sebagai audit dan tidak membuat akun User.</p>
        </div>

        <div>
            <x-label for="registration-decision-notes" value="Catatan Keputusan" />
            <textarea id="registration-decision-notes" name="decision_notes" rows="4" maxlength="1000" class="mt-2 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20" placeholder="Opsional"></textarea>
        </div>

        <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
            <x-button type="button" variant="secondary" data-modal-close="registration-reject-modal">Batal</x-button>
            <x-button type="submit" variant="danger">
                <i data-lucide="user-x" class="h-4 w-4"></i>
                Tolak Pendaftaran
            </x-button>
        </div>
    </form>
</x-modal>
