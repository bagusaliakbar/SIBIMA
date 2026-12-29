        {{-- Review Modal --}}
        <div x-show="reviewModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs" role="dialog" aria-modal="true">
            <div @click.away="reviewModalOpen = false" class="w-full max-w-lg max-h-[90vh] overflow-y-auto bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-xl">
                <div class="px-5 py-4 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between sticky top-0 bg-white dark:bg-slate-900 z-10">
                    <div>
                        <h3 class="text-base font-bold text-slate-800 dark:text-slate-100">Catatan &amp; Arahan Dosen PA</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400" x-text="reviewData.studentName + ' (' + reviewData.studentIdentifier + ')'"></p>
                    </div>
                    <button type="button" @click="reviewModalOpen = false" class="w-8 h-8 rounded-lg flex items-center justify-center text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                    </button>
                </div>

                <form :action="reviewAction" method="POST" class="p-5 space-y-4">
                    @csrf
                    <input type="hidden" name="redirect_to" value="students">

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Catatan / Arahan Dosen PA</label>
                        <textarea name="advisor_notes" x-model="reviewData.advisorNotes" rows="4" required placeholder="Berikan arahan mata kuliah atau catatan perwalian untuk mahasiswa..." class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100"></textarea>
                    </div>

                    <div class="pt-3 border-t border-slate-200 dark:border-slate-800 flex items-center justify-end gap-2">
                        <button type="button" @click="reviewModalOpen = false" class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold cursor-pointer">Batal</button>
                        <button type="submit" class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm cursor-pointer">Simpan Catatan</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Per-Semester KRS History Modal --}}
        <div x-show="krsModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs" role="dialog" aria-modal="true">
            <div @click.away="krsModalOpen = false" class="w-full max-w-3xl max-h-[88vh] overflow-y-auto bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-xl">
                <div class="px-5 py-4 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between gap-3 sticky top-0 bg-white dark:bg-slate-900 z-10">
                    <div class="min-w-0">
                        <h3 class="text-base font-bold text-slate-800 dark:text-slate-100">Riwayat KRS per Semester (Neo Feeder)</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 truncate" x-text="krsModalData.studentName + ' (' + krsModalData.studentIdentifier + ')'"></p>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        <button
                            type="button"
                            x-show="krsModalData.syncUrl"
                            @click="syncStudentHistory()"
                            :disabled="krsSyncing"
                            class="h-8 px-3 rounded-lg bg-orange-600 hover:bg-orange-700 disabled:opacity-60 text-white text-xs font-semibold inline-flex items-center gap-1.5 cursor-pointer disabled:cursor-not-allowed"
                        >
                            <svg class="w-3.5 h-3.5" :class="{ 'animate-spin': krsSyncing }" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" /></svg>
                            <span x-text="krsSyncing ? 'Menarik...' : 'Tarik Riwayat Feeder'"></span>
                        </button>
                        <button type="button" @click="krsModalOpen = false" class="w-8 h-8 rounded-lg flex items-center justify-center text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 cursor-pointer">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                        </button>
                    </div>
                </div>

                <div class="p-5 space-y-4">
                    <div x-show="krsFeedback" x-cloak class="p-3 rounded-xl text-xs font-semibold border"
                         :class="krsFeedbackError ? 'bg-rose-50 text-rose-800 border-rose-200 dark:bg-rose-950/40 dark:text-rose-200 dark:border-rose-800/60' : 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-200 dark:border-emerald-800/60'"
                         x-text="krsFeedback"></div>

                    <div x-show="krsLoading" class="py-6 text-center text-xs text-slate-500 dark:text-slate-400">
                        Memuat riwayat KRS mahasiswa...
                    </div>

                    <template x-if="!krsLoading && krsHistory.length > 0">
                        <div class="space-y-4">
                            {{-- Segmented Semester Switcher --}}
                            <div class="p-1 rounded-xl bg-slate-100/80 dark:bg-slate-800/70 border border-slate-200/80 dark:border-slate-700/70 flex items-center gap-1 overflow-x-auto" role="tablist" aria-label="Pilih semester">
                                <template x-for="(sem, idx) in krsHistory" :key="sem.period_id || idx">
                                    <button
                                        type="button"
                                        role="tab"
                                        :aria-selected="selectedKrsIndex === idx"
                                        @click="selectedKrsIndex = idx"
                                        :class="selectedKrsIndex === idx
                                            ? 'bg-orange-600 text-white shadow-xs'
                                            : 'text-slate-600 hover:text-slate-900 hover:bg-white/80 dark:text-slate-300 dark:hover:text-white dark:hover:bg-slate-900/60'"
                                        class="h-8 px-3 rounded-lg text-xs font-semibold whitespace-nowrap shrink-0 cursor-pointer transition-all"
                                        x-text="sem.period_name"
                                    ></button>
                                </template>
                            </div>

                            {{-- Active Semester Summary & Table --}}
                            <template x-if="activeKrsSemester()">
                                <div class="space-y-3.5">
                                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                                        <div class="rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-200/80 dark:border-slate-700/80 px-3.5 py-2.5">
                                            <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">KRS Semester</p>
                                            <p
                                                class="text-base font-bold mt-0.5 tabular-nums"
                                                :class="activeKrsSemester().submitted ? 'text-blue-700 dark:text-blue-400' : 'text-amber-700 dark:text-amber-400'"
                                                x-text="activeKrsSemester().submitted ? (activeKrsSemester().totalSks + ' SKS') : 'Belum KRS'"
                                            ></p>
                                            <p class="text-[11px] text-slate-500 dark:text-slate-400 tabular-nums" x-text="(activeKrsSemester().courseCount || 0) + ' Mata Kuliah'"></p>
                                        </div>

                                        <div class="rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-200/80 dark:border-slate-700/80 px-3.5 py-2.5">
                                            <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">IPS Semester</p>
                                            <p class="text-base font-bold text-orange-600 dark:text-orange-400 mt-0.5 tabular-nums" x-text="activeKrsSemester().ips ?? '-'"></p>
                                            <p class="text-[11px] text-slate-500 dark:text-slate-400">Indeks Prestasi</p>
                                        </div>

                                        <div class="rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-200/80 dark:border-slate-700/80 px-3.5 py-2.5">
                                            <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">IPK Kumulatif</p>
                                            <p class="text-base font-bold text-emerald-600 dark:text-emerald-400 mt-0.5 tabular-nums" x-text="activeKrsSemester().ipk ?? '-'"></p>
                                            <p class="text-[11px] text-slate-500 dark:text-slate-400 tabular-nums" x-text="activeKrsSemester().sksTotal ? ('Total ' + activeKrsSemester().sksTotal + ' SKS') : 'Kumulatif'"></p>
                                        </div>

                                        <div class="rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-200/80 dark:border-slate-700/80 px-3.5 py-2.5">
                                            <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Status / Evaluasi</p>
                                            <p class="text-sm font-bold text-slate-800 dark:text-slate-100 mt-1 truncate" x-text="activeKrsSemester().akmStatus || 'Aktif'"></p>
                                            <template x-if="(activeKrsSemester().failedCourseCount || 0) > 0">
                                                <span class="inline-flex items-center mt-0.5 px-1.5 py-0 rounded-md text-[10px] font-semibold bg-rose-50 text-rose-800 border border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60 tabular-nums" x-text="activeKrsSemester().failedCourseCount + ' MK D/E'"></span>
                                            </template>
                                            <template x-if="!(activeKrsSemester().failedCourseCount || 0)">
                                                <p class="text-[11px] text-emerald-700 dark:text-emerald-400 font-medium">Tidak ada D/E</p>
                                            </template>
                                        </div>
                                    </div>

                                    <template x-if="activeKrsSemester().courses && activeKrsSemester().courses.length > 0">
                                        <div class="rounded-xl border border-slate-200 dark:border-slate-700 overflow-hidden">
                                            <table class="min-w-full divide-y divide-slate-100 dark:divide-slate-800 text-left text-xs">
                                                <thead class="bg-slate-50/70 dark:bg-slate-800/40">
                                                    <tr>
                                                        <th class="px-3.5 py-2.5 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Kode</th>
                                                        <th class="px-3.5 py-2.5 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Mata Kuliah</th>
                                                        <th class="px-3.5 py-2.5 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 text-center">Kelas</th>
                                                        <th class="px-3.5 py-2.5 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 text-center">Nilai</th>
                                                        <th class="px-3.5 py-2.5 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 text-right">SKS</th>
                                                    </tr>
                                                </thead>
                                                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                                    <template x-for="(mk, idx) in activeKrsSemester().courses" :key="idx">
                                                        <tr>
                                                            <td class="px-3.5 py-2.5 font-mono text-slate-600 dark:text-slate-300 whitespace-nowrap" x-text="mk.kode || '-'"></td>
                                                            <td class="px-3.5 py-2.5 text-slate-800 dark:text-slate-100 font-medium" x-text="mk.nama || '-'"></td>
                                                            <td class="px-3.5 py-2.5 text-center text-slate-600 dark:text-slate-300 whitespace-nowrap" x-text="mk.kelas || '-'"></td>
                                                            <td class="px-3.5 py-2.5 text-center whitespace-nowrap">
                                                                <span
                                                                    class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold border"
                                                                    :class="!mk.nilai_huruf
                                                                        ? 'bg-slate-100 text-slate-500 border-slate-200 dark:bg-slate-800 dark:text-slate-400 dark:border-slate-700'
                                                                        : (mk.is_failed
                                                                            ? 'bg-rose-50 text-rose-800 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60'
                                                                            : (String(mk.nilai_huruf).toUpperCase().startsWith('A')
                                                                                ? 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60'
                                                                                : (String(mk.nilai_huruf).toUpperCase().startsWith('B')
                                                                                    ? 'bg-blue-50 text-blue-800 border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60'
                                                                                    : 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60')))"
                                                                    x-text="mk.nilai_huruf || '-'"
                                                                ></span>
                                                            </td>
                                                            <td class="px-3.5 py-2.5 text-right font-semibold text-slate-800 dark:text-slate-100 tabular-nums whitespace-nowrap" x-text="mk.sks ?? 0"></td>
                                                        </tr>
                                                    </template>
                                                </tbody>
                                            </table>
                                        </div>
                                    </template>

                                    <template x-if="!activeKrsSemester().courses || activeKrsSemester().courses.length === 0">
                                        <div class="p-5 rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-200 dark:border-slate-700 text-center text-xs text-slate-500 dark:text-slate-400">
                                            Belum ada daftar mata kuliah KRS tercatat pada semester ini.
                                        </div>
                                    </template>
                                </div>
                            </template>
                        </div>
                    </template>

                    <template x-if="!krsLoading && krsHistory.length === 0">
                        <div class="p-6 rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-200 dark:border-slate-700 text-center space-y-1.5">
                            <p class="text-sm font-bold text-slate-800 dark:text-slate-100">Belum Ada Riwayat KRS Tersimpan</p>
                            <p class="text-xs text-slate-500 dark:text-slate-400" x-show="krsModalData.syncUrl">Klik tombol <strong>Tarik Riwayat Feeder</strong> di kanan atas untuk mengambil seluruh riwayat KRS per semester dari Neo Feeder.</p>
                            <p class="text-xs text-slate-500 dark:text-slate-400" x-show="!krsModalData.syncUrl">Data riwayat KRS mahasiswa ini belum disinkronkan oleh Admin/Kaprodi melalui menu Integrasi Neo Feeder.</p>
                        </div>
                    </template>
                </div>
            </div>
        </div>

        {{-- Live QR & PIN Attendance Modal --}}
        @if(in_array($user->role, ['dosen', 'kaprodi'], true))
            <div x-show="qrModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs" role="dialog" aria-modal="true">
                <div @click.away="closeQrModal()" class="w-full max-w-2xl max-h-[90vh] overflow-y-auto bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-xl">
                    <div class="px-5 py-4 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between sticky top-0 bg-white dark:bg-slate-900 z-10">
                        <div>
                            <h3 class="text-base font-bold text-slate-800 dark:text-slate-100">Sesi Absensi QR &amp; PIN Perwalian</h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400">Tampilkan QR atau PIN ke mahasiswa agar langsung tercatat Hadir dan Sudah Perwalian.</p>
                        </div>
                        <button type="button" @click="closeQrModal()" class="w-8 h-8 rounded-lg flex items-center justify-center text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 cursor-pointer">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                        </button>
                    </div>

                    <div class="p-5 space-y-5">
                        <template x-if="!qrSession.is_active">
                            <div class="space-y-4">
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Durasi Sesi Absensi</label>
                                        <select x-model="qrForm.duration_minutes" class="w-full h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100">
                                            <option value="30">30 Menit</option>
                                            <option value="60">60 Menit (1 Jam)</option>
                                            <option value="120">120 Menit (2 Jam)</option>
                                            <option value="180">180 Menit (3 Jam)</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Catatan Umum Perwalian (Opsional)</label>
                                        <input type="text" x-model="qrForm.default_notes" placeholder="Misal: Arahan KRS & evaluasi studi" class="w-full h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100" />
                                    </div>
                                </div>
                                <div class="flex justify-end">
                                    <button type="button" @click="startQrSession()" :disabled="qrLoading" class="h-10 px-5 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm cursor-pointer disabled:opacity-60">
                                        <span x-text="qrLoading ? 'Membuka Sesi...' : 'Buka Sesi Absensi QR / PIN'"></span>
                                    </button>
                                </div>
                            </div>
                        </template>

                        <template x-if="qrSession.is_active">
                            <div class="space-y-5">
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5 items-center p-4 rounded-2xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-200 dark:border-slate-700">
                                    <div class="flex justify-center">
                                        <template x-if="qrSession.qr_svg_base64">
                                            <img :src="'data:image/svg+xml;base64,' + qrSession.qr_svg_base64" alt="QR Absensi Perwalian" class="w-48 h-48 rounded-xl bg-white p-2.5 border border-slate-200 shadow-xs">
                                        </template>
                                    </div>
                                    <div class="space-y-3 text-center sm:text-left">
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                                            Sesi Aktif
                                        </span>
                                        <div>
                                            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">PIN Absensi Mahasiswa</p>
                                            <p class="text-3xl font-black font-mono tracking-widest text-orange-600 dark:text-orange-400 mt-1" x-text="qrSession.pin_code"></p>
                                        </div>
                                        <p class="text-xs text-slate-500 dark:text-slate-400">
                                            Berlaku hingga: <strong class="text-slate-700 dark:text-slate-200" x-text="qrSession.expires_at_label"></strong>
                                        </p>
                                        <button type="button" @click="closeQrSession()" class="h-9 px-3.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-800 border border-rose-200 dark:bg-rose-950/40 dark:hover:bg-rose-900/50 dark:text-rose-300 dark:border-rose-800/60 text-xs font-semibold cursor-pointer">
                                            Tutup Sesi Absensi
                                        </button>
                                    </div>
                                </div>

                                <div class="space-y-2">
                                    <div class="flex items-center justify-between">
                                        <h4 class="text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300">
                                            Mahasiswa Hadir (<span x-text="qrSession.checked_in_count"></span>)
                                        </h4>
                                        <span class="text-[11px] text-slate-400">Diperbarui otomatis setiap 5 detik</span>
                                    </div>
                                    <div class="max-h-48 overflow-y-auto rounded-xl border border-slate-200 dark:border-slate-800 divide-y divide-slate-100 dark:divide-slate-800">
                                        <template x-for="att in qrSession.attendees" :key="att.id">
                                            <div class="px-3.5 py-2 flex items-center justify-between text-xs">
                                                <div>
                                                    <span class="font-bold text-slate-800 dark:text-slate-100" x-text="att.name"></span>
                                                    <span class="ml-1.5 font-mono text-[11px] text-slate-500 dark:text-slate-400" x-text="att.identifier"></span>
                                                </div>
                                                <span class="text-[11px] font-semibold text-emerald-700 dark:text-emerald-400" x-text="att.method + ' · ' + att.checked_in_at"></span>
                                            </div>
                                        </template>
                                        <div x-show="qrSession.attendees.length === 0" class="px-4 py-6 text-center text-xs text-slate-500 dark:text-slate-400">
                                            Menunggu mahasiswa melakukan scan QR atau input PIN...
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </div>
        @endif
