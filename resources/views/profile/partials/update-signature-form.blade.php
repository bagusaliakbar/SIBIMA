<section>
    <form method="post" action="{{ route('profile.signature.update') }}" enctype="multipart/form-data">
        @csrf

        <div class="p-6 sm:p-8 grid grid-cols-1 md:grid-cols-12 gap-5 md:gap-8 items-start">
            <div class="md:col-span-4">
                <h3 class="text-sm font-semibold text-slate-900 dark:text-slate-100">
                    Tanda Tangan Digital
                </h3>
                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400 leading-relaxed">
                    Digunakan untuk pengesahan logbook bimbingan, lembar revisi, dan verifikasi QR Code dokumen resmi.
                </p>
            </div>

            <div class="md:col-span-8 space-y-5">
                <div class="flex flex-col sm:flex-row sm:items-center gap-4">
                    <div class="shrink-0">
                        @if($user->signature)
                            @if($user->decrypted_signature)
                                <div class="p-3 bg-white rounded-xl border border-slate-200 dark:border-slate-700 shadow-2xs inline-flex items-center justify-center">
                                    <img src="{{ $user->decrypted_signature }}" alt="Tanda Tangan" class="h-20 w-auto object-contain">
                                </div>
                            @else
                                <div class="w-48 p-3 bg-rose-50 text-rose-700 dark:bg-rose-950/40 dark:text-rose-300 text-xs text-center rounded-xl border border-rose-200 dark:border-rose-800/60 flex items-center justify-center min-h-[5rem]">
                                    File tanda tangan tidak ditemukan. Silakan unggah ulang.
                                </div>
                            @endif
                        @else
                            <div class="h-20 w-44 bg-slate-50 dark:bg-slate-800/50 border border-dashed border-slate-300 dark:border-slate-700 rounded-xl flex items-center justify-center text-slate-500 dark:text-slate-400 text-xs">
                                Belum ada tanda tangan
                            </div>
                        @endif
                    </div>

                    <div class="flex-1 min-w-0 space-y-1.5">
                        <label for="signature" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">
                            Pilih Gambar Tanda Tangan
                        </label>
                        <input id="signature" name="signature" type="file" required
                               class="block w-full text-xs text-slate-600 dark:text-slate-300 file:mr-3 file:py-2 file:px-3.5 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-orange-50 dark:file:bg-orange-950/50 file:text-orange-700 dark:file:text-orange-400 hover:file:bg-orange-100 border border-slate-200 dark:border-slate-700 rounded-xl p-1.5 bg-slate-50/70 dark:bg-slate-950/60">
                        <x-input-error class="mt-1" :messages="$errors->get('signature')" />
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">
                            Disarankan PNG berlatar transparan (sekitar 400&times;200 px).
                        </p>
                    </div>
                </div>

                @if($user->signature_token)
                    <div class="p-4 bg-slate-50/70 dark:bg-slate-800/40 rounded-xl border border-slate-200/80 dark:border-slate-700/80 flex items-center gap-4">
                        <div class="p-2 bg-white rounded-xl border border-slate-200 shrink-0">
                            {!! \SimpleSoftwareIO\QrCode\Facades\QrCode::size(72)->generate(url('/verify-signature/' . $user->signature_token)) !!}
                        </div>
                        <div class="min-w-0">
                            <h4 class="text-xs font-semibold text-slate-800 dark:text-slate-200">
                                QR Code Verifikasi Dokumen
                            </h4>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5 leading-relaxed">
                                Otomatis tersemat pada dokumen cetak SIBIMA untuk memvalidasi keaslian tanda tangan Anda.
                            </p>
                        </div>
                    </div>
                @endif
            </div>
        </div>

        <div class="px-6 sm:px-8 py-4 bg-slate-50/70 dark:bg-slate-950/40 border-t border-slate-100 dark:border-slate-800 flex items-center justify-between gap-4">
            <div class="min-h-[1.25rem]">
                @if (session('status') === 'signature-updated')
                    <p x-data="{ show: true }"
                       x-show="show"
                       x-transition
                       x-init="setTimeout(() => show = false, 2500)"
                       class="text-xs font-semibold text-emerald-700 dark:text-emerald-400">
                        Tanda tangan digital tersimpan.
                    </p>
                @endif
            </div>

            <button type="submit"
                    class="h-10 px-5 rounded-xl bg-orange-600 hover:bg-orange-700 dark:bg-orange-600 dark:hover:bg-orange-500 text-white text-sm font-semibold shadow-sm transition-colors cursor-pointer">
                Simpan Tanda Tangan
            </button>
        </div>
    </form>
</section>
