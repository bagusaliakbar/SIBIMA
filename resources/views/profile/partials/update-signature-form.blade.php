<section>
    <header class="pb-4 border-b border-slate-100 dark:border-slate-800">
        <h2 class="text-lg font-bold text-slate-900 dark:text-slate-100">
            Tanda Tangan Digital
        </h2>
        <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">
            Unggah gambar tanda tangan Anda untuk digunakan pada logbook dan pengesahan dokumen revisi.
        </p>
    </header>

    <form method="post" action="{{ route('profile.signature.update') }}" enctype="multipart/form-data" class="mt-6 space-y-6">
        @csrf

        <div class="flex flex-col sm:flex-row items-start gap-5">
            <div class="shrink-0 w-full sm:w-auto">
                @if($user->signature)
                    @if($user->decrypted_signature)
                        <div class="p-3 bg-white rounded-xl border border-slate-200 dark:border-slate-700 shadow-xs inline-flex items-center justify-center">
                            <img src="{{ $user->decrypted_signature }}" alt="Tanda Tangan" class="h-24 w-auto object-contain">
                        </div>
                    @else
                        <div class="w-full sm:w-48 p-3 bg-rose-50 text-rose-700 dark:bg-rose-950/40 dark:text-rose-300 text-xs text-center rounded-xl border border-rose-200 dark:border-rose-800/60 flex items-center justify-center min-h-[6rem]">
                            File tanda tangan tidak ditemukan di server. Silakan unggah ulang.
                        </div>
                    @endif
                @else
                    <div class="h-24 w-full sm:w-48 bg-slate-50 dark:bg-slate-800/50 border-2 border-dashed border-slate-300 dark:border-slate-700 rounded-xl flex items-center justify-center text-slate-500 dark:text-slate-400 text-xs font-medium">
                        Belum ada tanda tangan
                    </div>
                @endif
            </div>

            <div class="flex-1 w-full space-y-4">
                <div>
                    <x-input-label for="signature" :value="__('Pilih Gambar Tanda Tangan')" />
                    <input id="signature" name="signature" type="file"
                           class="mt-1.5 block w-full text-sm text-slate-600 dark:text-slate-300 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-orange-50 dark:file:bg-orange-950/50 file:text-orange-700 dark:file:text-orange-400 hover:file:bg-orange-100 border border-slate-200 dark:border-slate-700 rounded-xl p-1.5 bg-white dark:bg-slate-900"
                           required />
                    <x-input-error class="mt-1.5" :messages="$errors->get('signature')" />
                    <p class="mt-1.5 text-[11px] text-slate-500 dark:text-slate-400">Disarankan gambar PNG berlatar transparan dengan ukuran proporsional (mis. 400x200 px).</p>
                </div>

                <div class="flex items-center gap-4">
                    <x-primary-button>{{ __('Simpan Tanda Tangan') }}</x-primary-button>

                    @if (session('status') === 'signature-updated')
                        <p
                            x-data="{ show: true }"
                            x-show="show"
                            x-transition
                            x-init="setTimeout(() => show = false, 2500)"
                            class="text-xs font-semibold text-emerald-700 dark:text-emerald-400"
                        >Tanda tangan tersimpan.</p>
                    @endif
                </div>
            </div>
        </div>

        @if($user->signature_token)
            <div class="p-4 bg-slate-50 dark:bg-slate-800/40 rounded-xl border border-slate-200 dark:border-slate-700/80 flex items-center gap-4">
                <div class="p-2 bg-white rounded-xl border border-slate-200 shrink-0">
                    {!! \SimpleSoftwareIO\QrCode\Facades\QrCode::size(76)->generate(url('/verify-signature/' . $user->signature_token)) !!}
                </div>
                <div class="min-w-0">
                    <h4 class="text-xs font-bold text-slate-800 dark:text-slate-200 uppercase tracking-wider">Verifikasi QR Code</h4>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1 leading-relaxed">
                        QR Code ini otomatis tersemat pada dokumen resmi SIBIMA untuk memverifikasi keaslian tanda tangan digital Anda.
                    </p>
                </div>
            </div>
        @endif
    </form>
</section>
