<x-app-layout>
    <x-slot name="header">
        <div class="w-full flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <x-breadcrumb :items="[
                    ['label' => 'Portal Modul', 'route' => route('portal.index')],
                    ['label' => 'Bimbingan Capstone Project', 'route' => route('capstone.index')],
                    ['label' => 'Log Bimbingan', 'route' => null],
                ]" />
                <h1 class="text-xl sm:text-2xl font-bold text-slate-800 dark:text-slate-100 tracking-tight mt-1">
                    Log Bimbingan Capstone Project
                </h1>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                    Antrean review dan riwayat bimbingan milestone lintas tim Capstone Project.
                </p>
            </div>
            <a href="{{ route('capstone.index') }}"
               class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center shrink-0">
                &larr; Daftar Tim
            </a>
        </div>
    </x-slot>

    <div class="space-y-6 pb-12">
        @if(session('success'))
            <div class="p-4 rounded-2xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60 text-xs sm:text-sm font-semibold text-emerald-800 dark:text-emerald-200">
                {{ session('success') }}
            </div>
        @endif

        <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
            <div class="px-5 py-4 sm:px-6 border-b border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100">Daftar Log Bimbingan</h2>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">{{ $pendingCount }} sesi menunggu review pembimbing</p>
                </div>
                <div class="flex flex-wrap items-center gap-2 text-xs">
                    <form method="GET" action="{{ route('capstone.mentoring.index') }}" class="flex items-center gap-2">
                        @if($statusFilter)
                            <input type="hidden" name="status" value="{{ $statusFilter }}">
                        @endif
                        <select name="session_id" onchange="this.form.submit()" class="h-9 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-200 px-3">
                            <option value="">Semua Pertemuan</option>
                            @foreach($sessions as $ses)
                                <option value="{{ $ses->id }}" @selected((string) $sessionFilter === (string) $ses->id)>{{ $ses->title }}</option>
                            @endforeach
                        </select>
                    </form>
                    <a href="{{ route('capstone.mentoring.index', array_filter(['session_id' => $sessionFilter])) }}"
                       class="h-9 px-3 rounded-xl border inline-flex items-center font-semibold {{ ! $statusFilter ? 'bg-slate-800 text-white border-slate-800 dark:bg-slate-100 dark:text-slate-900' : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 border-slate-200 dark:border-slate-700' }}">
                        Semua
                    </a>
                    @foreach(\App\Models\CapstoneMentoringLog::STATUSES as $k => $lbl)
                        <a href="{{ route('capstone.mentoring.index', array_filter(['status' => $k, 'session_id' => $sessionFilter])) }}"
                           class="h-9 px-3 rounded-xl border inline-flex items-center font-semibold {{ $statusFilter === $k ? 'bg-orange-600 text-white border-orange-600' : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 border-slate-200 dark:border-slate-700' }}">
                            {{ $lbl }}
                        </a>
                    @endforeach
                </div>
            </div>

            @if($logs->isEmpty())
                <div class="p-10 text-center text-xs text-slate-500 dark:text-slate-400">
                    Tidak ada log bimbingan yang sesuai filter.
                </div>
            @else
                <div class="divide-y divide-slate-100 dark:divide-slate-800">
                    @foreach($logs as $log)
                        @php
                            $lb = $log->status_badge;
                            $canReviewThis = $isManager
                                || ((int) ($log->project?->supervisor_id) === (int) $user->id)
                                || ($user->role === 'dosen' && $user->isCapstoneEligible());
                            $logSupervisorLabel = $log->project?->supervisor?->name
                                ?: (isset($plottedLecturers) && $plottedLecturers->isNotEmpty()
                                    ? $plottedLecturers->pluck('dosen.name')->filter()->implode(', ')
                                    : null);
                        @endphp
                        <div class="p-5 sm:px-6 space-y-3">
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <a href="{{ route('capstone.projects.show', ['project' => $log->project, 'tab' => 'logs']) }}"
                                           class="text-xs font-bold text-orange-600 dark:text-orange-400 hover:underline">
                                            {{ $log->project?->team_name ?? 'Tim' }}
                                        </a>
                                        @if($log->attendanceSession)
                                            <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-blue-50 text-blue-800 border border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60">{{ $log->attendanceSession->title }}</span>
                                        @endif
                                        <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-teal-50 text-teal-700 border border-teal-200 dark:bg-teal-950/40 dark:text-teal-300 dark:border-teal-800/60">{{ $log->milestone_label }}</span>
                                        <span class="text-xs font-bold text-slate-800 dark:text-slate-100">{{ $log->topic }}</span>
                                    </div>
                                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">
                                        {{ $log->session_date->translatedFormat('d M Y') }} &middot; Oleh {{ $log->submitter?->name ?? '-' }}
                                        @if($logSupervisorLabel)
                                            &middot; Pembimbing: {{ $logSupervisorLabel }}
                                        @endif
                                    </p>
                                </div>
                                <x-status-badge :type="$lb['type']" :label="$lb['label']" />
                            </div>
                            <p class="text-xs text-slate-700 dark:text-slate-300 leading-relaxed whitespace-pre-line">{{ $log->progress_notes }}</p>
                            @if($log->attachment_url)
                                <a href="{{ $log->attachment_url }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 text-xs font-semibold text-blue-600 dark:text-blue-400 hover:underline">
                                    Buka Bukti / Lampiran &nearr;
                                </a>
                            @endif
                            @if($log->supervisor_feedback)
                                <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/50 border-l-4 border-emerald-500 text-xs text-slate-700 dark:text-slate-200">
                                    {{ $log->supervisor_feedback }}
                                </div>
                            @endif

                            @if($canReviewThis)
                                <form method="POST" action="{{ route('capstone.mentoring.review', $log) }}" class="pt-1 flex flex-col sm:flex-row gap-2">
                                    @csrf
                                    <input type="text" name="supervisor_feedback" value="{{ $log->supervisor_feedback }}" placeholder="Tulis umpan balik (opsional)..."
                                           class="flex-1 h-9 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3">
                                    <button type="submit" name="status" value="approved" class="h-9 px-3.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold cursor-pointer">
                                        Setujui
                                    </button>
                                    <button type="submit" name="status" value="revision" class="h-9 px-3.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-white text-xs font-semibold cursor-pointer">
                                        Revisi
                                    </button>
                                </form>
                            @endif
                        </div>
                    @endforeach
                </div>

                @if($logs->hasPages())
                    <div class="px-5 py-4 border-t border-slate-100 dark:border-slate-800">
                        {{ $logs->links() }}
                    </div>
                @endif
            @endif
        </section>
    </div>
</x-app-layout>
