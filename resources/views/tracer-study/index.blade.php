<x-app-layout>
    @section('title', 'Tracer Study & Survei Kepuasan')

    <div
        class="space-y-6"
        x-data="{
            importModalOpen: false,
            copied: false,
            copyEmployerLink() {
                navigator.clipboard.writeText(@js($publicEmployerUrl));
                this.copied = true;
                setTimeout(() => this.copied = false, 2000);
            }
        }"
    >
        @if(session('success'))
            <div class="rounded-2xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60 px-4 py-3 text-sm text-emerald-800 dark:text-emerald-200 flex items-center gap-2.5">
                <svg class="w-5 h-5 shrink-0 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if(session('error'))
            <div class="rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800/60 px-4 py-3 text-sm text-rose-800 dark:text-rose-200 flex items-center gap-2.5">
                <svg class="w-5 h-5 shrink-0 text-rose-600 dark:text-rose-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        {{-- KPI Cards --}}
        <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm">
                <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">Total Responden Tracer</p>
                <p class="text-2xl font-bold text-slate-800 dark:text-slate-100 mt-1">{{ number_format($kpis['total_respondents']) }}</p>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">Mengacu instrumen Kemdiktisaintek</p>
            </div>
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm">
                <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">Keterserapan IKU (F8: 1/3/4)</p>
                <p class="text-2xl font-bold text-emerald-700 dark:text-emerald-400 mt-1">{{ $kpis['iku_absorption_rate'] }}%</p>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">Bekerja, Wirausaha, atau Studi Lanjut</p>
            </div>
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm">
                <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">Rata-rata Masa Tunggu (F502)</p>
                <p class="text-2xl font-bold text-amber-600 dark:text-amber-400 mt-1">{{ $kpis['avg_waiting_months'] }} <span class="text-sm font-semibold">bln</span></p>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">Waktu mendapat kerja / usaha pertama</p>
            </div>
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm">
                <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">Kepuasan Pengguna Lulusan</p>
                <p class="text-2xl font-bold text-indigo-700 dark:text-indigo-400 mt-1">{{ number_format($kpis['employer_avg_score'], 2) }} <span class="text-sm font-semibold">/ 4.00</span></p>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">Dari {{ number_format($kpis['employer_count']) }} penilaian pengguna</p>
            </div>
        </section>

        {{-- Charts --}}
        <section class="grid grid-cols-1 lg:grid-cols-3 gap-5">
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
                <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100 mb-3">Status Lulusan (F8)</h2>
                <div class="h-56"><canvas id="tracerF8Chart"></canvas></div>
            </div>
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
                <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100 mb-3">Keeratan Bidang Studi (F14)</h2>
                <div class="h-56"><canvas id="tracerF14Chart"></canvas></div>
            </div>
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
                <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100 mb-3">Skor Kepuasan Pengguna (7 Aspek)</h2>
                <div class="h-56"><canvas id="tracerEmployerChart"></canvas></div>
            </div>
        </section>

        {{-- Main 2-Tier Table Section --}}
        <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
            {{-- Tier 1 --}}
            <div class="px-5 py-5 sm:px-6 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div>
                    <div class="flex flex-wrap items-center gap-2 mb-1.5">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60">
                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                            Standar Kemdiktisaintek
                        </span>
                        @if($activePeriod)
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60">
                                Periode Aktif: {{ $activePeriod->name }}
                            </span>
                        @endif
                    </div>
                    <h1 class="text-base sm:text-xl font-bold text-slate-800 dark:text-slate-100 tracking-tight">Rekapitulasi Tracer Study Alumni</h1>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                        Pelacakan lulusan berbasis variabel F8, F502, F505, F14, dan F15 yang siap diekspor ke portal tracerstudy.kemdiktisaintek.go.id.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                    <button type="button" @click="copyEmployerLink()"
                            class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-1.5 cursor-pointer">
                        <svg class="w-4 h-4 text-indigo-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                        <span x-text="copied ? 'Tautan Disalin!' : 'Salin Link Survei Pengguna'"></span>
                    </button>

                    <a href="{{ route('tracer-study.employer-surveys') }}"
                       class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-1.5">
                        <span>Survei Pengguna (LKPS)</span>
                    </a>

                    @if($user->role === 'mahasiswa')
                        <a href="{{ route('tracer-study.questionnaire') }}"
                           class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm inline-flex items-center gap-1.5">
                            <span>{{ $myResponse ? 'Perbarui Kuesioner Saya' : 'Isi Kuesioner Tracer' }}</span>
                        </a>
                    @endif

                    @if($canManage)
                        <button type="button" @click="importModalOpen = true"
                                class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm inline-flex items-center gap-1.5 cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                            <span>Import Excel Dikti</span>
                        </button>
                    @endif
                </div>
            </div>

            {{-- Tier 2: Filter & Export --}}
            <div class="px-5 py-3.5 sm:px-6 border-t border-slate-100 dark:border-slate-800 bg-slate-50/60 dark:bg-slate-800/40 flex flex-col xl:flex-row xl:items-center justify-between gap-3">
                <form method="GET" action="{{ route('tracer-study.index') }}" class="flex flex-wrap items-center gap-2.5 flex-1">
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari NIM, nama, perusahaan, kota..."
                           class="h-10 w-full sm:w-56 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 box-border">

                    <select name="academic_period_id" onchange="this.form.submit()" class="h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-700 dark:text-slate-200 box-border">
                        <option value="all" @selected($selectedPeriodId === null)>Semua Periode</option>
                        @foreach($periods as $period)
                            <option value="{{ $period->id }}" @selected((int) $selectedPeriodId === (int) $period->id)>{{ $period->name }}</option>
                        @endforeach
                    </select>

                    <select name="survey_year" onchange="this.form.submit()" class="h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-700 dark:text-slate-200 box-border">
                        <option value="">Semua Tahun Survei</option>
                        @foreach($surveyYears as $year)
                            <option value="{{ $year }}" @selected((string) request('survey_year') === (string) $year)>Survei {{ $year }}</option>
                        @endforeach
                    </select>

                    <select name="graduation_year" onchange="this.form.submit()" class="h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-700 dark:text-slate-200 box-border">
                        <option value="">Semua Tahun Lulus</option>
                        @foreach($graduationYears as $year)
                            <option value="{{ $year }}" @selected((string) request('graduation_year') === (string) $year)>Lulus {{ $year }}</option>
                        @endforeach
                    </select>

                    <select name="study_program" onchange="this.form.submit()" class="h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-700 dark:text-slate-200 box-border">
                        <option value="">Semua Prodi</option>
                        @foreach($studyPrograms as $prodi)
                            <option value="{{ $prodi }}" @selected(request('study_program') === $prodi)>{{ $prodi }}</option>
                        @endforeach
                    </select>

                    <select name="f8" onchange="this.form.submit()" class="h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-700 dark:text-slate-200 box-border">
                        <option value="">Semua Status (F8)</option>
                        @foreach(\App\Models\TracerStudyResponse::F8_OPTIONS as $code => $label)
                            <option value="{{ $code }}" @selected((string) request('f8') === (string) $code)>{{ $code }} - {{ $label }}</option>
                        @endforeach
                    </select>

                    <button type="submit" class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold cursor-pointer">
                        Cari
                    </button>
                </form>

                @if($canManage)
                    <div class="flex items-center gap-2 shrink-0">
                        <a href="{{ route('tracer-study.export-excel', request()->query()) }}"
                           class="h-10 px-3.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:hover:bg-emerald-950/60 dark:text-emerald-300 dark:border-emerald-800/60 text-xs font-semibold inline-flex items-center gap-1.5">
                            <span>Excel Kemdikti</span>
                        </a>
                        <a href="{{ route('tracer-study.export-pdf', request()->query()) }}"
                           class="h-10 px-3.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-800 border border-rose-200 dark:bg-rose-950/40 dark:hover:bg-rose-950/60 dark:text-rose-300 dark:border-rose-800/60 text-xs font-semibold inline-flex items-center gap-1.5">
                            <span>PDF</span>
                        </a>
                    </div>
                @endif
            </div>

            {{-- Table --}}
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-y border-slate-200 dark:border-slate-800 bg-slate-50/80 dark:bg-slate-800/60 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                            <th class="px-5 py-3.5">Alumni &amp; Tahun</th>
                            <th class="px-5 py-3.5">Status (F8) &amp; Masa Tunggu</th>
                            <th class="px-5 py-3.5">Instansi &amp; Kesesuaian (F14/F15)</th>
                            <th class="px-5 py-3.5">Status Validasi</th>
                            @if($canManage)
                                <th class="px-5 py-3.5 text-right">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800 text-sm">
                        @forelse($responses as $item)
                            <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-800/40 transition-colors">
                                <td class="px-5 py-4 align-top">
                                    <div class="font-bold text-slate-800 dark:text-slate-100">{{ $item->name }}</div>
                                    <div class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                                        NIM: <span class="font-mono font-semibold">{{ $item->nim }}</span>
                                        @if($item->study_program) &middot; {{ $item->study_program }} @endif
                                    </div>
                                    <div class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">
                                        Survei {{ $item->survey_year }} @if($item->graduation_year) &middot; Lulus {{ $item->graduation_year }} @endif
                                    </div>
                                </td>
                                <td class="px-5 py-4 align-top text-xs">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full font-semibold border bg-blue-50 text-blue-800 border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60">
                                        [{{ $item->f8 }}] {{ $item->f8Label() }}
                                    </span>
                                    <div class="mt-1.5 text-slate-600 dark:text-slate-300">
                                        Masa tunggu (F502): <strong>{{ $item->f502 !== null ? $item->f502 . ' bln' : '-' }}</strong>
                                    </div>
                                    @if($item->f505 !== null)
                                        <div class="text-[11px] text-slate-500 dark:text-slate-400">
                                            Penghasilan (F505): Rp {{ number_format($item->f505, 0, ',', '.') }}
                                        </div>
                                    @endif
                                </td>
                                <td class="px-5 py-4 align-top text-xs">
                                    <div class="font-semibold text-slate-800 dark:text-slate-200">
                                        {{ $item->job_title ?: '-' }} @if($item->company_name) &mdash; {{ $item->company_name }} @endif
                                    </div>
                                    <div class="text-slate-500 dark:text-slate-400 mt-1">
                                        Keeratan (F14): {{ $item->f14Label() }} &middot; Tingkat (F15): {{ $item->f15Label() }}
                                    </div>
                                    @if($item->f5a2 || $item->f5a1)
                                        <div class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">
                                            Lokasi: {{ trim(($item->f5a2 ?? '') . ($item->f5a1 ? ', ' . $item->f5a1 : ''), ', ') }}
                                        </div>
                                    @endif
                                </td>
                                <td class="px-5 py-4 align-top text-xs">
                                    @if($item->status === 'approved')
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full font-semibold border bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60">
                                            Disetujui (Approved)
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full font-semibold border bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60">
                                            Menunggu Verifikasi
                                        </span>
                                    @endif
                                </td>
                                @if($canManage)
                                    <td class="px-5 py-4 align-top text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-1.5">
                                            @if($item->status !== 'approved')
                                                <form action="{{ route('tracer-study.verify', $item) }}" method="POST">
                                                    @csrf
                                                    <button type="submit" class="h-8 px-3 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60 text-xs font-semibold cursor-pointer">
                                                        Setujui
                                                    </button>
                                                </form>
                                            @endif
                                            <form action="{{ route('tracer-study.destroy', $item) }}" method="POST" onsubmit="return confirm('Hapus respon Tracer Study ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="h-8 px-3 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60 text-xs font-semibold cursor-pointer">
                                                    Hapus
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $canManage ? 5 : 4 }}" class="px-5 py-12 text-center text-sm text-slate-500 dark:text-slate-400">
                                    Belum ada data respon Tracer Study.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($responses->hasPages())
                <div class="px-5 py-4 border-t border-slate-100 dark:border-slate-800">
                    {{ $responses->links() }}
                </div>
            @endif
        </section>

        @if($canManage)
            <div x-show="importModalOpen" x-cloak class="fixed inset-0 !mt-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm">
                <div @click.away="importModalOpen = false" class="w-full max-w-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-xl overflow-hidden">
                    <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between">
                        <h3 class="text-base font-bold text-slate-800 dark:text-slate-100">Import Excel Tracer Study (Format Kemdiktisaintek)</h3>
                        <button type="button" @click="importModalOpen = false" class="text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 cursor-pointer">&times;</button>
                    </div>
                    <form action="{{ route('tracer-study.import') }}" method="POST" enctype="multipart/form-data" class="p-6 space-y-4">
                        @csrf
                        <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 text-xs text-slate-600 dark:text-slate-300 space-y-1.5">
                            <p>Mendukung kode kolom standar Kemdiktisaintek (<code>nimhsmsmh</code>, <code>nmmhsmsmh</code>, <code>f8</code>, <code>f502</code>, <code>f505</code>, <code>f14</code>, <code>f15</code>). Data otomatis tersinkronisasi ke Direktori Alumni.</p>
                            <a href="{{ route('tracer-study.import-template') }}" class="inline-flex items-center gap-1.5 text-orange-600 dark:text-orange-400 font-semibold hover:underline">
                                <span>Unduh Template Excel Kemdiktisaintek (.xlsx)</span>
                            </a>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Pilih File (.xlsx, .xls, .csv) *</label>
                            <input type="file" name="file" accept=".xlsx,.xls,.csv" required class="w-full text-xs text-slate-700 dark:text-slate-200 file:mr-3 file:py-2 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-orange-50 file:text-orange-700 hover:file:bg-orange-100">
                        </div>
                        <div class="pt-3 border-t border-slate-100 dark:border-slate-800 flex justify-end gap-2">
                            <button type="button" @click="importModalOpen = false" class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold cursor-pointer">Batal</button>
                            <button type="submit" class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold cursor-pointer">Proses Import</button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    </div>

    @push('scripts')
        <script src="{{ asset('assets/vendor/chartjs/chart.umd.min.js') }}"></script>
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                if (typeof Chart === 'undefined') return;
                const isDark = document.documentElement.classList.contains('dark');
                const tickColor = isDark ? '#94a3b8' : '#475569';
                const gridColor = isDark ? 'rgba(148, 163, 184, 0.12)' : 'rgba(15, 23, 42, 0.08)';

                new Chart(document.getElementById('tracerF8Chart'), {
                    type: 'doughnut',
                    data: {
                        labels: @json($f8Chart['labels']),
                        datasets: [{
                            data: @json($f8Chart['values']),
                            backgroundColor: ['#10b981', '#94a3b8', '#6366f1', '#3b82f6', '#f59e0b'],
                            borderWidth: 0
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: { legend: { position: 'bottom', labels: { color: tickColor, boxWidth: 10, font: { size: 10 } } } }
                    }
                });

                new Chart(document.getElementById('tracerF14Chart'), {
                    type: 'bar',
                    data: {
                        labels: @json($f14Chart['labels']),
                        datasets: [{ data: @json($f14Chart['values']), backgroundColor: '#ea580c', borderRadius: 6 }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: { legend: { display: false } },
                        scales: {
                            x: { ticks: { color: tickColor, font: { size: 10 } }, grid: { display: false } },
                            y: { beginAtZero: true, ticks: { precision: 0, color: tickColor }, grid: { color: gridColor } }
                        }
                    }
                });

                new Chart(document.getElementById('tracerEmployerChart'), {
                    type: 'bar',
                    data: {
                        labels: @json($employerAspectChart['labels']),
                        datasets: [{ data: @json($employerAspectChart['values']), backgroundColor: '#4f46e5', borderRadius: 6 }]
                    },
                    options: {
                        indexAxis: 'y',
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: { legend: { display: false } },
                        scales: {
                            x: { min: 0, max: 4, ticks: { color: tickColor }, grid: { color: gridColor } },
                            y: { ticks: { color: tickColor, font: { size: 10 } }, grid: { display: false } }
                        }
                    }
                });
            });
        </script>
    @endpush
</x-app-layout>
