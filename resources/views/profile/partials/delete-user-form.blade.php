<section class="space-y-4">
    <header>
        <h2 class="text-lg font-bold text-rose-900 dark:text-rose-200">
            Hapus Akun
        </h2>
        <p class="mt-1 text-sm text-rose-800/80 dark:text-rose-300/80">
            Setelah akun dihapus, seluruh data dan riwayat bimbingan terkait akun ini akan dihapus secara permanen. Pastikan Anda telah menyimpan dokumen penting sebelum melanjutkan.
        </p>
    </header>

    <x-danger-button
        x-data=""
        x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')"
    >Hapus Akun Permanen</x-danger-button>

    <x-modal name="confirm-user-deletion" :show="$errors->userDeletion->isNotEmpty()" focusable>
        <form method="post" action="{{ route('profile.destroy') }}" class="p-6">
            @csrf
            @method('delete')

            <h2 class="text-lg font-bold text-slate-900 dark:text-slate-100">
                Yakin ingin menghapus akun Anda?
            </h2>

            <p class="mt-1.5 text-sm text-slate-600 dark:text-slate-400">
                Tindakan ini tidak dapat dibatalkan. Masukkan password akun Anda untuk mengonfirmasi penghapusan akun secara permanen.
            </p>

            <div class="mt-5">
                <x-input-label for="password" value="{{ __('Password') }}" class="sr-only" />

                <x-text-input
                    id="password"
                    name="password"
                    type="password"
                    class="mt-1 block w-full sm:w-3/4"
                    placeholder="Masukkan password Anda"
                />

                <x-input-error :messages="$errors->userDeletion->get('password')" class="mt-2" />
            </div>

            <div class="mt-6 flex justify-end gap-2">
                <x-secondary-button x-on:click="$dispatch('close')">
                    Batal
                </x-secondary-button>

                <x-danger-button>
                    Hapus Akun
                </x-danger-button>
            </div>
        </form>
    </x-modal>
</section>
