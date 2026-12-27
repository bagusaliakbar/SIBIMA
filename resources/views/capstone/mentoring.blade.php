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
                    @if($user->role === 'mahasiswa')
                        Catat hasil bimbingan kelompok dan pantau seluruh riwayat bimbingan Capstone Project.
                    @else
                        Riwayat catatan hasil bimbingan milestone lintas tim Capstone Project.
                    @endif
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

        @if($errors->any())
            <div class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800/60 space-y-1">
                <p class="text-xs font-bold text-rose-800 dark:text-rose-200">Mohon periksa kembali isian log bimbingan:</p>
                <ul class="list-disc list-inside text-xs text-rose-700 dark:text-rose-300 space-y-0.5">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if($user->role === 'mahasiswa')
            @if($studentProject)
                <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 sm:p-6 shadow-sm">
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-4 pb-3 border-b border-slate-100 dark:border-slate-800">
                        <div>
                            <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100">Tambah Log Bimbingan</h2>
                            <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">{{ $studentProject->team_name }} &mdash; {{ $studentProject->title }}</p>
                        </div>
                    </div>
                    <form method="POST" action="{{ route('capstone.logs.store', $studentProject) }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                        @csrf
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Tanggal Bimbingan <span class="text-rose-600">*</span></label>
                            <input type="date" name="session_date" value="{{ old('session_date', now()->toDateString()) }}" required
                                   class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Sesi Pertemuan (Opsional)</label>
                            <select name="capstone_attendance_session_id" class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3">
                                <option value="">-- Tidak ditautkan --</option>
                                @foreach($sessions as $attSes)
                                    <option value="{{ $attSes->id }}" @selected((string) old('capstone_attendance_session_id', request('session_id')) === (string) $attSes->id)>
                                        {{ $attSes->title }}{{ $attSes->session_date ? ' (' . $attSes->session_date->format('d/m') . ')' : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Milestone <span class="text-rose-600">*</span></label>
                            <select name="milestone" required class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3">
                                @foreach(\App\Models\CapstoneProject::MILESTONES as $k => $lbl)
                                    <option value="{{ $k }}" @selected(old('milestone') === $k)>{{ $lbl }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Topik / Bahasan <span class="text-rose-600">*</span></label>
                            <input type="text" name="topic" value="{{ old('topic') }}" required placeholder="Mis. Review ERD dan wireframe dashboard"
                                   class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3.5">
                        </div>
                        <div class="sm:col-span-2 lg:col-span-2">
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Progres / Hasil Bimbingan <span class="text-rose-600">*</span></label>
                            <textarea name="progress_notes" rows="2" required placeholder="Ringkas hasil diskusi dan progres tim..."
                                      class="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 p-3">{{ old('progress_notes') }}</textarea>
                        </div>
                        <div class="sm:col-span-2 lg:col-span-2">
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Rencana Selanjutnya</label>
                            <textarea name="next_plan" rows="2" placeholder="Target pengerjaan sampai sesi berikutnya..."
                                      class="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 p-3">{{ old('next_plan') }}</textarea>
                        </div>
                        <div class="sm:col-span-2 lg:col-span-3">
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Link Bukti / Dokumen (Opsional)</label>
                            <input type="url" name="attachment_url" value="{{ old('attachment_url') }}" placeholder="https://drive.google.com/..."
                                   class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3.5">
                        </div>
                        <div class="flex items-end">
                            <button type="submit" class="w-full h-10 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm cursor-pointer">
                                Simpan Log Bimbingan
                            </button>
                        </div>
                    </form>
                </section>
            @else
                <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-6 text-center space-y-2 shadow-sm">
                    <p class="text-sm font-bold text-slate-800 dark:text-slate-100">Proyek Tim Belum Terdaftar</p>
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        Pastikan proyek kelompok Anda sudah diinput melalui menu <strong>Kelompok Capstone</strong> untuk dapat menambahkan log bimbingan.
                    </p>
                    <a href="{{ route('capstone.groups.index') }}" class="h-9 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold inline-flex items-center shadow-sm">
                        Buka Kelompok Capstone
                    </a>
                </section>
            @endif
        @endif

        <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
            <div class="px-5 py-4 sm:px-6 border-b border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100">Daftar Log Bimbingan</h2>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">Total {{ $logs->total() }} catatan hasil bimbingan tim</p>
                </div>
                <div class="flex flex-wrap items-center gap-2 text-xs">
                    <form method="GET" action="{{ route('capstone.mentoring.index') }}" class="flex items-center gap-2">
                        <select name="session_id" onchange="this.form.submit()" class="h-9 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-200 px-3">
                            <option value="">Semua Pertemuan</option>
                            @foreach($sessions as $ses)
                                <option value="{{ $ses->id }}" @selected((string) $sessionFilter === (string) $ses->id)>{{ $ses->title }}</option>
                            @endforeach
                        </select>
                    </form>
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
                                        @if($user->role === 'mahasiswa')
                                            <span class="text-xs font-bold text-orange-600 dark:text-orange-400">
                                                {{ $log->project?->team_name ?? 'Tim' }}
                                            </span>
                                        @else
                                            <a href="{{ route('capstone.projects.show', ['project' => $log->project, 'tab' => 'logs']) }}"
                                               class="text-xs font-bold text-orange-600 dark:text-orange-400 hover:underline">
                                                {{ $log->project?->team_name ?? 'Tim' }}
                                            </a>
                                        @endif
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
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60 shrink-0">
                                    Tercatat
                                </span>
                            </div>
                            <p class="text-xs text-slate-700 dark:text-slate-300 leading-relaxed whitespace-pre-line">{{ $log->progress_notes }}</p>
                            @if($log->next_plan)
                                <p class="text-xs text-slate-600 dark:text-slate-400"><strong>Rencana selanjutnya:</strong> {{ $log->next_plan }}</p>
                            @endif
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
