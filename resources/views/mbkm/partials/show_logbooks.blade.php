        {{-- Tab 2: Logbooks --}}
        <section x-show="tab === 'logbooks'" x-cloak class="space-y-6">
            @if($user->role === 'mahasiswa' && in_array($registration->status, [\App\Models\MbkmRegistration::STATUS_APPROVED, \App\Models\MbkmRegistration::STATUS_COMPLETED], true))
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-6 shadow-sm"
                     x-data="{
                        startTime: '08:00',
                        endTime: '16:00',
                        duration: '8.00',
                        calcDuration() {
                            if (!this.startTime || !this.endTime) { this.duration = ''; return; }
                            const [sh, sm] = this.startTime.split(':').map(Number);
                            const [eh, em] = this.endTime.split(':').map(Number);
                            const diff = (eh * 60 + em) - (sh * 60 + sm);
                            this.duration = diff > 0 ? (diff / 60).toFixed(2) : '0.00';
                        }
                     }">
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                        <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100">Tambah Catatan Logbook Kegiatan</h2>
                        <span class="text-[11px] text-slate-500 dark:text-slate-400">Durasi jam terhitung otomatis dari Jam Mulai &amp; Jam Selesai.</span>
                    </div>
                    @php
                        $hasTodayAttendance = $registration->attendances->contains(function ($att) {
                            return $att->attendance_date && $att->attendance_date->isToday()
                                && in_array($att->status, [\App\Models\MbkmAttendance::STATUS_PRESENT, \App\Models\MbkmAttendance::STATUS_WFH], true);
                        });
                        $hasTodayLogbook = $registration->logbooks->contains(function ($lb) {
                            return $lb->log_date && $lb->log_date->isToday();
                        });
                    @endphp
                    @if(! $hasTodayAttendance)
                        <div class="mb-4 p-3.5 rounded-xl bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60 flex flex-wrap items-center justify-between gap-3 text-xs">
                            <div class="flex items-start gap-2.5">
                                <svg class="w-4 h-4 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86l-7.5 13A1 1 0 003.65 18.5h16.7a1 1 0 00.86-1.5l-7.5-13a1 1 0 00-1.72 0z" /></svg>
                                <span>Untuk mengisi logbook <strong>hari ini</strong>, Anda wajib melakukan <strong>{{ $registration->usesGeofenceAttendance() ? 'Absen Masuk' : 'Mulai Sesi Kegiatan' }}</strong> terlebih dahulu. Pengisian logbook untuk tanggal lampau tetap dapat dilakukan.</span>
                            </div>
                            <a href="{{ route('mbkm.index') }}" class="h-8 px-3 rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-[11px] font-semibold inline-flex items-center shrink-0">
                                Isi Absensi Sekarang
                            </a>
                        </div>
                    @elseif($hasTodayLogbook)
                        <div class="mb-4 p-3.5 rounded-xl bg-blue-50 text-blue-800 border border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60 flex items-start gap-2.5 text-xs">
                            <svg class="w-4 h-4 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                            <span>Logbook untuk <strong>hari ini</strong> sudah tercatat (maksimal 1 entri per tanggal). Anda masih dapat mengisi tanggal lampau yang belum memiliki logbook.</span>
                        </div>
                    @endif
                    <form action="{{ route('mbkm.logbooks.store', $registration) }}" method="POST" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
                        @csrf
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Tanggal <span class="text-rose-600">*</span></label>
                            <x-date-picker name="log_date" :value="old('log_date', now()->toDateString())" required />
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Jam Mulai <span class="text-rose-600">*</span></label>
                            <input type="time" name="start_time" x-model="startTime" @input="calcDuration()" @change="calcDuration()" required class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Jam Selesai <span class="text-rose-600">*</span></label>
                            <input type="time" name="end_time" x-model="endTime" @input="calcDuration()" @change="calcDuration()" required class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Durasi Jam (Otomatis)</label>
                            <input type="number" name="hours" x-model="duration" step="0.01" min="0.25" max="24" readonly class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/60 text-xs font-bold text-slate-800 dark:text-slate-100 px-3 tabular-nums">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Minggu Ke- (Opsional)</label>
                            <input type="number" name="week_number" min="1" max="52" placeholder="Otomatis" class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3">
                        </div>
                        <div class="sm:col-span-2 lg:col-span-5">
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Penjelasan Kegiatan <span class="text-rose-600">*</span></label>
                            <textarea name="activity_summary" rows="2" required placeholder="Jelaskan aktivitas dan progres pekerjaan..." class="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 p-3">{{ old('activity_summary') }}</textarea>
                        </div>
                        <div class="sm:col-span-2 lg:col-span-4">
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Link Bukti / Output Google Drive (Opsional)</label>
                            <input type="url" name="attachment_url" value="{{ old('attachment_url') }}" placeholder="https://drive.google.com/..." class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3.5">
                        </div>
                        <div class="flex items-end justify-end">
                            <button type="submit" class="h-10 px-5 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm cursor-pointer">
                                Simpan Logbook
                            </button>
                        </div>
                    </form>
                </div>
            @endif

            @php
                $approvedLogbookIds = $isManager
                    ? $registration->logbooks
                        ->filter(fn ($l) => $l->status === 'approved' || $l->supervisor1_status === 'approved' || $l->supervisor2_status === 'approved')
                        ->pluck('id')
                        ->map(fn ($id) => (string) $id)
                        ->values()
                        ->all()
                    : [];
            @endphp
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden"
                 x-data="{
                     selectedLogbooks: [],
                     approvedIds: @js($approvedLogbookIds),
                     toggleAll(checked) {
                         this.selectedLogbooks = checked ? [...this.approvedIds] : [];
                     }
                 }">
                <div class="px-5 py-4 sm:px-6 border-b border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100">Riwayat Catatan Logbook</h3>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">Total {{ $registration->logbooks->count() }} entri &middot; {{ number_format($totalLogbookHours, 2) }} jam</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        @if($isManager)
                            <button type="button" @click="importLogbookModalOpen = true"
                                    class="h-9 px-3.5 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm inline-flex items-center gap-1.5 transition-colors cursor-pointer">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" /></svg>
                                <span>Import Excel / Word</span>
                            </button>
                            @if($registration->logbooks->isNotEmpty())
                                <form action="{{ route('mbkm.logbooks.clear', $registration) }}" method="POST"
                                      data-confirm="Hapus seluruh {{ $registration->logbooks->count() }} entri logbook mahasiswa ini? Tindakan ini tidak dapat dibatalkan."
                                      data-confirm-title="Hapus Seluruh Logbook"
                                      data-confirm-type="danger"
                                      data-confirm-button="Ya, Hapus Semua">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            class="h-9 px-3.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 dark:bg-rose-950/40 dark:hover:bg-rose-900/50 dark:text-rose-300 dark:border-rose-800/60 text-xs font-semibold inline-flex items-center gap-1.5 transition-colors cursor-pointer">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                                        <span>Hapus Semua</span>
                                    </button>
                                </form>
                            @endif
                        @endif
                        <a href="{{ route('mbkm.registrations.logbook-pdf', $registration) }}" target="_blank"
                           class="h-9 px-3.5 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-1.5 transition-colors">
                            <svg class="w-4 h-4 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" /></svg>
                            <span>Cetak Logbook (PDF)</span>
                        </a>
                    </div>
                </div>
                @if($isManager && count($approvedLogbookIds) > 0)
                    <div class="px-5 py-2.5 sm:px-6 bg-slate-50/70 dark:bg-slate-800/40 border-b border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-3">
                        <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700 dark:text-slate-200 cursor-pointer">
                            <input type="checkbox"
                                   :checked="selectedLogbooks.length > 0 && selectedLogbooks.length === approvedIds.length"
                                   @change="toggleAll($event.target.checked)"
                                   class="rounded border-slate-300 text-orange-600 focus:ring-orange-500">
                            <span>Pilih Semua yang Disetujui ({{ count($approvedLogbookIds) }})</span>
                        </label>
                        <form x-show="selectedLogbooks.length > 0" x-cloak
                              action="{{ route('mbkm.logbooks.bulk-unapprove') }}" method="POST"
                              data-confirm="Batalkan persetujuan untuk logbook yang dipilih agar mahasiswa dapat mengedit kembali?"
                              data-confirm-title="Batalkan Persetujuan Logbook"
                              data-confirm-type="warning"
                              data-confirm-button="Ya, Batalkan"
                              class="inline-flex items-center gap-2">
                            @csrf
                            <input type="hidden" name="validator_slot" value="both">
                            <template x-for="id in selectedLogbooks" :key="id">
                                <input type="hidden" name="logbook_ids[]" :value="id">
                            </template>
                            <button type="submit"
                                    class="h-8 px-3 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 dark:bg-amber-950/40 dark:hover:bg-amber-900/50 dark:text-amber-300 dark:border-amber-800/60 text-xs font-semibold inline-flex items-center gap-1.5 cursor-pointer transition">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6" /></svg>
                                <span>Batalkan Persetujuan (<span x-text="selectedLogbooks.length"></span>)</span>
                            </button>
                        </form>
                    </div>
                @endif
                <div class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse($registration->logbooks as $log)
                        @php
                            $canStudentEditLogbook = $user->role === 'mahasiswa'
                                && (int) $log->student_id === (int) $user->id
                                && $log->status !== \App\Models\MbkmLogbook::STATUS_APPROVED;
                        @endphp
                        <div class="px-5 py-4 sm:px-6 space-y-2.5 hover:bg-slate-50/40 dark:hover:bg-slate-800/20 transition-colors"
                             x-data="{
                                 editing: false,
                                 startTime: @js($log->start_time ?? '08:00'),
                                 endTime: @js($log->end_time ?? '16:00'),
                                 duration: @js(number_format((float) $log->hours, 2, '.', '')),
                                 calcDuration() {
                                     if (!this.startTime || !this.endTime) return;
                                     const [sh, sm] = this.startTime.split(':').map(Number);
                                     const [eh, em] = this.endTime.split(':').map(Number);
                                     const diff = (eh * 60 + em) - (sh * 60 + sm);
                                     this.duration = diff > 0 ? (diff / 60).toFixed(2) : '0.00';
                                 }
                             }">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex flex-wrap items-center gap-2 text-xs">
                                    @if($isManager && in_array((string) $log->id, $approvedLogbookIds, true))
                                        <input type="checkbox" value="{{ $log->id }}" x-model="selectedLogbooks"
                                               title="Pilih logbook untuk batalkan persetujuan"
                                               class="rounded border-slate-300 text-orange-600 focus:ring-orange-500 cursor-pointer">
                                    @endif
                                    <span class="font-bold text-slate-800 dark:text-slate-100">{{ $log->log_date->format('d M Y') }}</span>
                                    @if($log->start_time && $log->end_time)
                                        <span class="px-2 py-0.5 rounded bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-300 border border-blue-200 dark:border-blue-800/60 text-[11px] font-semibold tabular-nums">{{ $log->start_time }} &ndash; {{ $log->end_time }}</span>
                                    @endif
                                    @if($log->week_number)
                                        <span class="px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-[11px] font-semibold">Minggu {{ $log->week_number }}</span>
                                    @endif
                                    <span class="text-slate-500 dark:text-slate-400 tabular-nums">{{ number_format($log->hours, 2) }} jam</span>
                                </div>
                                <div class="flex items-center gap-2">
                                    <x-status-badge
                                        :type="$log->status === 'approved' ? 'emerald' : ($log->status === 'revision' ? 'rose' : 'amber')"
                                        :label="$log->status === 'approved' ? 'Disetujui' : ($log->status === 'revision' ? 'Perlu Perbaikan' : 'Menunggu Validasi')" />
                                    @if($canStudentEditLogbook)
                                        <button type="button"
                                                @click="editing = !editing"
                                                class="h-7 px-2.5 rounded-lg text-[11px] font-semibold cursor-pointer {{ $log->status === \App\Models\MbkmLogbook::STATUS_REVISION ? 'bg-orange-600 hover:bg-orange-700 text-white shadow-xs' : 'bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700' }}">
                                            <span x-text="editing ? 'Tutup' : '{{ $log->status === \App\Models\MbkmLogbook::STATUS_REVISION ? 'Perbaiki' : 'Edit' }}'">{{ $log->status === \App\Models\MbkmLogbook::STATUS_REVISION ? 'Perbaiki' : 'Edit' }}</span>
                                        </button>
                                    @endif
                                    @if($isManager)
                                        <form action="{{ route('mbkm.logbooks.destroy', $log) }}" method="POST"
                                              data-confirm="Hapus catatan logbook tanggal {{ $log->log_date->format('d M Y') }}?"
                                              data-confirm-title="Hapus Entri Logbook"
                                              data-confirm-type="danger"
                                              data-confirm-button="Ya, Hapus">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" title="Hapus entri logbook"
                                                    class="h-7 px-2.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 dark:bg-rose-950/40 dark:hover:bg-rose-900/50 dark:text-rose-300 dark:border-rose-800/60 text-[11px] font-semibold cursor-pointer">
                                                Hapus
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </div>

                            <p class="text-xs text-slate-700 dark:text-slate-200 leading-relaxed">{{ $log->activity_summary }}</p>

                            @if($log->attachment_path && preg_match('#^https?://#i', $log->attachment_path))
                                <div>
                                    <a href="{{ $log->attachment_path }}" target="_blank" rel="noopener noreferrer"
                                       class="inline-flex items-center gap-1.5 text-xs font-semibold text-blue-600 hover:text-blue-700 dark:text-blue-400">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" /></svg>
                                        <span>Buka Bukti Google Drive</span>
                                    </a>
                                </div>
                            @endif

                            @php
                                $hasSup2 = (bool) ($registration->supervisor2_id || $registration->mitra_user_id);
                                $s1Status = $log->supervisor1_status ?: \App\Models\MbkmLogbook::STATUS_PENDING;
                                $s2Status = $log->supervisor2_status ?: \App\Models\MbkmLogbook::STATUS_PENDING;
                                $isSup1User = (int) $registration->supervisor_id === (int) $user->id;
                                $isSup2User = (int) $registration->supervisor2_id === (int) $user->id || (int) $registration->mitra_user_id === (int) $user->id;
                                $canReviewLogbook = $isManager || $isSup1User || $isSup2User;
                                $needsOwnReview = ($isManager && $log->status !== \App\Models\MbkmLogbook::STATUS_APPROVED)
                                    || ($isSup1User && $s1Status !== \App\Models\MbkmLogbook::STATUS_APPROVED)
                                    || ($isSup2User && $s2Status !== \App\Models\MbkmLogbook::STATUS_APPROVED);
                            @endphp

                            {{-- Status Validasi Pembimbing 1 & Pembimbing 2 --}}
                            <div class="grid grid-cols-1 {{ $hasSup2 ? 'sm:grid-cols-2' : '' }} gap-2 pt-1">
                                <div class="rounded-xl bg-slate-50/80 dark:bg-slate-800/40 border border-slate-200/80 dark:border-slate-700/80 px-3 py-2 flex items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <p class="text-[11px] font-bold text-slate-700 dark:text-slate-200">
                                            Pembimbing 1
                                            @if($registration->supervisor)
                                                <span class="font-medium text-slate-500 dark:text-slate-400">&middot; {{ $registration->supervisor->name }}</span>
                                            @endif
                                        </p>
                                        @if($log->supervisor1_notes)
                                            <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">{{ $log->supervisor1_notes }}</p>
                                        @endif
                                    </div>
                                    <div class="flex items-center gap-1.5 shrink-0">
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $s1Status === 'approved' ? 'bg-emerald-50 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60' : ($s1Status === 'revision' ? 'bg-rose-50 text-rose-800 border border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60' : 'bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60') }}">
                                            {{ $s1Status === 'approved' ? 'Disetujui' : ($s1Status === 'revision' ? 'Revisi' : 'Menunggu') }}
                                        </span>
                                        @if($s1Status === 'approved' && ($isManager || $isSup1User))
                                            <form action="{{ route('mbkm.logbooks.review', $log) }}" method="POST"
                                                  data-confirm="Batalkan persetujuan Pembimbing 1 pada logbook ini?"
                                                  data-confirm-title="Batalkan Persetujuan P1"
                                                  data-confirm-type="warning"
                                                  data-confirm-button="Ya, Batalkan">
                                                @csrf
                                                <input type="hidden" name="status" value="pending">
                                                <input type="hidden" name="validator_slot" value="p1">
                                                <button type="submit" class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-white hover:bg-rose-50 text-rose-700 border border-rose-200 dark:bg-slate-900 dark:hover:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60 cursor-pointer">
                                                    Batalkan Setujui
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </div>

                                @if($hasSup2)
                                    <div class="rounded-xl bg-slate-50/80 dark:bg-slate-800/40 border border-slate-200/80 dark:border-slate-700/80 px-3 py-2 flex items-start justify-between gap-2">
                                        <div class="min-w-0">
                                            <p class="text-[11px] font-bold text-slate-700 dark:text-slate-200">
                                                Pembimbing 2
                                                @if($registration->supervisor2 || $registration->mitraUser)
                                                    <span class="font-medium text-slate-500 dark:text-slate-400">&middot; {{ $registration->supervisor2?->name ?? $registration->mitraUser?->name }}</span>
                                                @endif
                                            </p>
                                            @if($log->supervisor2_notes)
                                                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">{{ $log->supervisor2_notes }}</p>
                                            @endif
                                        </div>
                                        <div class="flex items-center gap-1.5 shrink-0">
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $s2Status === 'approved' ? 'bg-emerald-50 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60' : ($s2Status === 'revision' ? 'bg-rose-50 text-rose-800 border border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60' : 'bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60') }}">
                                                {{ $s2Status === 'approved' ? 'Disetujui' : ($s2Status === 'revision' ? 'Revisi' : 'Menunggu') }}
                                            </span>
                                            @if($s2Status === 'approved' && ($isManager || $isSup2User))
                                                <form action="{{ route('mbkm.logbooks.review', $log) }}" method="POST"
                                                      data-confirm="Batalkan persetujuan Pembimbing 2 pada logbook ini?"
                                                      data-confirm-title="Batalkan Persetujuan P2"
                                                      data-confirm-type="warning"
                                                      data-confirm-button="Ya, Batalkan">
                                                    @csrf
                                                    <input type="hidden" name="status" value="pending">
                                                    <input type="hidden" name="validator_slot" value="p2">
                                                    <button type="submit" class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-white hover:bg-rose-50 text-rose-700 border border-rose-200 dark:bg-slate-900 dark:hover:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60 cursor-pointer">
                                                        Batalkan Setujui
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </div>
                                @endif
                            </div>

                            @if($canReviewLogbook && $needsOwnReview)
                                <form action="{{ route('mbkm.logbooks.review', $log) }}" method="POST" class="flex flex-wrap items-center gap-2 pt-1">
                                    @csrf
                                    @if($isManager)
                                        <select name="validator_slot" class="h-9 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs px-2.5 text-slate-700 dark:text-slate-200">
                                            <option value="both">Validasi P1 &amp; P2</option>
                                            <option value="p1">Khusus Pembimbing 1</option>
                                            <option value="p2">Khusus Pembimbing 2</option>
                                        </select>
                                    @endif
                                    <input type="text" name="reviewer_notes" value="{{ $isSup1User && ! $isManager ? $log->supervisor1_notes : ($isSup2User && ! $isManager ? $log->supervisor2_notes : $log->reviewer_notes) }}" placeholder="Catatan validasi (opsional)..."
                                           class="flex-1 min-w-[200px] h-9 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs px-3">
                                    <button type="submit" name="status" value="approved" class="h-9 px-3 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold cursor-pointer">
                                        {{ $isSup1User && ! $isSup2User && ! $isManager ? 'Setujui (P1)' : ($isSup2User && ! $isSup1User && ! $isManager ? 'Setujui (P2)' : 'Setujui') }}
                                    </button>
                                    <button type="submit" name="status" value="revision" class="h-9 px-3 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold cursor-pointer">
                                        Revisi
                                    </button>
                                </form>
                            @endif

                            @if($canStudentEditLogbook)
                                <form x-show="editing"
                                      x-cloak
                                      action="{{ route('mbkm.logbooks.update', $log) }}"
                                      method="POST"
                                      class="mt-2 p-4 rounded-xl bg-slate-50/80 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700 space-y-3">
                                    @csrf
                                    @method('PUT')
                                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                                        <div>
                                            <label class="block text-[11px] font-semibold text-slate-700 dark:text-slate-200 mb-1">Tanggal *</label>
                                            <input type="date" name="log_date" value="{{ $log->log_date->format('Y-m-d') }}" required class="w-full h-9 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-2.5">
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-semibold text-slate-700 dark:text-slate-200 mb-1">Jam Mulai</label>
                                            <input type="time" name="start_time" x-model="startTime" @input="calcDuration()" @change="calcDuration()" class="w-full h-9 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-2.5">
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-semibold text-slate-700 dark:text-slate-200 mb-1">Jam Selesai</label>
                                            <input type="time" name="end_time" x-model="endTime" @input="calcDuration()" @change="calcDuration()" class="w-full h-9 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-2.5">
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-semibold text-slate-700 dark:text-slate-200 mb-1">Durasi Jam</label>
                                            <input type="number" name="hours" x-model="duration" step="0.01" min="0.25" max="24" readonly class="w-full h-9 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-100 dark:bg-slate-800 text-xs font-bold text-slate-800 dark:text-slate-100 px-2.5 tabular-nums">
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-semibold text-slate-700 dark:text-slate-200 mb-1">Minggu Ke-</label>
                                            <input type="number" name="week_number" value="{{ $log->week_number }}" min="1" max="52" class="w-full h-9 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-2.5">
                                        </div>
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-semibold text-slate-700 dark:text-slate-200 mb-1">Penjelasan Kegiatan *</label>
                                        <textarea name="activity_summary" rows="2" required class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 p-2.5">{{ $log->activity_summary }}</textarea>
                                    </div>
                                    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
                                        <div class="flex-1">
                                            <label class="block text-[11px] font-semibold text-slate-700 dark:text-slate-200 mb-1">Link Bukti / Output Google Drive (Opsional)</label>
                                            <input type="url" name="attachment_url" value="{{ preg_match('#^https?://#i', (string) $log->attachment_path) ? $log->attachment_path : '' }}" placeholder="https://drive.google.com/..." class="w-full h-9 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3">
                                        </div>
                                        <div class="flex items-center justify-end gap-2 shrink-0">
                                            <button type="button" @click="editing = false" class="h-9 px-3.5 rounded-lg bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold cursor-pointer">
                                                Batal
                                            </button>
                                            <button type="submit" class="h-9 px-4 rounded-lg bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-xs cursor-pointer">
                                                Simpan Perbaikan
                                            </button>
                                        </div>
                                    </div>
                                </form>
                            @endif
                        </div>
                    @empty
                        <div class="p-8 text-center text-xs text-slate-500 dark:text-slate-400">Belum ada catatan logbook kegiatan.</div>
                    @endforelse
                </div>
            </div>
        </section>
