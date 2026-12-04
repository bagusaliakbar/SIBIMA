{{-- Modular Lecturer Widgets: Agenda Ujian, Agenda Hari Ini + Antrean ACC, & Early Warning --}}
@php
    $upcomingExams = $dosenUpcomingExams['items'] ?? [];
    $upcomingExamsTotal = $dosenUpcomingExams['total_count'] ?? 0;
    $todayAgenda = $dosenTodayAgenda ?? ['total' => 0, 'items' => []];
    $accQueue = $dosenAccQueue ?? ['total_count' => 0, 'items' => []];
    $inactiveStudents = $earlyWarning['students'] ?? [];
    $inactiveTotal = $earlyWarning['total_inactive'] ?? 0;
@endphp

<!-- Row 1: Agenda Ujian Terdekat & Agenda Hari Ini + Antrean ACC -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
    <!-- Left Widget: Agenda Ujian Terdekat (Seminar & Sidang) -->
    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden flex flex-col justify-between">
        <div>
            <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/40 flex items-center justify-between gap-2">
                <div class="flex items-center gap-2.5 min-w-0">
                    <span class="w-8 h-8 rounded-xl bg-orange-50 dark:bg-orange-950/50 text-orange-600 dark:text-orange-400 border border-orange-200/70 dark:border-orange-800/60 flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <h3 class="text-xs font-black uppercase tracking-wider text-slate-800 dark:text-slate-100 truncate">Agenda Ujian Terdekat</h3>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate">Jadwal Seminar Proposal &amp; Sidang Skripsi Anda.</p>
                    </div>
                </div>
                @if($upcomingExamsTotal > 0)
                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-orange-50 text-orange-800 border border-orange-200 dark:bg-orange-950/50 dark:text-orange-300 dark:border-orange-800/60 shrink-0">
                        {{ $upcomingExamsTotal }} Ujian
                    </span>
                @endif
            </div>

            <div class="divide-y divide-slate-100 dark:divide-slate-800">
                @forelse($upcomingExams as $exam)
                    <div class="p-4 hover:bg-slate-50/70 dark:hover:bg-slate-800/40 transition-colors flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="flex items-start gap-3 min-w-0">
                            <div class="w-11 h-11 rounded-xl bg-slate-50 dark:bg-slate-800/80 border border-slate-200 dark:border-slate-700 flex flex-col items-center justify-center shrink-0">
                                <span class="text-[10px] font-extrabold uppercase text-slate-500 dark:text-slate-400 leading-none">{{ $exam['day_short'] }}</span>
                                <span class="text-sm font-black text-slate-800 dark:text-slate-100 leading-none mt-1">{{ $exam['day_num'] }}</span>
                            </div>
                            <div class="min-w-0 space-y-1">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="px-2 py-0.5 rounded-md text-[11px] font-bold border {{ $exam['type'] === 'defense' ? 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60' : 'bg-blue-50 text-blue-800 border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60' }}">
                                        {{ $exam['type'] === 'defense' ? 'Sidang' : 'Seminar' }}
                                    </span>
                                    <span class="px-2 py-0.5 rounded-md text-[11px] font-bold bg-slate-100 text-slate-700 border border-slate-200 dark:bg-slate-800 dark:text-slate-200 dark:border-slate-700">
                                        {{ $exam['role_label'] }}
                                    </span>
                                    @if($exam['state'] === 'ongoing')
                                        <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-blue-600 text-white animate-pulse">Berlangsung</span>
                                    @elseif($exam['state'] === 'today')
                                        <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60">Hari Ini</span>
                                    @elseif($exam['state'] === 'needs_action')
                                        <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-rose-50 text-rose-800 border border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60">Perlu Nilai/Revisi</span>
                                    @endif
                                </div>
                                <p class="text-xs font-bold text-slate-800 dark:text-slate-100 truncate">
                                    {{ $exam['student_name'] }}
                                    <span class="font-medium text-slate-500 dark:text-slate-400">({{ $exam['student_identifier'] }})</span>
                                </p>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate">{{ $exam['thesis_title'] }}</p>
                                <p class="text-[11px] font-medium text-slate-600 dark:text-slate-300">
                                    {{ $exam['time_range'] }} &bull; {{ $exam['location'] }}
                                </p>
                            </div>
                        </div>

                        <div class="flex items-center gap-2 shrink-0 sm:flex-col sm:items-end">
                            @if(!empty($exam['meeting_link']))
                                <a href="{{ $exam['meeting_link'] }}" target="_blank" rel="noopener noreferrer"
                                   class="inline-flex items-center gap-1.5 h-8 px-3 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-[11px] font-bold shadow-2xs transition-colors whitespace-nowrap">
                                    <x-google-meet-icon class="w-3.5 h-3.5 shrink-0" />
                                    <span>Gabung Meet</span>
                                </a>
                            @endif
                            <a href="{{ $exam['action_url'] }}"
                               class="inline-flex items-center gap-1 h-8 px-3 rounded-lg bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-800 dark:hover:bg-slate-700 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-[11px] font-bold transition-colors whitespace-nowrap">
                                <span>{{ $exam['action_label'] }}</span>
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"></path></svg>
                            </a>
                        </div>
                    </div>
                @empty
                    <div class="p-8 text-center">
                        <div class="w-10 h-10 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-400 dark:text-slate-500 flex items-center justify-center mx-auto mb-2.5">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                        </div>
                        <p class="text-xs font-bold text-slate-700 dark:text-slate-300">Belum ada jadwal ujian terdekat</p>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">Jadwal menguji atau mendampingi Seminar &amp; Sidang akan tampil otomatis di sini.</p>
                    </div>
                @endforelse
            </div>
        </div>

        <div class="px-5 py-3 bg-slate-50/70 dark:bg-slate-800/40 border-t border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2 text-[11px] font-bold">
            <div class="flex items-center gap-3">
                <a href="{{ route('seminar-examiner.index') }}" class="text-orange-600 dark:text-orange-400 hover:underline">Penguji Seminar</a>
                <span class="text-slate-300 dark:text-slate-700">&middot;</span>
                <a href="{{ route('defense-examiner.index') }}" class="text-emerald-700 dark:text-emerald-400 hover:underline">Penguji Sidang</a>
            </div>
            <a href="{{ route('seminar-schedules.index', ['my_schedules' => 1]) }}" class="text-slate-600 dark:text-slate-300 hover:text-orange-600 dark:hover:text-orange-400 hover:underline">
                Jadwal Saya &rarr;
            </a>
        </div>
    </div>

    <!-- Right Widget: Agenda Bimbingan Hari Ini & Antrean ACC Pembimbing -->
    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden flex flex-col justify-between">
        <div>
            <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/40 flex items-center justify-between gap-2">
                <div class="flex items-center gap-2.5 min-w-0">
                    <span class="w-8 h-8 rounded-xl bg-emerald-50 dark:bg-emerald-950/50 text-emerald-600 dark:text-emerald-400 border border-emerald-200/70 dark:border-emerald-800/60 flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <h3 class="text-xs font-black uppercase tracking-wider text-slate-800 dark:text-slate-100 truncate">Agenda Hari Ini &amp; Antrean ACC</h3>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate">Kehadiran bimbingan hari ini &amp; mahasiswa siap ACC ujian.</p>
                    </div>
                </div>
                @if(($accQueue['total_count'] ?? 0) > 0)
                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-300 dark:border-emerald-800/60 shrink-0">
                        {{ $accQueue['total_count'] }} Siap ACC
                    </span>
                @endif
            </div>

            <div class="p-5 space-y-5">
                <!-- Block 1: Bimbingan Hari Ini -->
                <div class="p-3.5 rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-200/80 dark:border-slate-700/80 space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-bold text-slate-800 dark:text-slate-100 flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                            <span>Bimbingan Hari Ini</span>
                        </span>
                        <span class="text-[11px] font-bold text-slate-600 dark:text-slate-300">
                            {{ $todayAgenda['total'] ?? 0 }} Sesi
                        </span>
                    </div>

                    @if(($todayAgenda['total'] ?? 0) > 0)
                        <div class="flex flex-wrap items-center gap-1.5 text-[11px] font-bold">
                            <span class="px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60">
                                Hadir: {{ $todayAgenda['attending_count'] ?? 0 }}
                            </span>
                            <span class="px-2 py-0.5 rounded-md bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60">
                                Izin: {{ $todayAgenda['permission_count'] ?? 0 }}
                            </span>
                            <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 border border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700">
                                Belum Konfirmasi: {{ $todayAgenda['unconfirmed_count'] ?? 0 }}
                            </span>
                        </div>

                        <div class="space-y-1.5 pt-1">
                            @foreach($todayAgenda['items'] ?? [] as $tItem)
                                <a href="{{ $tItem['url'] }}" class="flex items-center justify-between gap-2 px-2.5 py-2 rounded-lg bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-700/80 hover:border-orange-300 dark:hover:border-orange-700 transition-colors">
                                    <div class="min-w-0">
                                        <p class="text-xs font-bold text-slate-800 dark:text-slate-100 truncate">{{ $tItem['student_name'] }}</p>
                                        <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate">{{ $tItem['topic'] }} &bull; {{ $tItem['time_range'] }}</p>
                                    </div>
                                    <div class="shrink-0 text-right">
                                        @if($tItem['status'] === 'pending')
                                            <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60">Menunggu</span>
                                        @elseif($tItem['attendance_status'] === 'attending')
                                            <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60">
                                                Hadir{{ $tItem['arrival_time'] ? ' ' . $tItem['arrival_time'] : '' }}
                                            </span>
                                        @elseif($tItem['attendance_status'] === 'permission')
                                            <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60">Izin</span>
                                        @else
                                            <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-slate-100 text-slate-600 border border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700">Belum Jawab</span>
                                        @endif
                                    </div>
                                </a>
                            @endforeach
                        </div>
                    @else
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">
                            Tidak ada jadwal bimbingan yang berlangsung hari ini.
                        </p>
                    @endif
                </div>

                <!-- Block 2: Antrean ACC Pembimbing -->
                <div class="space-y-2.5">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-bold text-slate-800 dark:text-slate-100">Menunggu ACC Anda (Seminar / Sidang)</span>
                        @if(($accQueue['partial_count'] ?? 0) > 0)
                            <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60">
                                {{ $accQueue['partial_count'] }} Rekan Sudah ACC
                            </span>
                        @endif
                    </div>

                    @if(!empty($accQueue['items']))
                        <div class="space-y-2">
                            @foreach($accQueue['items'] as $accItem)
                                <div class="p-3 rounded-xl bg-slate-50/60 dark:bg-slate-800/40 border border-slate-200/80 dark:border-slate-700/80 flex items-center justify-between gap-3">
                                    <div class="min-w-0 space-y-0.5">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <span class="text-xs font-bold text-slate-800 dark:text-slate-100 truncate">{{ $accItem['student_name'] }}</span>
                                            <span class="px-1.5 py-0.5 rounded text-[11px] font-bold border {{ $accItem['stage_type'] === 'defense' ? 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60' : 'bg-blue-50 text-blue-800 border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60' }}">
                                                {{ $accItem['stage_label'] }}
                                            </span>
                                            @if(!empty($accItem['partner_already_acc']))
                                                <span class="px-1.5 py-0.5 rounded text-[11px] font-bold bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60">
                                                    Rekan Sudah ACC
                                                </span>
                                            @endif
                                        </div>
                                        <p class="text-[11px] text-slate-500 dark:text-slate-400">
                                            {{ $accItem['role_text'] }} &bull; {{ $accItem['my_sessions'] }}/{{ $accItem['target_sessions'] }} sesi selesai
                                        </p>
                                    </div>
                                    <a href="{{ $accItem['url'] }}"
                                       class="inline-flex items-center gap-1 h-8 px-3 rounded-lg bg-orange-600 hover:bg-orange-700 text-white text-[11px] font-bold shadow-2xs transition-colors shrink-0 whitespace-nowrap">
                                        <span>Tinjau ACC</span>
                                    </a>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="p-3.5 rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-200/70 dark:border-slate-700/70 text-[11px] text-slate-500 dark:text-slate-400">
                            Belum ada mahasiswa bimbingan yang memenuhi syarat antrean ACC Seminar (&ge;4 sesi) atau Sidang (&ge;8 sesi) yang tertunda.
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="px-5 py-3 bg-slate-50/70 dark:bg-slate-800/40 border-t border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2 text-[11px] font-bold">
            <a href="{{ route('theses.index', ['acc_status' => 'partial_acc']) }}" class="text-amber-700 dark:text-amber-400 hover:underline">Filter ACC Parsial</a>
            <a href="{{ route('theses.index', ['acc_status' => 'my_acc_pending']) }}" class="text-orange-600 dark:text-orange-400 hover:underline">Belum ACC Saya &rarr;</a>
        </div>
    </div>
</div>

<!-- Row 2: Early Warning System Panel for Dosen (Inactive / Stalled Advisees) -->
@if($inactiveTotal > 0)
<div class="bg-white dark:bg-slate-900 border border-amber-200 dark:border-amber-800/60 rounded-2xl shadow-sm overflow-hidden mb-6">
    <div class="px-5 py-4 border-b border-amber-100 dark:border-amber-900/50 bg-amber-50/60 dark:bg-amber-950/30 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="flex items-start sm:items-center gap-3 min-w-0">
            <span class="w-9 h-9 rounded-xl bg-amber-100 dark:bg-amber-950/80 text-amber-700 dark:text-amber-300 border border-amber-200 dark:border-amber-800 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                </svg>
            </span>
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <h3 class="text-xs font-black uppercase tracking-wider text-slate-800 dark:text-slate-100">Early Warning Bimbingan</h3>
                    <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-amber-100 text-amber-800 border border-amber-200 dark:bg-amber-950/60 dark:text-amber-300 dark:border-amber-800">
                        {{ $earlyWarning['warning_count'] ?? 0 }} Pasif (8&ndash;14h)
                    </span>
                    <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-rose-50 text-rose-800 border border-rose-200 dark:bg-rose-950/60 dark:text-rose-300 dark:border-rose-800">
                        {{ $earlyWarning['critical_count'] ?? 0 }} Macet (&gt;14h)
                    </span>
                </div>
                <p class="text-[11px] text-slate-600 dark:text-slate-400 mt-0.5">
                    Mahasiswa bimbingan berikut belum melakukan sesi bimbingan rutin (standar prodi: minimal 1x per pekan).
                </p>
            </div>
        </div>
        <a href="{{ route('theses.index', ['filter' => 'stalled']) }}"
           class="inline-flex items-center justify-center gap-1.5 h-9 px-3.5 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-bold transition-colors shrink-0">
            <span>Lihat Semua ({{ $inactiveTotal }})</span>
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"></path></svg>
        </a>
    </div>

    <div class="divide-y divide-slate-100 dark:divide-slate-800">
        @foreach(array_slice($inactiveStudents, 0, 5) as $st)
            <div class="px-5 py-3.5 hover:bg-slate-50/70 dark:hover:bg-slate-800/40 transition-colors flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="min-w-0 space-y-0.5">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-xs font-bold text-slate-800 dark:text-slate-100">{{ $st['student_name'] }}</span>
                        <span class="text-[11px] text-slate-500 dark:text-slate-400">({{ $st['student_npm'] }})</span>
                        <span class="px-2 py-0.5 rounded-md text-[11px] font-bold bg-slate-100 text-slate-700 border border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700">
                            {{ $st['role_text'] }}
                        </span>
                        <span class="px-2 py-0.5 rounded-full text-[11px] font-bold border {{ $st['status'] === 'critical' ? 'bg-rose-50 text-rose-800 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60' : 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60' }}">
                            {{ $st['status'] === 'critical' ? 'Macet' : 'Pasif' }} &bull; {{ $st['days_inactive'] }} Hari
                        </span>
                    </div>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate">{{ $st['title'] }}</p>
                </div>

                <div class="flex items-center gap-2 shrink-0">
                    @if(!empty($st['chat_url']))
                        <a href="{{ $st['chat_url'] }}"
                           class="inline-flex items-center gap-1.5 h-8 px-3 rounded-lg bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-800 dark:hover:bg-slate-700 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-[11px] font-bold transition-colors whitespace-nowrap">
                            <svg class="w-3.5 h-3.5 text-slate-500 dark:text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"></path></svg>
                            <span>Chat</span>
                        </a>
                    @endif
                    @if(!empty($st['wa_link']))
                        <a href="{{ $st['wa_link'] }}" target="_blank" rel="noopener noreferrer"
                           class="inline-flex items-center gap-1.5 h-8 px-3 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:hover:bg-emerald-950/70 dark:text-emerald-300 dark:border-emerald-800/60 text-[11px] font-bold transition-colors whitespace-nowrap">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"></path></svg>
                            <span>Ingatkan WA</span>
                        </a>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
</div>
@endif
