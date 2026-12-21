<x-app-layout>
    <x-slot name="header">
        <div class="w-full flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <x-breadcrumb :items="[
                    ['label' => 'Portal Modul', 'route' => route('portal.index')],
                    ['label' => 'Bimbingan Capstone Project', 'route' => null],
                ]" />
                <h1 class="text-xl sm:text-2xl font-bold text-slate-800 dark:text-slate-100 tracking-tight mt-1">
                    Bimbingan Capstone Project
                </h1>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                    @if($isManager)
                        Kelola tim proyek Semester 6, penetapan pembimbing, penilaian, dan arsip data lama (Semester &gt; 6).
                    @elseif($isDosen)
                        Pantau progres tim Capstone Project bimbingan Anda, review log bimbingan, dan input penilaian.
                    @else
                        Kelola pengajuan tim Capstone Project, catat log bimbingan milestone, dan unggah tautan luaran.
                    @endif
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <a href="{{ route('capstone.mentoring.index') }}"
                   class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-2 transition-colors">
                    <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" /></svg>
                    <span>Log Bimbingan</span>
                    @if($stats['pending_logs'] > 0)
                        <span class="px-1.5 py-0.5 rounded-md text-[10px] font-bold bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300 tabular-nums">{{ $stats['pending_logs'] }}</span>
                    @endif
                </a>
                @if($isManager)
                    <a href="{{ route('capstone.create', ['legacy' => 1]) }}"
                       class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-2 transition-colors">
                        <svg class="w-4 h-4 text-teal-600 dark:text-teal-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4" /></svg>
                        <span>Input Data Lama</span>
                    </a>
                    <a href="{{ route('capstone.create') }}"
                       class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm inline-flex items-center gap-2 transition-colors">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" /></svg>
                        <span>Tambah Tim</span>
                    </a>
                @elseif($canStudentCreate)
                    <a href="{{ route('capstone.create') }}"
                       class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm inline-flex items-center gap-2 transition-colors">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" /></svg>
                        <span>Ajukan Proyek Tim</span>
                    </a>
                @endif
            </div>
        </div>
    </x-slot>

    <div class="space-y-6 pb-12">
        @if(session('success'))
            <div class="p-4 rounded-2xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60 flex items-center gap-3">
                <span class="w-8 h-8 rounded-full bg-emerald-100 dark:bg-emerald-900/60 text-emerald-700 dark:text-emerald-300 flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" /></svg>
                </span>
                <p class="text-xs sm:text-sm font-semibold text-emerald-800 dark:text-emerald-200">{{ session('success') }}</p>
            </div>
        @endif
        @if(session('info'))
            <div class="p-4 rounded-2xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800/60 flex items-center gap-3">
                <span class="w-8 h-8 rounded-full bg-amber-100 dark:bg-amber-900/60 text-amber-700 dark:text-amber-300 flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                </span>
                <p class="text-xs sm:text-sm font-semibold text-amber-900 dark:text-amber-200">{{ session('info') }}</p>
            </div>
        @endif

        {{-- KPI Strip --}}
        <section class="grid grid-cols-2 lg:grid-cols-5 gap-3 sm:gap-4">
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm">
                <p class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">Total Proyek</p>
                <p class="text-2xl font-extrabold text-slate-800 dark:text-slate-100 mt-1 tabular-nums">{{ $stats['total'] }}</p>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">Tim terdaftar</p>
            </div>
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm">
                <p class="text-[11px] font-semibold text-amber-700 dark:text-amber-400">Menunggu Verifikasi</p>
                <p class="text-2xl font-extrabold text-amber-600 dark:text-amber-400 mt-1 tabular-nums">{{ $stats['pending'] }}</p>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">Pending / revisi</p>
            </div>
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm">
                <p class="text-[11px] font-semibold text-blue-700 dark:text-blue-400">Aktif Berjalan</p>
                <p class="text-2xl font-extrabold text-blue-600 dark:text-blue-400 mt-1 tabular-nums">{{ $stats['active'] }}</p>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">Dalam bimbingan</p>
            </div>
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm">
                <p class="text-[11px] font-semibold text-emerald-700 dark:text-emerald-400">Selesai</p>
                <p class="text-2xl font-extrabold text-emerald-600 dark:text-emerald-400 mt-1 tabular-nums">{{ $stats['completed'] }}</p>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">Telah dinilai</p>
            </div>
            <div class="col-span-2 lg:col-span-1 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm">
                <p class="text-[11px] font-semibold text-teal-700 dark:text-teal-400">Arsip Data Lama</p>
                <p class="text-2xl font-extrabold text-teal-600 dark:text-teal-400 mt-1 tabular-nums">{{ $stats['legacy'] }}</p>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">Mahasiswa Sem &gt; 6</p>
            </div>
        </section>

        {{-- Main Table Card (2-Tier Header) --}}
        <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
            {{-- Tier 1 --}}
            <div class="px-5 py-4 sm:px-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-bold text-slate-800 dark:text-slate-100">Daftar Tim Capstone Project</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        {{ $isManager ? 'Data reguler Semester 6 dan arsip data lama mahasiswa Semester > 6.' : 'Daftar tim proyek yang dapat Anda akses.' }}
                    </p>
                </div>
                @if($isManager)
                    <div class="flex flex-wrap items-center gap-2 text-xs">
                        <a href="{{ route('capstone.index', array_merge(request()->except('page'), ['type' => 'all'])) }}"
                           class="h-8 px-3 rounded-lg border inline-flex items-center font-semibold transition-colors {{ $typeFilter === 'all' ? 'bg-slate-800 text-white border-slate-800 dark:bg-slate-100 dark:text-slate-900' : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 border-slate-200 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-800' }}">
                            Semua
                        </a>
                        <a href="{{ route('capstone.index', array_merge(request()->except('page'), ['type' => 'reguler'])) }}"
                           class="h-8 px-3 rounded-lg border inline-flex items-center font-semibold transition-colors {{ $typeFilter === 'reguler' ? 'bg-orange-600 text-white border-orange-600' : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 border-slate-200 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-800' }}">
                            Reguler (Sem 6)
                        </a>
                        <a href="{{ route('capstone.index', array_merge(request()->except('page'), ['type' => 'legacy'])) }}"
                           class="h-8 px-3 rounded-lg border inline-flex items-center font-semibold transition-colors {{ $typeFilter === 'legacy' ? 'bg-teal-600 text-white border-teal-600' : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 border-slate-200 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-800' }}">
                            Data Lama (Sem &gt; 6)
                        </a>
                    </div>
                @endif
            </div>

            {{-- Tier 2 Filter Toolbar --}}
            <form method="GET" action="{{ route('capstone.index') }}" class="px-5 py-3 sm:px-6 bg-slate-50/60 dark:bg-slate-800/40 border-y border-slate-100 dark:border-slate-800 flex flex-col md:flex-row md:items-center gap-3">
                <input type="hidden" name="type" value="{{ $typeFilter }}">
                <div class="relative flex-1 min-w-[200px]">
                    <svg class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M17 11A6 6 0 115 11a6 6 0 0112 0z" /></svg>
                    <input type="search" name="search" value="{{ $search }}" placeholder="Cari nama tim, judul, mahasiswa, NIM, pembimbing..."
                           class="w-full h-10 pl-10 pr-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 placeholder:text-slate-400 focus:border-orange-500 focus:ring-orange-500">
                </div>
                <select name="period_id" class="h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-700 dark:text-slate-200 px-3 min-w-[160px]">
                    <option value="">Semua Periode</option>
                    @foreach($periods as $p)
                        <option value="{{ $p->id }}" @selected((string) $periodFilter === (string) $p->id)>{{ $p->name }}</option>
                    @endforeach
                </select>
                <select name="status" class="h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-700 dark:text-slate-200 px-3 min-w-[160px]">
                    <option value="">Semua Status</option>
                    @foreach(\App\Models\CapstoneProject::STATUSES as $k => $lbl)
                        <option value="{{ $k }}" @selected($statusFilter === $k)>{{ $lbl }}</option>
                    @endforeach
                </select>
                <div class="flex items-center gap-2 shrink-0">
                    <button type="submit" class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm cursor-pointer">
                        Terapkan
                    </button>
                    @if($search !== '' || $periodFilter || $statusFilter || $typeFilter !== 'all')
                        <a href="{{ route('capstone.index') }}" class="h-10 px-3.5 rounded-xl bg-white hover:bg-slate-50 dark:bg-slate-900 dark:hover:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs font-semibold text-slate-600 dark:text-slate-300 inline-flex items-center">
                            Reset
                        </a>
                    @endif
                </div>
            </form>

            {{-- Table --}}
            @if($projects->isEmpty())
                <div class="p-10 text-center space-y-3">
                    <div class="w-12 h-12 rounded-2xl bg-slate-100 dark:bg-slate-800 text-slate-400 mx-auto flex items-center justify-center">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" /></svg>
                    </div>
                    <p class="text-sm font-bold text-slate-700 dark:text-slate-200">Belum ada data Capstone Project</p>
                    <p class="text-xs text-slate-500 dark:text-slate-400 max-w-md mx-auto">
                        @if($isManager)
                            Tambahkan tim baru atau gunakan tombol <strong>Input Data Lama</strong> untuk memasukkan riwayat mahasiswa Semester &gt; 6.
                        @elseif($canStudentCreate)
                            Anda berada di Semester 6. Silakan ajukan tim Capstone Project Anda sekarang.
                        @else
                            Belum ada tim proyek Capstone yang ditugaskan atau sesuai filter pencarian.
                        @endif
                    </p>
                    @if($isManager)
                        <a href="{{ route('capstone.create', ['legacy' => 1]) }}" class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold inline-flex items-center gap-2 shadow-sm">
                            <span>Input Data Lama (Sem &gt; 6)</span>
                        </a>
                    @elseif($canStudentCreate)
                        <a href="{{ route('capstone.create') }}" class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold inline-flex items-center gap-2 shadow-sm">
                            <span>Ajukan Proyek Tim</span>
                        </a>
                    @endif
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50/70 dark:bg-slate-800/50 border-b border-slate-100 dark:border-slate-800 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                            <tr>
                                <th class="px-5 py-3.5">Tim &amp; Judul Proyek</th>
                                <th class="px-4 py-3.5">Anggota</th>
                                <th class="px-4 py-3.5">Pembimbing</th>
                                <th class="px-4 py-3.5">Progres &amp; Log</th>
                                <th class="px-4 py-3.5">Status / Nilai</th>
                                <th class="px-5 py-3.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @foreach($projects as $proj)
                                @php
                                    $badge = $proj->status_badge;
                                    $logCount = $proj->mentoringLogs->count();
                                    $pendingLogs = $proj->mentoringLogs->where('status', 'pending')->count();
                                @endphp
                                <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/30 transition-colors">
                                    <td class="px-5 py-4 align-top max-w-sm">
                                        <div class="flex flex-wrap items-center gap-1.5 mb-1">
                                            <span class="font-bold text-slate-800 dark:text-slate-100">{{ $proj->team_name }}</span>
                                            @if($proj->is_legacy)
                                                <span class="px-1.5 py-0.5 rounded-md text-[10px] font-bold bg-teal-50 text-teal-700 border border-teal-200 dark:bg-teal-950/40 dark:text-teal-300 dark:border-teal-800/60">Data Lama</span>
                                            @endif
                                            @if($proj->category)
                                                <span class="px-1.5 py-0.5 rounded-md text-[10px] font-semibold bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300">{{ $proj->category }}</span>
                                            @endif
                                        </div>
                                        <p class="text-slate-700 dark:text-slate-300 font-medium line-clamp-2 leading-relaxed">{{ $proj->title }}</p>
                                        <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">{{ $proj->academicPeriod?->name ?? '-' }}</p>
                                    </td>
                                    <td class="px-4 py-4 align-top">
                                        <div class="space-y-1">
                                            @foreach($proj->members->take(3) as $m)
                                                <div class="flex items-center gap-1.5">
                                                    <span class="px-1.5 py-0.5 rounded text-[9px] font-bold {{ $m->member_role === 'leader' ? 'bg-orange-50 text-orange-700 dark:bg-orange-950/50 dark:text-orange-300' : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300' }}">
                                                        {{ $m->member_role === 'leader' ? 'Ketua' : 'Angg' }}
                                                    </span>
                                                    <span class="text-slate-700 dark:text-slate-200 truncate max-w-[160px]">{{ $m->student?->name ?? '-' }}</span>
                                                </div>
                                            @endforeach
                                            @if($proj->members->count() > 3)
                                                <span class="text-[10px] text-slate-400">+{{ $proj->members->count() - 3 }} anggota lainnya</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="px-4 py-4 align-top">
                                        <p class="font-semibold text-slate-700 dark:text-slate-200">{{ $proj->supervisor?->name ?? 'Belum ditetapkan' }}</p>
                                        @if($proj->partner_name)
                                            <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5 truncate max-w-[180px]">Mitra: {{ $proj->partner_name }}</p>
                                        @endif
                                    </td>
                                    <td class="px-4 py-4 align-top">
                                        <div class="flex items-center gap-2">
                                            <div class="w-16 h-1.5 rounded-full bg-slate-200 dark:bg-slate-700 overflow-hidden">
                                                <div class="h-full rounded-full {{ $proj->milestone_progress >= 100 ? 'bg-emerald-500' : 'bg-orange-600' }}" style="width: {{ $proj->milestone_progress }}%"></div>
                                            </div>
                                            <span class="text-[11px] font-semibold text-slate-600 dark:text-slate-300 tabular-nums">{{ $proj->milestone_progress }}%</span>
                                        </div>
                                        <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1 tabular-nums">
                                            {{ $logCount }} log
                                            @if($pendingLogs > 0)
                                                <span class="text-amber-600 dark:text-amber-400 font-semibold">({{ $pendingLogs }} pending)</span>
                                            @endif
                                        </p>
                                    </td>
                                    <td class="px-4 py-4 align-top space-y-1">
                                        <x-status-badge :type="$badge['type']" :label="$badge['label']" />
                                        <p class="text-[11px] text-slate-500 dark:text-slate-400 tabular-nums">
                                            @if($proj->final_score !== null)
                                                Nilai: <strong class="text-emerald-600 dark:text-emerald-400">{{ number_format($proj->final_score, 1) }} ({{ $proj->final_grade }})</strong>
                                            @else
                                                Belum dinilai
                                            @endif
                                        </p>
                                    </td>
                                    <td class="px-5 py-4 align-top text-right whitespace-nowrap">
                                        <a href="{{ route('capstone.projects.show', $proj) }}"
                                           class="h-9 px-3 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-1.5 transition-colors">
                                            <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>
                                            <span>Detail</span>
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if($projects->hasPages())
                    <div class="px-5 py-4 border-t border-slate-100 dark:border-slate-800">
                        {{ $projects->links() }}
                    </div>
                @endif
            @endif
        </section>
    </div>
</x-app-layout>
