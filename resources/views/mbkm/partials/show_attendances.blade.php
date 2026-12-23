        {{-- Tab: Attendances --}}
        <section x-show="tab === 'attendances'" x-cloak class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
            <div class="px-5 py-4 sm:px-6 border-b border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100">Riwayat Absensi Peserta MBKM</h2>
                        @if($isManager)
                            @php $usesGeo = $registration->usesGeofenceAttendance(); @endphp
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold border {{ $usesGeo ? 'bg-blue-50 text-blue-800 border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60' : 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60' }}">
                                <span class="w-1.5 h-1.5 rounded-full {{ $usesGeo ? 'bg-blue-500' : 'bg-emerald-500' }}"></span>
                                <span>{{ $usesGeo ? 'Lokasi Mitra (Geofence)' : 'Fleksibel (Anywhere)' }}</span>
                            </span>
                        @endif
                    </div>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">
                        Total {{ $registration->attendances->count() }} hari tercatat.
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    @if($isManager)
                        <form action="{{ route('mbkm.attendance.sync-logbooks', $registration) }}" method="POST" class="inline"
                              data-confirm="Tarik riwayat logbook yang belum memiliki absensi ke daftar hadir?"
                              data-confirm-title="Tarik dari Logbook"
                              data-confirm-type="warning"
                              data-confirm-button="Ya, Tarik">
                            @csrf
                            <button type="submit" class="h-9 px-3.5 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-1.5 cursor-pointer">
                                <svg class="w-4 h-4 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" /></svg>
                                <span>Tarik dari Logbook</span>
                            </button>
                        </form>
                        <form action="{{ route('mbkm.attendance.mode', $registration) }}" method="POST" class="inline-flex items-center gap-1.5">
                            @csrf
                            <select name="attendance_mode" onchange="this.form.submit()" class="h-9 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-semibold px-3">
                                <option value="auto" @selected(($registration->attendance_mode ?? 'auto') === 'auto')>Mode: Otomatis ({{ $registration->usesGeofenceAttendance() ? 'Geofence' : 'Fleksibel' }})</option>
                                <option value="geofence" @selected($registration->attendance_mode === 'geofence')>Mode: Wajib Lokasi Mitra</option>
                                <option value="flexible" @selected($registration->attendance_mode === 'flexible')>Mode: Fleksibel (Anywhere)</option>
                            </select>
                        </form>
                    @endif
                    <a href="{{ route('mbkm.registrations.attendance-pdf', $registration) }}" target="_blank"
                       class="h-9 px-3.5 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-1.5">
                        <svg class="w-4 h-4 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" /></svg>
                        <span>Cetak Daftar Hadir (PDF)</span>
                    </a>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-left text-xs">
                    <thead class="bg-slate-50/70 dark:bg-slate-800/50">
                        <tr>
                            <th class="px-5 py-3 font-bold uppercase text-[11px] text-slate-500 dark:text-slate-400">Tanggal</th>
                            <th class="px-4 py-3 font-bold uppercase text-[11px] text-slate-500 dark:text-slate-400">Status</th>
                            <th class="px-4 py-3 font-bold uppercase text-[11px] text-slate-500 dark:text-slate-400 text-center">{{ $registration->usesGeofenceAttendance() ? 'Masuk' : 'Mulai' }} &ndash; {{ $registration->usesGeofenceAttendance() ? 'Pulang' : 'Selesai' }}</th>
                            <th class="px-4 py-3 font-bold uppercase text-[11px] text-slate-500 dark:text-slate-400">Lokasi / Jarak</th>
                            <th class="px-4 py-3 font-bold uppercase text-[11px] text-slate-500 dark:text-slate-400 text-center">Verifikasi</th>
                            @if(in_array($user->role, ['admin', 'kaprodi', 'dosen', 'mitra'], true))
                                <th class="px-5 py-3 font-bold uppercase text-[11px] text-slate-500 dark:text-slate-400 text-right">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($registration->attendances as $att)
                            <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-800/30">
                                <td class="px-5 py-3 font-semibold text-slate-800 dark:text-slate-100 whitespace-nowrap">{{ $att->attendance_date?->translatedFormat('d M Y') }}</td>
                                <td class="px-4 py-3"><x-status-badge :type="$att->status_badge['type']" :label="$att->status_badge['label']" /></td>
                                <td class="px-4 py-3 text-center tabular-nums whitespace-nowrap">
                                    {{ $att->check_in_at?->format('H:i') ?? '-' }} &ndash; {{ $att->check_out_at?->format('H:i') ?? '-' }}
                                    @if($att->work_hours !== null)
                                        <span class="text-slate-500 dark:text-slate-400">({{ number_format($att->work_hours, 2) }} j)</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-slate-600 dark:text-slate-300">
                                    <div>{{ $att->check_in_location_note ?: ($att->notes ?: '-') }}</div>
                                    @if($att->check_in_distance_m !== null || ($att->check_in_lat !== null && $att->check_in_lng !== null))
                                        <button type="button"
                                                x-on:click="$dispatch('open-location-preview', {
                                                    title: @js('Lokasi Absensi — ' . ($registration->student?->name ?? 'Mahasiswa')),
                                                    subtitle: @js(($att->attendance_date?->translatedFormat('d M Y') ?? '-') . ($att->check_in_location_note ? ' · ' . $att->check_in_location_note : '')),
                                                    partnerName: @js($registration->partner?->name ?? $registration->partner_name ?? 'Lokasi Mitra'),
                                                    partnerLat: @js($registration->partner?->latitude),
                                                    partnerLng: @js($registration->partner?->longitude),
                                                    partnerRadius: @js($registration->partner?->geofence_radius_m ?? 200),
                                                    checkInLat: @js($att->check_in_lat),
                                                    checkInLng: @js($att->check_in_lng),
                                                    checkInTime: @js($att->check_in_at?->format('H:i')),
                                                    checkInDistance: @js($att->check_in_distance_m),
                                                    checkOutLat: @js($att->check_out_lat),
                                                    checkOutLng: @js($att->check_out_lng),
                                                    checkOutTime: @js($att->check_out_at?->format('H:i')),
                                                    photoUrl: @js($att->check_in_photo_path ? route('mbkm.attendance.file', [$att, 'check-in']) : ''),
                                                })"
                                                class="text-[11px] font-semibold text-blue-600 hover:text-blue-700 dark:text-blue-400 hover:underline inline-flex items-center gap-1 cursor-pointer mr-2">
                                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                                            <span>{{ $att->check_in_distance_m !== null ? 'Jarak: ' . number_format($att->check_in_distance_m) . ' m' : 'Lihat Lokasi' }}</span>
                                        </button>
                                    @endif
                                    @if($att->check_in_photo_path)
                                        <button type="button"
                                                @click="$dispatch('open-photo-preview', {
                                                    url: @js(route('mbkm.attendance.file', [$att, 'check-in'])),
                                                    title: @js('Foto Kehadiran — ' . ($registration->student?->name ?? 'Mahasiswa')),
                                                    subtitle: @js(($att->attendance_date?->translatedFormat('d M Y') ?? '-') . ($att->check_in_distance_m !== null ? ' · Jarak ' . number_format($att->check_in_distance_m) . ' m' : '') . ($att->check_in_location_note ? ' · ' . $att->check_in_location_note : ''))
                                                })"
                                                class="text-[11px] font-semibold text-orange-600 hover:text-orange-700 hover:underline inline-flex items-center gap-1 cursor-pointer">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>
                                            <span>Lihat Foto</span>
                                        </button>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-center"><x-status-badge :type="$att->verification_badge['type']" :label="$att->verification_badge['label']" /></td>
                                @if(in_array($user->role, ['admin', 'kaprodi', 'dosen', 'mitra'], true))
                                    <td class="px-5 py-3 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center justify-end gap-1.5">
                                            @if($att->verification_status === 'pending')
                                                <form action="{{ route('mbkm.attendance.verify', $att) }}" method="POST" class="inline">
                                                    @csrf
                                                    <input type="hidden" name="verification_status" value="approved">
                                                    <button type="submit" class="h-7 px-2.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-semibold cursor-pointer">Setujui</button>
                                                </form>
                                                <form action="{{ route('mbkm.attendance.verify', $att) }}" method="POST" class="inline">
                                                    @csrf
                                                    <input type="hidden" name="verification_status" value="rejected">
                                                    <button type="submit" class="h-7 px-2.5 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-[11px] font-semibold cursor-pointer">Tolak</button>
                                                </form>
                                            @elseif(! $isManager)
                                                <span class="text-[11px] text-slate-400">&mdash;</span>
                                            @endif
                                            @if($isManager)
                                                <form action="{{ route('mbkm.attendance.destroy', $att) }}" method="POST" class="inline"
                                                      data-confirm="Hapus catatan absensi ini secara permanen?"
                                                      data-confirm-title="Hapus Absensi"
                                                      data-confirm-type="danger"
                                                      data-confirm-button="Ya, Hapus">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" title="Hapus absensi"
                                                            class="h-7 px-2.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 dark:bg-rose-950/40 dark:hover:bg-rose-900/50 dark:text-rose-300 dark:border-rose-800/60 text-[11px] font-semibold inline-flex items-center gap-1 cursor-pointer">
                                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                                                        <span>Hapus</span>
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-8 text-center text-xs text-slate-500 dark:text-slate-400">Belum ada catatan absensi.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
