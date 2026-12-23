        @if($isManager)
            {{-- Create / Edit Advisor Schedule Slot Modal --}}
            <div x-show="slotModalOpen" x-cloak @click.self="slotModalOpen = false" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs" role="dialog" aria-modal="true">
                <div class="w-full max-w-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-xl overflow-hidden">
                    <div class="px-5 py-4 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between">
                        <div>
                            <h3 class="text-base font-bold text-slate-800 dark:text-slate-100" x-text="slotEditing ? 'Edit Jadwal Dosen Wali' : 'Tambah Jadwal Dosen Wali'"></h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400">Jadwal akan langsung tampil pada menu Jadwal Perwalian mahasiswa &amp; dosen terkait.</p>
                        </div>
                        <button type="button" @click="slotModalOpen = false" class="w-8 h-8 rounded-lg flex items-center justify-center text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 cursor-pointer">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                        </button>
                    </div>

                    <form :action="slotAction" method="POST" class="p-5 space-y-4">
                        @csrf
                        <template x-if="slotEditing">
                            <input type="hidden" name="_method" value="PUT">
                        </template>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Periode Akademik</label>
                                <select name="academic_period_id" x-model="slotForm.academic_period_id" required class="w-full h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100">
                                    @foreach($periods as $p)
                                        <option value="{{ $p->id }}">{{ $p->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Dosen Wali (PA)</label>
                                <select name="advisor_id" x-model="slotForm.advisor_id" required class="w-full h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100">
                                    <option value="">-- Pilih Dosen Wali --</option>
                                    @foreach($advisors as $adv)
                                        <option value="{{ $adv->id }}">{{ $adv->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Tanggal (Hari Otomatis)</label>
                                <x-date-picker name="schedule_date" x-model="slotForm.schedule_date" required placeholder="Pilih tanggal..." />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Jam Mulai</label>
                                <input type="time" name="start_time" x-model="slotForm.start_time" required class="w-full h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100" />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Jam Selesai</label>
                                <input type="time" name="end_time" x-model="slotForm.end_time" class="w-full h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100" />
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Jenis Kelas</label>
                                <select name="class_type" x-model="slotForm.class_type" required class="w-full h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100">
                                    @foreach(\App\Models\AdvisingSchedule::CLASS_TYPES as $val => $label)
                                        <option value="{{ $val }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Pelaksanaan</label>
                                <select name="delivery_mode" x-model="slotForm.delivery_mode" required class="w-full h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100">
                                    @foreach(\App\Models\AdvisingSchedule::DELIVERY_MODES as $val => $label)
                                        <option value="{{ $val }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1" x-text="slotForm.delivery_mode === 'online' ? 'Link Meeting (Zoom / Google Meet)' : 'Ruangan / Lokasi Pertemuan'"></label>
                            <input type="text" name="location_or_link" x-model="slotForm.location_or_link" :placeholder="slotForm.delivery_mode === 'online' ? 'https://meet.google.com/...' : 'Ruang Dosen Fasilkom Lt. 2'" class="w-full h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100" />
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Catatan Tambahan (Opsional)</label>
                            <textarea name="notes" x-model="slotForm.notes" rows="2" placeholder="Misal: Mahasiswa harap membawa draft rencana KRS." class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100"></textarea>
                        </div>

                        <div class="pt-3 border-t border-slate-200 dark:border-slate-800 flex items-center justify-end gap-2">
                            <button type="button" @click="slotModalOpen = false" class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold cursor-pointer">Batal</button>
                            <button type="submit" class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm cursor-pointer">Simpan Jadwal</button>
                        </div>
                    </form>
                </div>
            </div>

            {{-- Edit Modal for Period Window --}}
            <div x-show="editModalOpen" x-cloak @click.self="editModalOpen = false" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs" role="dialog" aria-modal="true">
                <div class="w-full max-w-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-xl overflow-hidden">
                    <div class="px-5 py-4 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between">
                        <div>
                            <h3 class="text-base font-bold text-slate-800 dark:text-slate-100">Atur Rentang Periode Perwalian</h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400" x-text="modalPeriod.name"></p>
                        </div>
                        <button type="button" @click="editModalOpen = false" class="w-8 h-8 rounded-lg flex items-center justify-center text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 cursor-pointer">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                        </button>
                    </div>

                    <form action="{{ route('perwalian.schedule.update') }}" method="POST" class="p-5 space-y-4">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="academic_period_id" :value="modalPeriod.id">

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Tanggal Mulai Perwalian</label>
                                <x-date-picker name="advising_start_date" x-model="modalPeriod.start_date" placeholder="Pilih tanggal mulai..." />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Batas Akhir Perwalian</label>
                                <x-date-picker name="advising_end_date" x-model="modalPeriod.end_date" placeholder="Pilih batas akhir..." />
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Catatan / Pengumuman Jadwal</label>
                            <textarea name="advising_notes" x-model="modalPeriod.notes" rows="2" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100"></textarea>
                        </div>

                        <div class="pt-3 border-t border-slate-200 dark:border-slate-800 flex items-center justify-end gap-2">
                            <button type="button" @click="editModalOpen = false" class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold cursor-pointer">Batal</button>
                            <button type="submit" class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm cursor-pointer">Simpan Jadwal</button>
                        </div>
                    </form>
                </div>
            </div>
        @endif

        {{-- Isi Catatan Perwalian Modal (Dosen PA & Manager) --}}
        @if($isManager || $user->role === 'dosen')
            <div x-show="noteModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs" role="dialog" aria-modal="true">
                <div @click.away="noteModalOpen = false" class="w-full max-w-2xl max-h-[90vh] flex flex-col bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-xl overflow-hidden">
                    <div class="px-5 py-4 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between shrink-0">
                        <div>
                            <h3 class="text-base font-bold text-slate-800 dark:text-slate-100">Isi Catatan Perwalian</h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400" x-text="noteSlot.advisor_name + ' · ' + noteSlot.date_label + ' (' + noteSlot.time_range + ')'"></p>
                        </div>
                        <button type="button" @click="noteModalOpen = false" class="w-8 h-8 rounded-lg flex items-center justify-center text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 cursor-pointer">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                        </button>
                    </div>

                    {{-- Step 1: Searchable Student List with Direct Action Buttons --}}
                    <div x-show="!selectedNoteStudent" class="p-5 space-y-4 overflow-y-auto">
                        <div class="relative">
                            <svg class="w-4 h-4 text-slate-400 pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
                            <input
                                type="text"
                                x-model="noteStudentSearch"
                                placeholder="Cari nama atau NPM mahasiswa bimbingan..."
                                class="w-full h-10 pl-10 pr-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs text-slate-800 dark:text-slate-100 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20"
                            />
                        </div>

                        <div class="rounded-xl border border-slate-200 dark:border-slate-800 divide-y divide-slate-100 dark:divide-slate-800 max-h-96 overflow-y-auto">
                            <template x-if="filteredAdvisees().length === 0">
                                <div class="p-6 text-center text-xs text-slate-500 dark:text-slate-400">
                                    Tidak ada mahasiswa bimbingan yang cocok pada Dosen PA ini.
                                </div>
                            </template>
                            <template x-for="st in filteredAdvisees()" :key="st.id">
                                <div class="px-4 py-3 flex items-center justify-between gap-3 hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <p class="text-xs font-bold text-slate-800 dark:text-slate-100 truncate" x-text="st.name"></p>
                                            <span
                                                class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold border"
                                                :class="st.has_mandatory
                                                    ? 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60'
                                                    : 'bg-slate-100 text-slate-700 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700'"
                                                x-text="st.has_mandatory ? 'Sudah Perwalian' : 'Belum Perwalian'"
                                            ></span>
                                        </div>
                                        <p class="text-[11px] text-slate-500 dark:text-slate-400 font-mono mt-0.5" x-text="st.identifier + ' · Angkatan ' + st.entry_year"></p>
                                    </div>
                                    <button
                                        type="button"
                                        @click="selectNoteStudent(st)"
                                        :class="st.has_mandatory
                                            ? 'bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700'
                                            : 'bg-orange-600 hover:bg-orange-700 text-white shadow-xs'"
                                        class="h-8 px-3 rounded-lg text-xs font-semibold inline-flex items-center gap-1.5 shrink-0 cursor-pointer transition-colors"
                                        x-text="st.has_mandatory ? 'Edit Catatan' : 'Isi Catatan'"
                                    ></button>
                                </div>
                            </template>
                        </div>
                    </div>

                    {{-- Step 2: Fill Note Form for Selected Student --}}
                    <form x-show="selectedNoteStudent" x-cloak :action="noteAction" method="POST" class="p-5 space-y-4 overflow-y-auto">
                        @csrf
                        <input type="hidden" name="student_id" :value="noteForm.student_id">

                        <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-xs font-bold text-slate-800 dark:text-slate-100 truncate" x-text="selectedNoteStudent ? selectedNoteStudent.name : ''"></p>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400 font-mono" x-text="selectedNoteStudent ? (selectedNoteStudent.identifier + ' · Angkatan ' + selectedNoteStudent.entry_year) : ''"></p>
                            </div>
                            <button
                                type="button"
                                @click="selectedNoteStudent = null"
                                class="h-8 px-3 rounded-lg bg-white hover:bg-slate-100 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold shrink-0 cursor-pointer"
                            >
                                Ganti Mahasiswa
                            </button>
                        </div>

                        <div class="p-3 rounded-xl bg-blue-50/70 dark:bg-blue-950/30 border border-blue-200 dark:border-blue-800/60 text-xs text-blue-800 dark:text-blue-200">
                            Catatan yang disimpan di sini akan langsung masuk ke dalam <strong>Kartu Kendali Perwalian (PDF)</strong> mahasiswa.
                        </div>

                        <input type="hidden" name="session_type" value="{{ \App\Models\AdvisingSession::TYPE_MANDATORY }}">

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Catatan Perwalian</label>
                            <textarea name="advisor_notes" x-model="noteForm.advisor_notes" rows="4" required placeholder="Tuliskan hasil evaluasi studi, arahan KRS, atau catatan penting untuk mahasiswa..." class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100"></textarea>
                        </div>

                        <div class="pt-3 border-t border-slate-200 dark:border-slate-800 flex items-center justify-end gap-2">
                            <button type="button" @click="noteModalOpen = false" class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold cursor-pointer">Batal</button>
                            <button type="submit" :disabled="!noteForm.student_id" class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 disabled:opacity-50 text-white text-xs font-semibold shadow-sm cursor-pointer disabled:cursor-not-allowed">Simpan ke Kartu Perwalian</button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
