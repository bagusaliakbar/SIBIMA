<x-app-layout>
    @php
        $isManager = in_array($user->role, ['admin', 'kaprodi'], true);
        $hasActiveFilter = $filters['period_id'] !== '' || $filters['date'] !== '' || $filters['status'] !== '' || $filters['verification_status'] !== '' || $filters['search'] !== '';
    @endphp

    <x-slot name="header">
        <div class="w-full flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <x-breadcrumb :items="[
                    ['label' => 'Portal Modul', 'route' => route('portal.index')],
                    ['label' => 'MBKM & Praktik Kerja', 'route' => route('mbkm.index')],
                    ['label' => 'Monitoring Absensi MBKM', 'route' => null],
                ]" />
                <h1 class="text-xl sm:text-2xl font-bold text-slate-800 dark:text-slate-100 tracking-tight">
                    Monitoring Absensi MBKM
                </h1>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                    Pantau kehadiran harian peserta MBKM, verifikasi absensi di luar radius, dan daftar peserta yang belum absen hari ini.
                </p>
            </div>
        </div>
    </x-slot>

    <div data-tour="mbkm-attendance-content" class="w-full space-y-6" x-data="{ tab: @js($filters['tab'] === 'missing' ? 'missing' : 'records') }">
        @if(session('success'))
            <div class="p-4 rounded-2xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60 text-xs sm:text-sm font-semibold text-emerald-800 dark:text-emerald-200">
                {{ session('success') }}
            </div>
        @endif
        @if(session('error'))
            <div class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800/60 text-xs sm:text-sm font-semibold text-rose-800 dark:text-rose-200">
                {{ session('error') }}
            </div>
        @endif

        {{-- 4 KPI Cards --}}
        <section data-tour="mbkm-attendance-kpi" class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 sm:p-5 shadow-sm">
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Hadir Hari Ini</p>
                <p class="text-2xl font-bold text-emerald-600 dark:text-emerald-400 mt-1 tabular-nums">{{ number_format($stats['checked_in_today']) }}</p>
            </div>
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 sm:p-5 shadow-sm">
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Belum Absen Hari Ini</p>
                <p class="text-2xl font-bold text-rose-600 dark:text-rose-400 mt-1 tabular-nums">{{ number_format($stats['not_checked_in_today']) }}</p>
            </div>
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 sm:p-5 shadow-sm">
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Perlu Verifikasi</p>
                <p class="text-2xl font-bold text-amber-600 dark:text-amber-400 mt-1 tabular-nums">{{ number_format($stats['pending_verification']) }}</p>
            </div>
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 sm:p-5 shadow-sm">
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Total Catatan Absensi</p>
                <p class="text-2xl font-bold text-slate-800 dark:text-slate-100 mt-1 tabular-nums">{{ number_format($stats['total_records']) }}</p>
            </div>
        </section>

        {{-- 2-Tier Monitoring Card --}}
        <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
            {{-- Tier 1 --}}
            <div class="px-5 py-4 sm:px-6 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" @click="tab = 'records'"
                            :class="tab === 'records' ? 'bg-orange-600 text-white shadow-sm' : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-200/70 dark:hover:bg-slate-700'"
                            class="h-10 px-4 rounded-xl text-xs font-semibold inline-flex items-center gap-2 cursor-pointer transition-colors">
                        <span>Riwayat &amp; Verifikasi Absensi</span>
                        @if($stats['pending_verification'] > 0)
                            <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">{{ $stats['pending_verification'] }}</span>
                        @endif
                    </button>
                    <button type="button" @click="tab = 'missing'"
                            :class="tab === 'missing' ? 'bg-orange-600 text-white shadow-sm' : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-200/70 dark:hover:bg-slate-700'"
                            class="h-10 px-4 rounded-xl text-xs font-semibold inline-flex items-center gap-2 cursor-pointer transition-colors">
                        <span>Belum Absen Hari Ini</span>
                        <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-800">{{ $notCheckedInToday->count() }}</span>
                    </button>
                </div>

                <div class="flex flex-wrap items-center gap-2.5">
                    <a href="{{ route('mbkm.attendances.export', request()->query()) }}"
                       class="h-10 px-3.5 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-1.5">
                        <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                        <span>Export Excel</span>
                    </a>
                </div>
            </div>

            {{-- Tier 2: Filter Toolbar (for records tab) --}}
            <div x-show="tab === 'records'" class="px-5 py-3.5 sm:px-6 border-t border-slate-100 dark:border-slate-800 bg-slate-50/60 dark:bg-slate-800/40">
                <form method="GET" action="{{ route('mbkm.attendances.index') }}" class="flex flex-wrap items-center gap-2.5">
                    <div class="relative w-full sm:w-56">
                        <span class="pointer-events-none absolute inset-y-0 left-0 pl-3 flex items-center text-slate-400">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
                        </span>
                        <input type="text" name="search" value="{{ $filters['search'] }}"
                               @input.debounce.400ms="$el.form.submit()"
                               placeholder="Cari nama, NPM, mitra..."
                               class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-700 dark:text-slate-200 pl-9 pr-3">
                    </div>

                    <select name="period_id" onchange="this.form.submit()" class="w-full sm:w-44 h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-200 px-3">
                        <option value="">Semua Periode</option>
                        @foreach($periods as $p)
                            <option value="{{ $p->id }}" @selected($filters['period_id'] === (string) $p->id)>{{ $p->name }}</option>
                        @endforeach
                    </select>

                    <input type="date" name="date" value="{{ $filters['date'] }}" onchange="this.form.submit()"
                           class="w-full sm:w-40 h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-200 px-3">

                    <select name="status" onchange="this.form.submit()" class="w-full sm:w-40 h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-200 px-3">
                        <option value="">Semua Status</option>
                        @foreach(\App\Models\MbkmAttendance::STATUSES as $stKey => $stLabel)
                            <option value="{{ $stKey }}" @selected($filters['status'] === $stKey)>{{ $stLabel }}</option>
                        @endforeach
                    </select>

                    <select name="verification_status" onchange="this.form.submit()" class="w-full sm:w-44 h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-200 px-3">
                        <option value="">Semua Verifikasi</option>
                        @foreach(\App\Models\MbkmAttendance::VERIFICATION_STATUSES as $vKey => $vLabel)
                            <option value="{{ $vKey }}" @selected($filters['verification_status'] === $vKey)>{{ $vLabel }}</option>
                        @endforeach
                    </select>

                    @if($hasActiveFilter)
                        <a href="{{ route('mbkm.attendances.index') }}" class="h-10 px-3.5 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center">
                            Reset
                        </a>
                    @endif
                </form>
            </div>

            {{-- Tab 1: Attendance Records --}}
            <div x-show="tab === 'records'" class="overflow-x-auto border-t border-slate-100 dark:border-slate-800">
                <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-left text-xs">
                    <thead class="bg-slate-50/70 dark:bg-slate-800/50">
                        <tr>
                            <th class="px-5 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Tanggal</th>
                            <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Mahasiswa</th>
                            <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Program &amp; Mitra</th>
                            <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 text-center">Status &amp; Jam</th>
                            <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Lokasi / Foto</th>
                            <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 text-center">Verifikasi</th>
                            <th class="px-5 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($attendances as $att)
                            @php
                                $reg = $att->registration;
                                $st = $att->student ?? $reg?->student;
                            @endphp
                            <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-800/30">
                                <td class="px-5 py-3 font-semibold text-slate-800 dark:text-slate-100 whitespace-nowrap">
                                    {{ $att->attendance_date?->translatedFormat('d M Y') }}
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <div class="font-bold text-slate-800 dark:text-slate-100">{{ $st?->name ?? '-' }}</div>
                                    <div class="text-[11px] font-mono text-slate-500 dark:text-slate-400">{{ $st?->identifier ?? '-' }}</div>
                                </td>
                                <td class="px-4 py-3 max-w-xs">
                                    <div class="font-semibold text-slate-800 dark:text-slate-100 truncate">{{ $reg?->program_label ?? '-' }}</div>
                                    <div class="text-[11px] text-slate-500 dark:text-slate-400 truncate">{{ $reg?->partner?->name ?? $reg?->partner_name ?? '-' }}</div>
                                </td>
                                <td class="px-4 py-3 text-center whitespace-nowrap">
                                    <x-status-badge :type="$att->status_badge['type']" :label="$att->status_badge['label']" />
                                    <div class="text-[11px] text-slate-500 dark:text-slate-400 tabular-nums mt-1">
                                        {{ $att->check_in_at?->format('H:i') ?? '-' }} &ndash; {{ $att->check_out_at?->format('H:i') ?? '-' }}
                                        @if($att->work_hours !== null)
                                            ({{ number_format((float) $att->work_hours, 1) }} j)
                                        @endif
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-slate-600 dark:text-slate-300 max-w-xs">
                                    <div class="truncate">{{ $att->check_in_location_note ?: ($att->notes ?: '-') }}</div>
                                    <div class="flex flex-wrap items-center gap-2 mt-0.5 text-[11px]">
                                        @if($att->check_in_distance_m !== null || ($att->check_in_lat !== null && $att->check_in_lng !== null))
                                            <button type="button"
                                                    x-on:click="$dispatch('open-location-preview', {
                                                        title: @js('Lokasi Absensi — ' . ($att->registration?->student?->name ?? 'Mahasiswa')),
                                                        subtitle: @js(($att->attendance_date?->translatedFormat('d M Y') ?? '-') . ($att->check_in_location_note ? ' · ' . $att->check_in_location_note : '')),
                                                        partnerName: @js($att->registration?->partner?->name ?? $att->registration?->partner_name ?? 'Lokasi Mitra'),
                                                        partnerLat: @js($att->registration?->partner?->latitude),
                                                        partnerLng: @js($att->registration?->partner?->longitude),
                                                        partnerRadius: @js($att->registration?->partner?->geofence_radius_m ?? 200),
                                                        checkInLat: @js($att->check_in_lat),
                                                        checkInLng: @js($att->check_in_lng),
                                                        checkInTime: @js($att->check_in_at?->format('H:i')),
                                                        checkInDistance: @js($att->check_in_distance_m),
                                                        checkOutLat: @js($att->check_out_lat),
                                                        checkOutLng: @js($att->check_out_lng),
                                                        checkOutTime: @js($att->check_out_at?->format('H:i')),
                                                        photoUrl: @js($att->check_in_photo_path ? route('mbkm.attendance.file', [$att, 'check-in']) : ''),
                                                    })"
                                                    class="font-semibold text-blue-600 hover:text-blue-700 dark:text-blue-400 hover:underline inline-flex items-center gap-1 cursor-pointer">
                                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                                                <span>{{ $att->check_in_distance_m !== null ? 'Jarak: ' . number_format($att->check_in_distance_m) . ' m' : 'Lihat Lokasi' }}</span>
                                            </button>
                                        @endif
                                        @if($att->check_in_photo_path)
                                            <button type="button"
                                                    @click="$dispatch('open-photo-preview', {
                                                        url: @js(route('mbkm.attendance.file', [$att, 'check-in'])),
                                                        title: @js('Foto Kehadiran — ' . ($att->registration?->student?->name ?? 'Mahasiswa')),
                                                        subtitle: @js(($att->attendance_date?->translatedFormat('d M Y') ?? '-') . ($att->check_in_distance_m !== null ? ' · Jarak ' . number_format($att->check_in_distance_m) . ' m' : '') . ($att->check_in_location_note ? ' · ' . $att->check_in_location_note : ''))
                                                    })"
                                                    class="font-semibold text-orange-600 hover:text-orange-700 hover:underline inline-flex items-center gap-1 cursor-pointer">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>
                                                <span>Lihat Foto</span>
                                            </button>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-center whitespace-nowrap">
                                    <x-status-badge :type="$att->verification_badge['type']" :label="$att->verification_badge['label']" />
                                </td>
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
                                        @endif
                                        @if($isManager)
                                            <form action="{{ route('mbkm.attendance.destroy', $att) }}" method="POST" class="inline"
                                                  data-confirm="Hapus catatan absensi ini secara permanen?"
                                                  data-confirm-title="Hapus Absensi"
                                                  data-confirm-type="danger"
                                                  data-confirm-button="Ya, Hapus">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="h-7 px-2.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 dark:bg-rose-950/40 dark:hover:bg-rose-900/50 dark:text-rose-300 dark:border-rose-800/60 text-[11px] font-semibold cursor-pointer">
                                                    Hapus
                                                </button>
                                            </form>
                                        @endif
                                        @if($reg)
                                            <a href="{{ route('mbkm.registrations.show', $reg) }}"
                                               class="h-7 px-2.5 rounded-lg bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-[11px] font-semibold inline-flex items-center">
                                                Detail
                                            </a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-6 py-10 text-center text-xs text-slate-500 dark:text-slate-400">
                                    Belum ada catatan absensi yang sesuai dengan filter.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>

                @if($attendances->hasPages())
                    <div class="px-5 py-4 border-t border-slate-100 dark:border-slate-800">
                        {{ $attendances->links() }}
                    </div>
                @endif
            </div>

            {{-- Tab 2: Not Checked In Today --}}
            <div x-show="tab === 'missing'" x-cloak class="overflow-x-auto border-t border-slate-100 dark:border-slate-800">
                <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-left text-xs">
                    <thead class="bg-slate-50/70 dark:bg-slate-800/50">
                        <tr>
                            <th class="px-5 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Mahasiswa</th>
                            <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Program BKP &amp; Mitra</th>
                            <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Pembimbing</th>
                            <th class="px-5 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($notCheckedInToday as $reg)
                            <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-800/30">
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    <div class="font-bold text-slate-800 dark:text-slate-100">{{ $reg->student?->name ?? '-' }}</div>
                                    <div class="text-[11px] font-mono text-slate-500 dark:text-slate-400">{{ $reg->student?->identifier ?? '-' }}</div>
                                </td>
                                <td class="px-4 py-3.5 max-w-xs">
                                    <div class="font-semibold text-slate-800 dark:text-slate-100 truncate">{{ $reg->program_label }}</div>
                                    <div class="text-[11px] text-slate-500 dark:text-slate-400 truncate">{{ $reg->partner?->name ?? $reg->partner_name }}</div>
                                </td>
                                <td class="px-4 py-3.5 whitespace-nowrap text-[11px]">
                                    <div class="text-slate-700 dark:text-slate-200 font-semibold">P1: {{ $reg->supervisor?->name ?? 'Belum' }}</div>
                                    <div class="text-slate-500 dark:text-slate-400">P2: {{ $reg->second_supervisor_name !== '-' ? $reg->second_supervisor_name : 'Belum' }}</div>
                                </td>
                                <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                    <a href="{{ route('mbkm.registrations.show', $reg) }}"
                                       class="h-8 px-3 rounded-lg bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center">
                                        Detail &rarr;
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-6 py-10 text-center text-xs font-semibold text-emerald-700 dark:text-emerald-400">
                                    Seluruh peserta MBKM aktif sudah mencatat kehadiran hari ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
    @include('mbkm.partials.photo_lightbox')
    @include('mbkm.partials.location_preview_modal')
</x-app-layout>
