<section class="p-6 sm:p-8 grid grid-cols-1 md:grid-cols-12 gap-5 md:gap-8 items-start">
    <div class="md:col-span-4">
        <h3 class="text-sm font-semibold text-rose-700 dark:text-rose-400">
            Hapus Akun
        </h3>
        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400 leading-relaxed">
            Penghapusan akun bersifat permanen dan akan menghapus seluruh data terkait dari SIBIMA.
        </p>
    </div>

    <div class="md:col-span-8">
        @if(!empty($deletionBlockReason))
            <div class="p-4 rounded-xl bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800/60 flex items-start gap-3">
                <svg class="w-4 h-4 text-amber-600 dark:text-amber-400 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" />
                </svg>
                <p class="text-xs text-amber-800 dark:text-amber-200 leading-relaxed">
                    {{ $deletionBlockReason }}
                </p>
            </div>
        @else
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <p class="text-xs text-slate-600 dark:text-slate-400 leading-relaxed">
                    Pastikan Anda telah mencadangkan dokumen penting sebelum menghapus akun ini secara permanen.
                </p>

                <button type="button"
                        x-data=""
                        x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')"
                        class="h-9 px-4 rounded-xl bg-white hover:bg-rose-50 text-rose-700 border border-rose-200 hover:border-rose-300 dark:bg-slate-900 dark:hover:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/70 text-xs font-semibold transition-colors shrink-0 cursor-pointer">
                    Hapus Akun Permanen
                </button>
            </div>
        @endif
    </div>

    @if(empty($deletionBlockReason))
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
                <label for="delete_account_password" class="sr-only">Password</label>
                <input id="delete_account_password"
                       name="password"
                       type="password"
                       placeholder="Masukkan password Anda"
                       class="w-full sm:w-3/4 h-10 px-3.5 rounded-xl bg-slate-50/70 dark:bg-slate-950/60 border border-slate-200 dark:border-slate-700/80 text-sm text-slate-900 dark:text-slate-100 placeholder-slate-400 focus:bg-white dark:focus:bg-slate-900 focus:border-rose-500 focus:ring-4 focus:ring-rose-500/10 focus:outline-none transition-all">
                <x-input-error :messages="$errors->userDeletion->get('password')" class="mt-2" />
            </div>

            <div class="mt-6 flex justify-end gap-2">
                <button type="button"
                        x-on:click="$dispatch('close')"
                        class="h-9 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 dark:text-slate-200 dark:border-slate-700 text-xs font-semibold transition-colors cursor-pointer">
                    Batal
                </button>

                <button type="submit"
                        class="h-9 px-4 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold shadow-sm transition-colors cursor-pointer">
                    Hapus Akun
                </button>
            </div>
        </form>
    </x-modal>
    @endif
</section>
