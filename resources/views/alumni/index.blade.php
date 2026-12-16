<x-app-layout>
    @section('title', 'Direktori & Pengelolaan Alumni')

    <div
        class="space-y-6"
        x-data="{
            addModalOpen: false,
            editModalOpen: false,
            importModalOpen: false,
            editAction: '',
            editForm: {
                nim: '',
                name: '',
                study_program: '',
                entry_year: '',
                graduation_year: '',
                gpa: '',
                predicate: '',
                thesis_title: '',
                email: '',
                phone_number: '',
                current_city: '',
                employment_status: 'working',
                company_name: '',
                job_title: '',
                industry_sector: '',
                company_scale: '',
                field_relevance: '',
                waiting_period_months: '',
                linkedin_url: '',
                portfolio_url: '',
                is_public_contact: false
            },
            openEdit(item) {
                this.editAction = '{{ url('/alumni') }}/' + item.id;
                this.editForm = {
                    nim: item.nim || '',
                    name: item.name || '',
                    study_program: item.study_program || '',
                    entry_year: item.entry_year || '',
                    graduation_year: item.graduation_year || '',
                    gpa: item.gpa || '',
                    predicate: item.predicate || '',
                    thesis_title: item.thesis_title || '',
                    email: item.email || '',
                    phone_number: item.phone_number || '',
                    current_city: item.current_city || '',
                    employment_status: item.employment_status || 'other',
                    company_name: item.company_name || '',
                    job_title: item.job_title || '',
                    industry_sector: item.industry_sector || '',
                    company_scale: item.company_scale || '',
                    field_relevance: item.field_relevance || '',
                    waiting_period_months: item.waiting_period_months ?? '',
                    linkedin_url: item.linkedin_url || '',
                    portfolio_url: item.portfolio_url || '',
                    is_public_contact: Boolean(item.is_public_contact)
                };
                this.editModalOpen = true;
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

        @if($errors->any())
            <div class="rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800/60 px-4 py-3 text-sm text-rose-800 dark:text-rose-200">
                <p class="font-semibold mb-1">Periksa kembali data yang diinput:</p>
                <ul class="list-disc list-inside text-xs space-y-0.5">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- KPI Summary Cards --}}
        <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm">
                <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">Total Alumni Terdata</p>
                <p class="text-2xl font-bold text-slate-800 dark:text-slate-100 mt-1">{{ number_format($kpis['total_alumni']) }}</p>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">Sesuai filter aktif saat ini</p>
            </div>
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm">
                <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">Terserap (Kerja / Usaha / Studi)</p>
                <p class="text-2xl font-bold text-emerald-700 dark:text-emerald-400 mt-1">{{ $kpis['absorption_rate'] }}%</p>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">{{ number_format($kpis['absorbed_count']) }} alumni terlacak aktif</p>
            </div>
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm">
                <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">Rata-rata Masa Tunggu</p>
                <p class="text-2xl font-bold text-indigo-700 dark:text-indigo-400 mt-1">{{ $kpis['avg_waiting_months'] }} <span class="text-sm font-semibold">bln</span></p>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">Waktu tunggu kerja pertama</p>
            </div>
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm">
                <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">Kesesuaian Bidang Tinggi</p>
                <p class="text-2xl font-bold text-orange-600 dark:text-orange-400 mt-1">{{ $kpis['high_relevance_rate'] }}%</p>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">Selaras dengan bidang ilmu</p>
            </div>
        </section>

        {{-- 2-Tier Directory Header & Table --}}
        <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
            {{-- Tier 1 --}}
            <div class="px-5 py-5 sm:px-6 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div>
                    <div class="flex flex-wrap items-center gap-2 mb-1.5">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-indigo-50 text-indigo-800 border border-indigo-200 dark:bg-indigo-950/40 dark:text-indigo-300 dark:border-indigo-800/60">
                            <span class="w-1.5 h-1.5 rounded-full bg-indigo-500"></span>
                            Pengelolaan Alumni
                        </span>
                    </div>
                    <h1 class="text-base sm:text-xl font-bold text-slate-800 dark:text-slate-100 tracking-tight">Direktori &amp; Jejaring Alumni</h1>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                        Basis data lulusan terintegrasi yudisium, pelacakan karier, dan sebaran alumni Fasilkom UNSUB.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                    <a href="{{ route('alumni.analytics') }}"
                       class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-1.5">
                        <svg class="w-4 h-4 text-indigo-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                        <span>Analitik</span>
                    </a>

                    @if($user->role === 'mahasiswa')
                        <a href="{{ route('alumni.my-profile') }}"
                           class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm inline-flex items-center gap-1.5">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                            <span>{{ $myProfile ? 'Perbarui Profil Karier' : 'Lengkapi Profil Karier' }}</span>
                        </a>
                    @endif

                    @if($canManage)
                        <form action="{{ route('alumni.sync-graduates') }}" method="POST" class="inline">
                            @csrf
                            <button type="submit"
                                    class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-1.5 cursor-pointer">
                                <svg class="w-4 h-4 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                <span>Sinkronkan Lulusan</span>
                            </button>
                        </form>
                        <button type="button" @click="importModalOpen = true"
                                class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-1.5 cursor-pointer">
                            <svg class="w-4 h-4 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                            <span>Import Excel</span>
                        </button>
                        <button type="button" @click="addModalOpen = true"
                                class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm inline-flex items-center gap-1.5 cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                            <span>Tambah Alumni</span>
                        </button>
                    @endif
                </div>
            </div>

            {{-- Tier 2: Filter Toolbar --}}
            <div class="px-5 py-3.5 sm:px-6 border-t border-slate-100 dark:border-slate-800 bg-slate-50/60 dark:bg-slate-800/40 flex flex-col xl:flex-row xl:items-center justify-between gap-3">
                <form method="GET" action="{{ route('alumni.index') }}" class="flex flex-wrap items-center gap-2.5 flex-1">
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari NIM, nama, perusahaan, kota..."
                           class="h-10 w-full sm:w-64 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 focus:ring-2 focus:ring-orange-500/30 focus:border-orange-500 box-border">

                    <select name="graduation_year" onchange="this.form.submit()"
                            class="h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-700 dark:text-slate-200 box-border">
                        <option value="">Semua Tahun Lulus</option>
                        @foreach($graduationYears as $year)
                            <option value="{{ $year }}" @selected((string) request('graduation_year') === (string) $year)>Lulus {{ $year }}</option>
                        @endforeach
                    </select>

                    <select name="entry_year" onchange="this.form.submit()"
                            class="h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-700 dark:text-slate-200 box-border">
                        <option value="">Semua Angkatan</option>
                        @foreach($entryYears as $year)
                            <option value="{{ $year }}" @selected((string) request('entry_year') === (string) $year)>Angkatan {{ $year }}</option>
                        @endforeach
                    </select>

                    <select name="study_program" onchange="this.form.submit()"
                            class="h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-700 dark:text-slate-200 box-border">
                        <option value="">Semua Prodi</option>
                        @foreach($studyPrograms as $prodi)
                            <option value="{{ $prodi }}" @selected(request('study_program') === $prodi)>{{ $prodi }}</option>
                        @endforeach
                    </select>

                    <select name="employment_status" onchange="this.form.submit()"
                            class="h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-700 dark:text-slate-200 box-border">
                        <option value="">Semua Status Karier</option>
                        @foreach(\App\Models\AlumniProfile::EMPLOYMENT_STATUSES as $key => $label)
                            <option value="{{ $key }}" @selected(request('employment_status') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>

                    <button type="submit"
                            class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold cursor-pointer">
                        Cari
                    </button>

                    @if(request()->hasAny(['q', 'graduation_year', 'entry_year', 'study_program', 'employment_status']))
                        <a href="{{ route('alumni.index') }}" class="h-10 px-3 rounded-xl inline-flex items-center text-xs font-semibold text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-200">
                            Reset
                        </a>
                    @endif
                </form>

                @if($canManage)
                    <div class="flex items-center gap-2 shrink-0">
                        <a href="{{ route('alumni.export-excel', request()->query()) }}"
                           class="h-10 px-3.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:hover:bg-emerald-950/60 dark:text-emerald-300 dark:border-emerald-800/60 text-xs font-semibold inline-flex items-center gap-1.5">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                            <span>Excel</span>
                        </a>
                        <a href="{{ route('alumni.export-pdf', request()->query()) }}"
                           class="h-10 px-3.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-800 border border-rose-200 dark:bg-rose-950/40 dark:hover:bg-rose-950/60 dark:text-rose-300 dark:border-rose-800/60 text-xs font-semibold inline-flex items-center gap-1.5">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                            <span>PDF</span>
                        </a>
                    </div>
                @endif
            </div>

            {{-- Directory Table --}}
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-y border-slate-200 dark:border-slate-800 bg-slate-50/80 dark:bg-slate-800/60 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                            <th class="px-5 py-3.5">Alumni &amp; Akademik</th>
                            <th class="px-5 py-3.5">Status &amp; Karier Saat Ini</th>
                            <th class="px-5 py-3.5">Domisili &amp; Kontak</th>
                            @if($canManage)
                                <th class="px-5 py-3.5 text-right">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800 text-sm">
                        @forelse($alumniList as $item)
                            <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-800/40 transition-colors">
                                <td class="px-5 py-4 align-top">
                                    <div class="font-bold text-slate-800 dark:text-slate-100">{{ $item->name }}</div>
                                    <div class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                                        NIM: <span class="font-mono font-semibold text-slate-700 dark:text-slate-300">{{ $item->nim }}</span>
                                        @if($item->study_program)
                                            &middot; {{ $item->study_program }}
                                        @endif
                                    </div>
                                    <div class="flex flex-wrap items-center gap-2 mt-1.5 text-[11px] text-slate-500 dark:text-slate-400">
                                        @if($item->entry_year)
                                            <span class="px-2 py-0.5 rounded-md bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300">Angkatan {{ $item->entry_year }}</span>
                                        @endif
                                        @if($item->graduation_year)
                                            <span class="px-2 py-0.5 rounded-md bg-indigo-50 dark:bg-indigo-950/40 text-indigo-700 dark:text-indigo-300 font-semibold">Lulus {{ $item->graduation_year }}</span>
                                        @endif
                                        @if($item->gpa !== null)
                                            <span>IPK: <strong class="text-slate-700 dark:text-slate-200">{{ number_format((float) $item->gpa, 2) }}</strong></span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-5 py-4 align-top">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border {{ $item->statusBadgeClass() }}">
                                        {{ $item->statusLabel() }}
                                    </span>
                                    @if($item->company_name || $item->job_title)
                                        <div class="mt-1.5 text-xs font-semibold text-slate-800 dark:text-slate-200">
                                            {{ $item->job_title ?: '-' }}
                                            @if($item->company_name)
                                                <span class="font-normal text-slate-500 dark:text-slate-400">di</span> {{ $item->company_name }}
                                            @endif
                                        </div>
                                    @endif
                                    <div class="flex flex-wrap items-center gap-2 mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                                        @if($item->company_scale)
                                            <span>Skala: {{ \App\Models\AlumniProfile::COMPANY_SCALES[$item->company_scale] ?? $item->company_scale }}</span>
                                        @endif
                                        @if($item->field_relevance)
                                            <span>&middot; Kesesuaian: {{ ucfirst($item->field_relevance) }}</span>
                                        @endif
                                        @if($item->waiting_period_months !== null)
                                            <span>&middot; Masa tunggu: {{ $item->waiting_period_months }} bln</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-5 py-4 align-top text-xs">
                                    @if($item->current_city)
                                        <div class="font-semibold text-slate-700 dark:text-slate-200">{{ $item->current_city }}</div>
                                    @else
                                        <div class="text-slate-400 dark:text-slate-500">Domisili belum diisi</div>
                                    @endif

                                    @if($item->canViewContact($user))
                                        <div class="mt-1 space-y-0.5 text-slate-600 dark:text-slate-300">
                                            @if($item->email)
                                                <div>{{ $item->email }}</div>
                                            @endif
                                            @if($item->phone_number)
                                                <div>{{ $item->phone_number }}</div>
                                            @endif
                                        </div>
                                    @else
                                        <span class="inline-flex items-center mt-1 px-2 py-0.5 rounded-md bg-slate-100 dark:bg-slate-800 text-[11px] text-slate-500 dark:text-slate-400">
                                            Kontak Privat
                                        </span>
                                    @endif

                                    @if($item->linkedin_url || $item->portfolio_url)
                                        <div class="flex items-center gap-2.5 mt-1.5">
                                            @if($item->linkedin_url)
                                                <a href="{{ $item->linkedin_url }}" target="_blank" rel="noopener noreferrer" class="text-blue-600 dark:text-blue-400 hover:underline font-semibold">LinkedIn</a>
                                            @endif
                                            @if($item->portfolio_url)
                                                <a href="{{ $item->portfolio_url }}" target="_blank" rel="noopener noreferrer" class="text-orange-600 dark:text-orange-400 hover:underline font-semibold">Portofolio</a>
                                            @endif
                                        </div>
                                    @endif
                                </td>
                                @if($canManage)
                                    <td class="px-5 py-4 align-top text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-1.5">
                                            <button type="button"
                                                    @click='openEdit(@json($item))'
                                                    class="h-8 px-3 rounded-lg bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold cursor-pointer">
                                                Edit
                                            </button>
                                            <form action="{{ route('alumni.destroy', $item) }}" method="POST" onsubmit="return confirm('Hapus data alumni ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                        class="h-8 px-3 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 dark:bg-rose-950/40 dark:hover:bg-rose-950/60 dark:text-rose-300 dark:border-rose-800/60 text-xs font-semibold cursor-pointer">
                                                    Hapus
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $canManage ? 4 : 3 }}" class="px-5 py-12 text-center text-sm text-slate-500 dark:text-slate-400">
                                    Belum ada data alumni yang sesuai filter.
                                    @if($canManage)
                                        Klik <strong>Sinkronkan Lulusan</strong> atau <strong>Import Excel</strong> untuk mengisi basis data awal.
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($alumniList->hasPages())
                <div class="px-5 py-4 border-t border-slate-100 dark:border-slate-800">
                    {{ $alumniList->links() }}
                </div>
            @endif
        </section>

        @if($canManage)
            {{-- Modal Tambah Alumni --}}
            <div x-show="addModalOpen" x-cloak class="fixed inset-0 !mt-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm">
                <div @click.away="addModalOpen = false" class="w-full max-w-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-xl overflow-hidden max-h-[90vh] flex flex-col">
                    <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between">
                        <h3 class="text-base font-bold text-slate-800 dark:text-slate-100">Tambah Data Alumni</h3>
                        <button type="button" @click="addModalOpen = false" class="text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 cursor-pointer">&times;</button>
                    </div>
                    <form action="{{ route('alumni.store') }}" method="POST" class="p-6 overflow-y-auto space-y-4">
                        @csrf
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">NIM *</label>
                                <input type="text" name="nim" required class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-800 dark:text-slate-100">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Nama Lengkap *</label>
                                <input type="text" name="name" required class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-800 dark:text-slate-100">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Program Studi</label>
                                <input type="text" name="study_program" placeholder="Sistem Informasi" class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-800 dark:text-slate-100">
                            </div>
                            <div class="grid grid-cols-2 gap-2">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Angkatan</label>
                                    <input type="number" name="entry_year" placeholder="2020" class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-800 dark:text-slate-100">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Tahun Lulus</label>
                                    <input type="number" name="graduation_year" placeholder="2024" class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-800 dark:text-slate-100">
                                </div>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Status Karier *</label>
                                <select name="employment_status" required class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-800 dark:text-slate-100">
                                    @foreach(\App\Models\AlumniProfile::EMPLOYMENT_STATUSES as $k => $v)
                                        <option value="{{ $k }}">{{ $v }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Perusahaan / Instansi</label>
                                <input type="text" name="company_name" class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-800 dark:text-slate-100">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Jabatan</label>
                                <input type="text" name="job_title" class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-800 dark:text-slate-100">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Kota Domisili</label>
                                <input type="text" name="current_city" class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-800 dark:text-slate-100">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Email</label>
                                <input type="email" name="email" class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-800 dark:text-slate-100">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">No. HP / WhatsApp</label>
                                <input type="text" name="phone_number" class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-800 dark:text-slate-100">
                            </div>
                        </div>
                        <div class="pt-3 border-t border-slate-100 dark:border-slate-800 flex justify-end gap-2">
                            <button type="button" @click="addModalOpen = false" class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold cursor-pointer">Batal</button>
                            <button type="submit" class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold cursor-pointer">Simpan Alumni</button>
                        </div>
                    </form>
                </div>
            </div>

            {{-- Modal Edit Alumni --}}
            <div x-show="editModalOpen" x-cloak class="fixed inset-0 !mt-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm">
                <div @click.away="editModalOpen = false" class="w-full max-w-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-xl overflow-hidden max-h-[90vh] flex flex-col">
                    <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between">
                        <h3 class="text-base font-bold text-slate-800 dark:text-slate-100">Edit Data Alumni</h3>
                        <button type="button" @click="editModalOpen = false" class="text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 cursor-pointer">&times;</button>
                    </div>
                    <form :action="editAction" method="POST" class="p-6 overflow-y-auto space-y-4">
                        @csrf
                        @method('PUT')
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">NIM *</label>
                                <input type="text" name="nim" x-model="editForm.nim" required class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-800 dark:text-slate-100">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Nama Lengkap *</label>
                                <input type="text" name="name" x-model="editForm.name" required class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-800 dark:text-slate-100">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Program Studi</label>
                                <input type="text" name="study_program" x-model="editForm.study_program" class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-800 dark:text-slate-100">
                            </div>
                            <div class="grid grid-cols-2 gap-2">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Angkatan</label>
                                    <input type="number" name="entry_year" x-model="editForm.entry_year" class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-800 dark:text-slate-100">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Tahun Lulus</label>
                                    <input type="number" name="graduation_year" x-model="editForm.graduation_year" class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-800 dark:text-slate-100">
                                </div>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Status Karier *</label>
                                <select name="employment_status" x-model="editForm.employment_status" required class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-800 dark:text-slate-100">
                                    @foreach(\App\Models\AlumniProfile::EMPLOYMENT_STATUSES as $k => $v)
                                        <option value="{{ $k }}">{{ $v }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Perusahaan / Instansi</label>
                                <input type="text" name="company_name" x-model="editForm.company_name" class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-800 dark:text-slate-100">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Jabatan</label>
                                <input type="text" name="job_title" x-model="editForm.job_title" class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-800 dark:text-slate-100">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Skala Perusahaan</label>
                                <select name="company_scale" x-model="editForm.company_scale" class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-800 dark:text-slate-100">
                                    <option value="">-- Pilih --</option>
                                    @foreach(\App\Models\AlumniProfile::COMPANY_SCALES as $k => $v)
                                        <option value="{{ $k }}">{{ $v }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Kesesuaian Bidang</label>
                                <select name="field_relevance" x-model="editForm.field_relevance" class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-800 dark:text-slate-100">
                                    <option value="">-- Pilih --</option>
                                    @foreach(\App\Models\AlumniProfile::FIELD_RELEVANCES as $k => $v)
                                        <option value="{{ $k }}">{{ $v }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Masa Tunggu (Bulan)</label>
                                <input type="number" name="waiting_period_months" x-model="editForm.waiting_period_months" class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-800 dark:text-slate-100">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Kota Domisili</label>
                                <input type="text" name="current_city" x-model="editForm.current_city" class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-800 dark:text-slate-100">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Email</label>
                                <input type="email" name="email" x-model="editForm.email" class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-800 dark:text-slate-100">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">No. HP / WhatsApp</label>
                                <input type="text" name="phone_number" x-model="editForm.phone_number" class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-800 dark:text-slate-100">
                            </div>
                        </div>
                        <div class="pt-3 border-t border-slate-100 dark:border-slate-800 flex justify-end gap-2">
                            <button type="button" @click="editModalOpen = false" class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold cursor-pointer">Batal</button>
                            <button type="submit" class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold cursor-pointer">Simpan Perubahan</button>
                        </div>
                    </form>
                </div>
            </div>

            {{-- Modal Import Excel --}}
            <div x-show="importModalOpen" x-cloak class="fixed inset-0 !mt-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm">
                <div @click.away="importModalOpen = false" class="w-full max-w-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-xl overflow-hidden">
                    <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between">
                        <h3 class="text-base font-bold text-slate-800 dark:text-slate-100">Import Data Alumni (Excel / CSV)</h3>
                        <button type="button" @click="importModalOpen = false" class="text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 cursor-pointer">&times;</button>
                    </div>
                    <form action="{{ route('alumni.import') }}" method="POST" enctype="multipart/form-data" class="p-6 space-y-4">
                        @csrf
                        <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 text-xs text-slate-600 dark:text-slate-300 space-y-1.5">
                            <p>Gunakan fitur ini untuk mengimpor data alumni angkatan lama sebelum penggunaan SIBIMA. Data dengan NIM yang sama akan diperbarui secara otomatis (idempoten).</p>
                            <a href="{{ route('alumni.import-template') }}" class="inline-flex items-center gap-1.5 text-orange-600 dark:text-orange-400 font-semibold hover:underline">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                <span>Unduh Template Excel Alumni (.xlsx)</span>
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
</x-app-layout>
