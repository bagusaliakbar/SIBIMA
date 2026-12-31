<x-app-layout>
    <x-slot name="header">
        <div class="w-full flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <x-breadcrumb :items="[
                    ['label' => 'Portal Modul', 'route' => route('portal.index')],
                    ['label' => 'Bimbingan Capstone Project', 'route' => route('capstone.index')],
                    ['label' => 'Kehadiran & Log Bimbingan', 'route' => null],
                ]" />
                <h1 class="text-xl sm:text-2xl font-bold text-slate-800 dark:text-slate-100 tracking-tight mt-1">
                    Kehadiran &amp; Log Bimbingan
                </h1>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                    @if($isMahasiswa)
                        Isi kehadiran mandiri pada setiap pertemuan bimbingan serta catat dan pantau riwayat log bimbingan kelompok Anda.
                    @else
                        Kelola sesi pertemuan manual, validasi absensi mandiri mahasiswa, ekspor rekap matriks kehadiran, dan pantau log bimbingan lintas tim.
                    @endif
                </p>
            </div>
        </div>
    </x-slot>

    <div x-data="capstoneAttendancePage()" class="w-full pb-12 space-y-6">
        @include('capstone.partials.attendance_mentoring_tabs')
        @if(session('success'))
            <div class="p-4 rounded-2xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60 flex items-center gap-3">
                <span class="w-8 h-8 rounded-full bg-emerald-100 dark:bg-emerald-900/60 text-emerald-700 dark:text-emerald-300 flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" /></svg>
                </span>
                <p class="text-xs sm:text-sm font-semibold text-emerald-800 dark:text-emerald-200">{{ session('success') }}</p>
            </div>
        @endif

        @if($errors->any())
            <div class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800/60 space-y-1">
                <p class="text-xs font-bold text-rose-800 dark:text-rose-200">Mohon periksa kembali:</p>
                <ul class="list-disc list-inside text-xs text-rose-700 dark:text-rose-300 space-y-0.5">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if($isMahasiswa)
            {{-- Mahasiswa View --}}
            @if($periods->isNotEmpty())
                <form method="GET" action="{{ route('capstone.attendance.index') }}" class="flex flex-wrap items-center gap-3 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl px-4 py-3 shadow-sm">
                    <label for="mhs_att_period" class="text-xs font-semibold text-slate-600 dark:text-slate-300">Periode Akademik:</label>
                    <select id="mhs_att_period" name="period_id" onchange="this.form.submit()" class="h-10 min-w-[200px] pl-3.5 pr-9 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-200">
                        @foreach($periods as $p)
                            <option value="{{ $p->id }}" @selected((int) $selectedPeriodId === (int) $p->id)>{{ $p->name }}{{ $p->is_active ? ' (Aktif)' : '' }}</option>
                        @endforeach
                    </select>
                </form>
            @endif

            @if(! $myPlot)
                <section class="p-5 rounded-2xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800/60 flex items-start gap-3">
                    <span class="w-9 h-9 rounded-xl bg-amber-100 dark:bg-amber-900/60 text-amber-700 dark:text-amber-300 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                    </span>
                    <div>
                        <p class="text-sm font-bold text-amber-900 dark:text-amber-200">Anda Belum Terplot ke Kelompok Capstone</p>
                        <p class="text-xs text-amber-800 dark:text-amber-300 mt-0.5">Absensi bimbingan dapat diisi setelah Anda diplot ke kelompok oleh Dosen Pembimbing.</p>
                    </div>
                </section>
            @else
                {{-- Student KPI --}}
                <section class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 sm:p-5 shadow-sm">
                        <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Total Pertemuan</p>
                        <p class="text-2xl font-extrabold text-slate-800 dark:text-slate-100 mt-1 tabular-nums">{{ $studentStats['total_sessions'] }}</p>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">Kelompok {{ $myPlot->group_number }} &middot; {{ $myPlot->role_slot_label }}</p>
                    </div>
                    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 sm:p-5 shadow-sm">
                        <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Hadir Tervalidasi</p>
                        <p class="text-2xl font-extrabold text-emerald-600 dark:text-emerald-400 mt-1 tabular-nums">{{ $studentStats['hadir_approved'] }}</p>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">{{ $studentStats['pending_count'] }} menunggu validasi dosen</p>
                    </div>
                    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 sm:p-5 shadow-sm">
                        <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Persentase Kehadiran</p>
                        <p class="text-2xl font-extrabold text-orange-600 dark:text-orange-400 mt-1 tabular-nums">{{ $studentStats['percentage'] }}%</p>
                        <div class="w-full h-1.5 rounded-full bg-slate-200 dark:bg-slate-700 overflow-hidden mt-2">
                            <div class="h-full rounded-full {{ $studentStats['percentage'] >= 75 ? 'bg-emerald-500' : 'bg-orange-600' }}" style="width: {{ $studentStats['percentage'] }}%"></div>
                        </div>
                    </div>
                </section>

                {{-- Session List --}}
                <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
                    <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800">
                        <h2 class="text-base font-bold text-slate-800 dark:text-slate-100">Daftar Pertemuan Bimbingan</h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                            @if($myGroupProject)
                                Project: <strong class="text-slate-700 dark:text-slate-200">{{ $myGroupProject->title }}</strong>
                            @else
                                Pilih status kehadiran (Hadir / Izin / Sakit) pada sesi yang dibuka.
                            @endif
                        </p>
                    </div>

                    @if($sessions->isEmpty())
                        <div class="p-10 text-center text-xs text-slate-500 dark:text-slate-400">
                            Belum ada sesi pertemuan bimbingan yang dibuka oleh dosen pada periode ini.
                        </div>
                    @else
                        <div class="divide-y divide-slate-100 dark:divide-slate-800">
                            @foreach($sessions as $ses)
                                @php
                                    $att = $myAttendances->get($ses->id);
                                    $canCheckIn = $ses->is_open && (! $att || $att->validation_status !== \App\Models\CapstoneAttendance::VAL_APPROVED);
                                    $selectedStatus = old('status', $att?->status ?? \App\Models\CapstoneAttendance::STATUS_HADIR);
                                @endphp
                                <div class="p-5 space-y-3">
                                    <div class="flex flex-wrap items-start justify-between gap-2">
                                        <div>
                                            <div class="flex flex-wrap items-center gap-2">
                                                <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100">{{ $ses->title }}</h3>
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold border {{ $ses->is_open ? 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60' : 'bg-slate-100 text-slate-600 border-slate-200 dark:bg-slate-800 dark:text-slate-400 dark:border-slate-700' }}">
                                                    {{ $ses->is_open ? 'Dibuka' : 'Ditutup' }}
                                                </span>
                                            </div>
                                            <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">
                                                {{ $ses->session_date ? $ses->session_date->locale('id')->translatedFormat('d F Y') : 'Tanggal belum ditentukan' }}
                                                @if($ses->notes)
                                                    &middot; {{ $ses->notes }}
                                                @endif
                                            </p>
                                        </div>

                                        @if($att)
                                            <div class="flex flex-wrap items-center gap-1.5">
                                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold border {{ $att->status_badge_class }}">{{ $att->status_label }}</span>
                                                @if($att->validation_status === \App\Models\CapstoneAttendance::VAL_APPROVED)
                                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60">
                                                        Tervalidasi
                                                    </span>
                                                @elseif($att->validation_status === \App\Models\CapstoneAttendance::VAL_REJECTED)
                                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-rose-50 text-rose-800 border border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60">
                                                        Ditolak
                                                    </span>
                                                @else
                                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60">
                                                        Menunggu Validasi
                                                    </span>
                                                @endif
                                            </div>
                                        @endif
                                    </div>

                                    @if($att?->validator)
                                        <p class="text-[11px] text-slate-500 dark:text-slate-400">
                                            Divalidasi oleh <strong class="text-slate-700 dark:text-slate-200">{{ $att->validator->name }}</strong>
                                            @if($att->validated_at)
                                                pada {{ $att->validated_at->translatedFormat('d M Y, H:i') }} WIB
                                            @endif
                                            @if($att->notes)
                                                &middot; Catatan: <em>{{ $att->notes }}</em>
                                            @endif
                                        </p>
                                    @endif

                                    @if($canCheckIn)
                                        <form method="POST" action="{{ route('capstone.attendance.check-in', $ses) }}"
                                              x-data="{ st: @js($selectedStatus) }"
                                              class="pt-1 flex flex-col lg:flex-row lg:items-center gap-2.5">
                                            @csrf
                                            <div class="inline-flex flex-wrap items-center gap-1.5">
                                                @foreach($studentStatuses as $stKey => $stLabel)
                                                    <label :class="st === @js($stKey) ? 'border-orange-500 bg-orange-50 text-orange-800 dark:bg-orange-950/40 dark:text-orange-200 ring-2 ring-orange-500/20' : 'border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300'"
                                                           class="h-10 px-3.5 rounded-xl border text-xs font-semibold inline-flex items-center cursor-pointer transition-all">
                                                        <input type="radio" name="status" value="{{ $stKey }}" x-model="st" class="sr-only">
                                                        <span>{{ $stLabel }}</span>
                                                    </label>
                                                @endforeach
                                            </div>
                                            <input type="text" name="notes" value="{{ $att?->notes }}" maxlength="255"
                                                   placeholder="Keterangan opsional (mis. alasan izin/sakit)..."
                                                   class="flex-1 h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 placeholder:text-slate-400">
                                            <button type="submit" class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm shrink-0 cursor-pointer">
                                                {{ $att ? 'Perbarui Absen' : 'Kirim Kehadiran' }}
                                            </button>
                                        </form>
                                    @endif

                                    @if($myGroupProject)
                                        @php $sessionLogs = $mySessionLogs->get($ses->id) ?? collect(); @endphp
                                        <div class="pt-2 border-t border-slate-100 dark:border-slate-800/80 space-y-2">
                                            @if($sessionLogs->isNotEmpty())
                                                @foreach($sessionLogs as $sLog)
                                                    @php $sLb = $sLog->status_badge; @endphp
                                                    <div class="p-3 rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-200/80 dark:border-slate-700/80 space-y-1.5">
                                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                                            <p class="text-xs font-bold text-slate-800 dark:text-slate-100">Catatan Bimbingan: {{ $sLog->topic }}</p>
                                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60">
                                                                Tercatat
                                                            </span>
                                                        </div>
                                                        <p class="text-[11px] text-slate-600 dark:text-slate-300 leading-relaxed line-clamp-2">{{ $sLog->progress_notes }}</p>
                                                        @if($sLog->supervisor_feedback)
                                                            <p class="text-[11px] text-emerald-700 dark:text-emerald-300"><strong>Catatan Dosen:</strong> {{ $sLog->supervisor_feedback }}</p>
                                                        @endif
                                                        <a href="{{ route('capstone.mentoring.index', ['session_id' => $ses->id]) }}" class="text-[11px] font-semibold text-orange-600 dark:text-orange-400 hover:underline inline-flex items-center gap-1">
                                                            <span>Detail Log &rarr;</span>
                                                        </a>
                                                    </div>
                                                @endforeach
                                            @else
                                                <a href="{{ route('capstone.mentoring.index', ['session_id' => $ses->id]) }}"
                                                   class="inline-flex items-center gap-1.5 text-xs font-semibold text-orange-600 dark:text-orange-400 hover:underline">
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" /></svg>
                                                    <span>Catat Hasil Bimbingan {{ $ses->title }}</span>
                                                </a>
                                            @endif
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif
                </section>
            @endif
        @else
            {{-- Dosen / Kaprodi / Admin Matrix View --}}
            <section class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 sm:p-5 shadow-sm">
                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Total Pertemuan</p>
                    <p class="text-2xl font-extrabold text-slate-800 dark:text-slate-100 mt-1 tabular-nums">{{ $stats['total_sessions'] }}</p>
                </div>
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 sm:p-5 shadow-sm">
                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Mahasiswa Terplot</p>
                    <p class="text-2xl font-extrabold text-blue-600 dark:text-blue-400 mt-1 tabular-nums">{{ $stats['total_students'] }}</p>
                </div>
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 sm:p-5 shadow-sm">
                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Menunggu Validasi</p>
                    <p class="text-2xl font-extrabold {{ $stats['pending_validations'] > 0 ? 'text-amber-600 dark:text-amber-400' : 'text-slate-800 dark:text-slate-100' }} mt-1 tabular-nums">{{ $stats['pending_validations'] }}</p>
                </div>
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 sm:p-5 shadow-sm">
                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Sesi Dibuka</p>
                    <p class="text-2xl font-extrabold text-emerald-600 dark:text-emerald-400 mt-1 tabular-nums">{{ $stats['open_sessions'] }}</p>
                </div>
            </section>

            <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
                {{-- Tier 1 --}}
                <div class="p-4 sm:px-6 sm:py-4 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                    <div>
                        <h2 class="text-base font-bold text-slate-800 dark:text-slate-100">Matriks Kehadiran Bimbingan Capstone</h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                            Klik sel pertemuan untuk memvalidasi atau mengubah status kehadiran mahasiswa (Hadir / Izin / Sakit / Tidak Hadir).
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button" @click="showSessionModal = true"
                                class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm inline-flex items-center gap-1.5 cursor-pointer transition-colors">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" /></svg>
                            <span>Tambah Pertemuan</span>
                        </button>
                        <a href="{{ route('capstone.attendance.export', array_filter(['period_id' => $selectedPeriodId], fn ($v) => $v !== null)) }}"
                           class="h-10 px-3.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:hover:bg-emerald-900/50 dark:text-emerald-300 dark:border-emerald-800/60 text-xs font-semibold inline-flex items-center gap-1.5 transition-colors">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                            <span>Export Excel (CSV)</span>
                        </a>
                    </div>
                </div>

                {{-- Tier 2 Toolbar --}}
                <form method="GET" action="{{ route('capstone.attendance.index') }}" class="px-4 sm:px-6 py-3 border-t border-b border-slate-200 dark:border-slate-800 bg-slate-50/60 dark:bg-slate-800/40 flex flex-wrap items-center gap-2.5">
                    <div class="relative w-full sm:w-64">
                        <svg class="w-4 h-4 text-slate-400 pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
                        <input type="text" name="search" value="{{ $search }}" placeholder="Cari nama, NPM, project..."
                               class="w-full h-10 pl-10 pr-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 placeholder:text-slate-400">
                    </div>
                    <select name="period_id" onchange="this.form.submit()" class="h-10 min-w-[180px] pl-3.5 pr-9 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-200">
                        @foreach($periods as $p)
                            <option value="{{ $p->id }}" @selected((int) $selectedPeriodId === (int) $p->id)>{{ $p->name }}{{ $p->is_active ? ' (Aktif)' : '' }}</option>
                        @endforeach
                    </select>
                    <select name="group" onchange="this.form.submit()" class="h-10 min-w-[150px] pl-3.5 pr-9 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-200">
                        <option value="">Semua Kelompok</option>
                        @foreach($availableGroups as $gNum)
                            <option value="{{ $gNum }}" @selected($groupFilter === (string) $gNum)>Kelompok {{ $gNum }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm cursor-pointer">Filter</button>
                    @if($search !== '' || $groupFilter !== '')
                        <a href="{{ route('capstone.attendance.index', array_filter(['period_id' => $selectedPeriodId], fn ($v) => $v !== null)) }}" class="h-10 px-3.5 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center">Reset</a>
                    @endif
                </form>

                {{-- Matrix Table --}}
                @if($groups->isEmpty())
                    <div class="p-12 text-center space-y-2">
                        <p class="text-sm font-bold text-slate-700 dark:text-slate-200">Belum ada kelompok mahasiswa yang diplot</p>
                        <p class="text-xs text-slate-500 dark:text-slate-400">Matriks kehadiran akan terisi otomatis setelah Kaprodi melakukan plotting mahasiswa.</p>
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full border-collapse text-left text-xs">
                            <thead>
                                <tr class="bg-slate-50/90 dark:bg-slate-800/70">
                                    <th class="px-3 py-3 border-b border-r border-slate-200 dark:border-slate-700 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 text-center w-16">Kelompok</th>
                                    <th class="px-3.5 py-3 border-b border-r border-slate-200 dark:border-slate-700 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 min-w-[185px]">Nama</th>
                                    <th class="px-3.5 py-3 border-b border-r border-slate-200 dark:border-slate-700 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 min-w-[200px]">Nama Project</th>
                                    <th class="px-3 py-3 border-b border-r border-slate-200 dark:border-slate-700 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 min-w-[155px]">Role</th>
                                    <th class="px-3.5 py-3 border-b border-r border-slate-200 dark:border-slate-700 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 min-w-[165px]">Environment</th>

                                    @foreach($sessions as $ses)
                                        @php $pendCount = $pendingBySession[$ses->id] ?? 0; @endphp
                                        <th class="px-2.5 py-2.5 border-b border-r border-slate-200 dark:border-slate-700 text-center min-w-[140px] align-top">
                                            <div class="space-y-1.5">
                                                <div class="flex items-start justify-between gap-1">
                                                    <span class="text-[11px] font-bold text-slate-800 dark:text-slate-100 leading-tight text-left">{{ $ses->title }}</span>
                                                    <form method="POST" action="{{ route('capstone.attendance.sessions.destroy', $ses) }}"
                                                          data-confirm="Hapus pertemuan {{ $ses->title }} beserta seluruh data kehadirannya?"
                                                          data-confirm-title="Hapus Pertemuan"
                                                          data-confirm-type="danger"
                                                          data-confirm-button="Ya, Hapus"
                                                          class="inline shrink-0">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" title="Hapus pertemuan" aria-label="Hapus {{ $ses->title }}" class="text-slate-400 hover:text-rose-600 cursor-pointer p-0.5">
                                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                                                        </button>
                                                    </form>
                                                </div>
                                                @if($ses->session_date)
                                                    <p class="text-[10px] font-normal text-slate-500 dark:text-slate-400 text-left">{{ $ses->session_date->format('d/m/Y') }}</p>
                                                @endif
                                                <div class="flex flex-wrap items-center gap-1">
                                                    <form method="POST" action="{{ route('capstone.attendance.sessions.toggle', $ses) }}" class="inline">
                                                        @csrf
                                                        <button type="submit" class="px-1.5 py-0.5 rounded text-[9px] font-bold border cursor-pointer {{ $ses->is_open ? 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60' : 'bg-slate-100 text-slate-600 border-slate-200 dark:bg-slate-800 dark:text-slate-400 dark:border-slate-700' }}">
                                                            {{ $ses->is_open ? 'Dibuka' : 'Ditutup' }}
                                                        </button>
                                                    </form>
                                                    @if($pendCount > 0)
                                                        <form method="POST" action="{{ route('capstone.attendance.sessions.approve-all', $ses) }}" class="inline">
                                                            @csrf
                                                            <button type="submit" class="px-1.5 py-0.5 rounded text-[9px] font-bold bg-orange-600 hover:bg-orange-700 text-white cursor-pointer" title="Validasi seluruh kehadiran pending pada sesi ini">
                                                                ACC ({{ $pendCount }})
                                                            </button>
                                                        </form>
                                                    @endif
                                                </div>
                                            </div>
                                        </th>
                                    @endforeach

                                    <th class="px-3 py-3 border-b border-slate-200 dark:border-slate-700 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 text-center min-w-[95px]">Rekap</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                                @foreach($groups as $groupNumber => $groupPlots)
                                    @php
                                        $proj = $projectsByGroup->get($groupNumber);
                                        $rowspan = $groupPlots->count();
                                        $envLabel = $proj?->has_tech_stack
                                            ? collect([$proj->tech_languages, $proj->tech_frameworks, $proj->tech_databases])->filter()->implode(' + ')
                                            : '-';
                                    @endphp
                                    @foreach($groupPlots as $idx => $plot)
                                        @php
                                            $hadirApproved = 0;
                                            foreach ($sessions as $s) {
                                                $a = $attendanceMap[$plot->student_id][$s->id] ?? null;
                                                if ($a && $a->status === \App\Models\CapstoneAttendance::STATUS_HADIR && $a->validation_status === \App\Models\CapstoneAttendance::VAL_APPROVED) {
                                                    $hadirApproved++;
                                                }
                                            }
                                            $pct = $sessions->count() > 0 ? (int) round(($hadirApproved / $sessions->count()) * 100) : 0;
                                        @endphp
                                        <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-800/30 {{ $idx === 0 ? 'border-t-2 border-slate-300 dark:border-slate-700' : '' }}">
                                            <td class="px-3 py-2.5 border-r border-slate-200 dark:border-slate-800 text-center font-bold text-slate-700 dark:text-slate-200 tabular-nums">
                                                {{ $groupNumber }}
                                            </td>
                                            <td class="px-3.5 py-2.5 border-r border-slate-200 dark:border-slate-800">
                                                <p class="font-semibold text-slate-800 dark:text-slate-100 leading-snug">{{ $plot->student?->name ?? '-' }}</p>
                                                <p class="text-[10px] font-mono text-slate-400">{{ $plot->student?->identifier ?? '-' }}</p>
                                            </td>
                                            @if($idx === 0)
                                                @php $groupLogs = $logsByGroup->get($groupNumber) ?? collect(); @endphp
                                                <td rowspan="{{ $rowspan }}" class="px-3.5 py-2.5 border-r border-slate-200 dark:border-slate-800 bg-slate-50/40 dark:bg-slate-800/20 align-middle space-y-2">
                                                    <p class="font-medium text-slate-700 dark:text-slate-200 leading-relaxed">{{ $proj?->title ?? 'Belum diisi' }}</p>
                                                    @if($proj)
                                                        <div class="space-y-1.5 pt-1">
                                                            <a href="{{ route('capstone.projects.show', ['project' => $proj, 'tab' => 'logs']) }}"
                                                               class="inline-flex items-center gap-1 text-[10px] font-bold text-blue-700 dark:text-blue-300 hover:underline">
                                                                <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2" /></svg>
                                                                <span>{{ $groupLogs->count() }} Catatan Bimbingan</span>
                                                            </a>
                                                            @if($groupLogs->isNotEmpty())
                                                                <div class="flex flex-wrap gap-1">
                                                                    @foreach($groupLogs->take(4) as $gLog)
                                                                        @php
                                                                            $gLogPayload = [
                                                                                'team_name' => (string) $proj->team_name,
                                                                                'session_title' => (string) ($gLog->attendanceSession?->title ?? $gLog->session_date?->translatedFormat('d M Y') ?? 'Log'),
                                                                                'milestone' => (string) $gLog->milestone_label,
                                                                                'topic' => (string) $gLog->topic,
                                                                                'progress_notes' => (string) $gLog->progress_notes,
                                                                                'next_plan' => (string) ($gLog->next_plan ?? ''),
                                                                                'feedback' => (string) ($gLog->supervisor_feedback ?? ''),
                                                                                'submitter' => (string) ($gLog->submitter?->name ?? '-'),
                                                                                'status_label' => 'Tercatat',
                                                                                'detail_url' => route('capstone.projects.show', ['project' => $proj, 'tab' => 'logs']),
                                                                            ];
                                                                        @endphp
                                                                        <button
                                                                            type="button"
                                                                            @click="openNoteModal(@js($gLogPayload))"
                                                                            class="px-1.5 py-0.5 rounded bg-blue-50 hover:bg-blue-100 text-blue-800 border border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60 text-[9px] font-semibold cursor-pointer truncate max-w-[160px]"
                                                                            title="Lihat catatan: {{ $gLog->topic }}"
                                                                        >
                                                                            {{ $gLog->attendanceSession?->title ?? \Illuminate\Support\Str::limit($gLog->topic, 18) }}
                                                                        </button>
                                                                    @endforeach
                                                                </div>
                                                            @endif
                                                        </div>
                                                    @endif
                                                </td>
                                            @endif
                                            <td class="px-3 py-2.5 border-r border-slate-200 dark:border-slate-800 text-slate-600 dark:text-slate-300">
                                                {{ $plot->role_slot_label }}
                                            </td>
                                            @if($idx === 0)
                                                <td rowspan="{{ $rowspan }}" class="px-3.5 py-2.5 border-r border-slate-200 dark:border-slate-800 bg-slate-50/40 dark:bg-slate-800/20 align-middle text-slate-600 dark:text-slate-300 font-medium leading-relaxed">
                                                    {{ $envLabel }}
                                                </td>
                                            @endif

                                            @foreach($sessions as $ses)
                                                @php
                                                    $att = $attendanceMap[$plot->student_id][$ses->id] ?? null;
                                                    $cellPayload = [
                                                        'session_id' => (int) $ses->id,
                                                        'session_title' => (string) $ses->title,
                                                        'student_id' => (int) $plot->student_id,
                                                        'student_name' => (string) ($plot->student?->name ?? '-'),
                                                        'status' => $att?->status ?? \App\Models\CapstoneAttendance::STATUS_HADIR,
                                                        'validation_status' => $att?->validation_status === \App\Models\CapstoneAttendance::VAL_REJECTED ? 'rejected' : 'approved',
                                                        'notes' => (string) ($att?->notes ?? ''),
                                                    ];
                                                @endphp
                                                <td class="p-1.5 border-r border-slate-200 dark:border-slate-800 text-center align-middle">
                                                    <button
                                                        type="button"
                                                        @click="openRecordModal(@js($cellPayload))"
                                                        class="w-full min-h-[38px] px-2 py-1 rounded-lg border text-[11px] font-semibold transition-colors cursor-pointer flex flex-col items-center justify-center gap-0.5 {{ $att ? $att->status_badge_class : 'border-dashed border-slate-200 dark:border-slate-700 text-slate-400 hover:border-orange-400 hover:text-orange-600' }}"
                                                    >
                                                        <span>{{ $att ? $att->status_label : '-' }}</span>
                                                        @if($att && $att->validation_status === \App\Models\CapstoneAttendance::VAL_PENDING)
                                                            <span class="text-[9px] font-bold uppercase tracking-wide text-amber-700 dark:text-amber-300">Pending</span>
                                                        @elseif($att && $att->validation_status === \App\Models\CapstoneAttendance::VAL_REJECTED)
                                                            <span class="text-[9px] font-bold uppercase tracking-wide text-rose-700 dark:text-rose-300">Ditolak</span>
                                                        @endif
                                                    </button>
                                                </td>
                                            @endforeach

                                            <td class="px-3 py-2.5 text-center whitespace-nowrap tabular-nums">
                                                <p class="font-bold {{ $pct >= 75 ? 'text-emerald-700 dark:text-emerald-400' : 'text-slate-700 dark:text-slate-200' }}">{{ $pct }}%</p>
                                                <p class="text-[10px] text-slate-500 dark:text-slate-400">{{ $hadirApproved }}/{{ $sessions->count() }}</p>
                                            </td>
                                        </tr>
                                    @endforeach
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>

            {{-- Modal: Tambah Pertemuan Manual --}}
            <div x-show="showSessionModal" x-cloak @keydown.escape.window="showSessionModal = false"
                 class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs"
                 role="dialog" aria-modal="true" aria-labelledby="add-session-title">
                <div @click.outside="showSessionModal = false" class="w-full max-w-md bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-xl overflow-hidden">
                    <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between gap-3">
                        <h3 id="add-session-title" class="text-base font-bold text-slate-800 dark:text-slate-100">Tambah Pertemuan Bimbingan</h3>
                        <button type="button" @click="showSessionModal = false" aria-label="Tutup modal" class="w-8 h-8 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 dark:hover:text-slate-200 dark:hover:bg-slate-800 flex items-center justify-center cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                        </button>
                    </div>
                    <form method="POST" action="{{ route('capstone.attendance.sessions.store') }}" class="p-5 space-y-4">
                        @csrf
                        <input type="hidden" name="academic_period_id" value="{{ $selectedPeriodId }}">
                        <div>
                            <label for="ses_title" class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1.5">Nama Pertemuan <span class="text-rose-600">*</span></label>
                            <input id="ses_title" type="text" name="title" required maxlength="120" placeholder="Contoh: Bimbingan ke-1 atau UTS"
                                   class="w-full h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs sm:text-sm text-slate-800 dark:text-slate-100">
                        </div>
                        <div>
                            <label for="ses_date" class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1.5">Tanggal Pertemuan (Opsional)</label>
                            <input id="ses_date" type="date" name="session_date" value="{{ now()->toDateString() }}"
                                   class="w-full h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs sm:text-sm text-slate-800 dark:text-slate-100">
                        </div>
                        <div>
                            <label for="ses_notes" class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1.5">Catatan Singkat (Opsional)</label>
                            <input id="ses_notes" type="text" name="notes" maxlength="255" placeholder="Mis. Review BAB 1-2 atau Demo Progress"
                                   class="w-full h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs sm:text-sm text-slate-800 dark:text-slate-100">
                        </div>
                        <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-700 dark:text-slate-200 cursor-pointer">
                            <input type="checkbox" name="is_open" value="1" checked class="rounded border-slate-300 text-orange-600 focus:ring-orange-500">
                            <span>Buka absensi mandiri mahasiswa sekarang</span>
                        </label>
                        <div class="pt-2 flex items-center justify-end gap-2">
                            <button type="button" @click="showSessionModal = false" class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold cursor-pointer">Batal</button>
                            <button type="submit" class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm cursor-pointer">Simpan Pertemuan</button>
                        </div>
                    </form>
                </div>
            </div>

            {{-- Modal: Validasi / Ubah Kehadiran Mahasiswa --}}
            <div x-show="showRecordModal" x-cloak @keydown.escape.window="showRecordModal = false"
                 class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs"
                 role="dialog" aria-modal="true" aria-labelledby="rec-modal-title">
                <div @click.outside="showRecordModal = false" class="w-full max-w-md bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-xl overflow-hidden">
                    <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between gap-3">
                        <div>
                            <h3 id="rec-modal-title" class="text-base font-bold text-slate-800 dark:text-slate-100">Validasi / Ubah Kehadiran</h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5" x-text="rec.student_name + ' · ' + rec.session_title"></p>
                        </div>
                        <button type="button" @click="showRecordModal = false" aria-label="Tutup modal" class="w-8 h-8 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 dark:hover:text-slate-200 dark:hover:bg-slate-800 flex items-center justify-center cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                        </button>
                    </div>
                    <form method="POST" action="{{ route('capstone.attendance.record') }}" class="p-5 space-y-4">
                        @csrf
                        <input type="hidden" name="session_id" :value="rec.session_id">
                        <input type="hidden" name="student_id" :value="rec.student_id">
                        <div>
                            <label for="rec_status" class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1.5">Status Kehadiran</label>
                            <select id="rec_status" name="status" x-model="rec.status" class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs sm:text-sm text-slate-800 dark:text-slate-100">
                                @foreach($statuses as $k => $lbl)
                                    <option value="{{ $k }}">{{ $lbl }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="rec_val_status" class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1.5">Keputusan Validasi</label>
                            <select id="rec_val_status" name="validation_status" x-model="rec.validation_status" class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs sm:text-sm text-slate-800 dark:text-slate-100">
                                <option value="approved">Tervalidasi (Disetujui)</option>
                                <option value="rejected">Ditolak</option>
                            </select>
                        </div>
                        <div>
                            <label for="rec_notes" class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1.5">Catatan (Opsional)</label>
                            <input id="rec_notes" type="text" name="notes" x-model="rec.notes" maxlength="255" placeholder="Catatan validasi atau keterangan..."
                                   class="w-full h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs sm:text-sm text-slate-800 dark:text-slate-100">
                        </div>
                        <div class="pt-2 flex items-center justify-end gap-2">
                            <button type="button" @click="showRecordModal = false" class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold cursor-pointer">Batal</button>
                            <button type="submit" class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm cursor-pointer">Simpan Validasi</button>
                        </div>
                    </form>
                </div>
            </div>

            {{-- Modal: Preview Catatan Hasil Bimbingan --}}
            <div x-show="showNoteModal" x-cloak @keydown.escape.window="showNoteModal = false"
                 class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs"
                 role="dialog" aria-modal="true" aria-labelledby="note-modal-title">
                <div @click.outside="showNoteModal = false" class="w-full max-w-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-xl overflow-hidden">
                    <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between gap-3">
                        <div>
                            <h3 id="note-modal-title" class="text-base font-bold text-slate-800 dark:text-slate-100">Catatan Hasil Bimbingan</h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5" x-text="note.team_name + ' · ' + note.session_title"></p>
                        </div>
                        <button type="button" @click="showNoteModal = false" aria-label="Tutup modal" class="w-8 h-8 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 dark:hover:text-slate-200 dark:hover:bg-slate-800 flex items-center justify-center cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                        </button>
                    </div>
                    <div class="p-5 space-y-3 text-xs">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-teal-50 text-teal-700 border border-teal-200 dark:bg-teal-950/40 dark:text-teal-300 dark:border-teal-800/60" x-text="note.milestone"></span>
                            <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300" x-text="note.status_label"></span>
                        </div>
                        <div>
                            <p class="font-bold text-sm text-slate-800 dark:text-slate-100" x-text="note.topic"></p>
                            <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5" x-text="'Dicatat oleh ' + note.submitter"></p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-200/80 dark:border-slate-700/80">
                            <p class="text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400 mb-1">Progres / Hasil Bimbingan</p>
                            <p class="text-slate-700 dark:text-slate-200 whitespace-pre-line leading-relaxed" x-text="note.progress_notes"></p>
                        </div>
                        <div x-show="note.next_plan" class="p-3.5 rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-200/80 dark:border-slate-700/80">
                            <p class="text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400 mb-1">Rencana Selanjutnya</p>
                            <p class="text-slate-700 dark:text-slate-200 whitespace-pre-line leading-relaxed" x-text="note.next_plan"></p>
                        </div>
                        <div x-show="note.feedback" class="p-3.5 rounded-xl bg-emerald-50/60 dark:bg-emerald-950/30 border-l-4 border-emerald-500">
                            <p class="text-[10px] font-bold uppercase text-emerald-700 dark:text-emerald-300 mb-1">Catatan Dosen</p>
                            <p class="text-slate-700 dark:text-slate-200 whitespace-pre-line leading-relaxed" x-text="note.feedback"></p>
                        </div>
                        <div class="pt-2 flex items-center justify-end gap-2">
                            <button type="button" @click="showNoteModal = false" class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold cursor-pointer">Tutup</button>
                            <a :href="note.detail_url" class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold inline-flex items-center shadow-sm">Buka Detail Log &rarr;</a>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </div>

    <script>
        function capstoneAttendancePage() {
            return {
                showSessionModal: false,
                showRecordModal: false,
                showNoteModal: false,
                rec: {
                    session_id: '',
                    session_title: '',
                    student_id: '',
                    student_name: '',
                    status: 'hadir',
                    validation_status: 'approved',
                    notes: '',
                },
                note: {
                    team_name: '',
                    session_title: '',
                    milestone: '',
                    topic: '',
                    progress_notes: '',
                    next_plan: '',
                    feedback: '',
                    submitter: '',
                    status_label: '',
                    detail_url: '#',
                },

                openRecordModal(payload) {
                    this.rec = { ...payload };
                    this.showRecordModal = true;
                },

                openNoteModal(payload) {
                    this.note = { ...payload };
                    this.showNoteModal = true;
                },
            };
        }
    </script>
</x-app-layout>
