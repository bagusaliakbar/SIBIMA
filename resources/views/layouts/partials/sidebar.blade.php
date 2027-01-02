            <!-- Sidebar Backdrop for Mobile -->
            <div 
                x-show="sidebarOpen" 
                @click="sidebarOpen = false" 
                x-transition:enter="transition ease-in-out duration-300"
                x-transition:enter-start="opacity-0"
                x-transition:enter-end="opacity-100"
                x-transition:leave="transition ease-in-out duration-300"
                x-transition:leave-start="opacity-100"
                x-transition:leave-end="opacity-0"
                class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-40 md:hidden"
                style="display: none;">
            </div>

            <!-- Sidebar (Dark & Premium) -->
            <aside 
                x-data="{ sidebarHovered: false }"
                @mouseenter="if (sidebarCollapsed) sidebarHovered = true"
                @mouseleave="sidebarHovered = false"
                :class="{
                    'translate-x-0': sidebarOpen,
                    '-translate-x-full': !sidebarOpen,
                    'md:w-[280px]': !sidebarCollapsed || sidebarHovered,
                    'md:w-[80px] sidebar-collapsed': sidebarCollapsed && !sidebarHovered,
                    'sidebar-hover-expanded shadow-2xl z-50': sidebarCollapsed && sidebarHovered
                }"
                class="w-[280px] bg-[#0c1427] dark:bg-[#070b14] text-slate-500 dark:text-slate-400 flex flex-col z-40 shrink-0 shadow-2xl fixed inset-y-0 left-0 transition-all duration-300 ease-in-out md:relative md:translate-x-0 md:inset-auto md:h-full md:flex">
                <!-- Sidebar Pattern Overlay -->
                <div class="absolute inset-0 opacity-[0.03] pointer-events-none" style="background-image: url('{{ asset('images/carbon-fibre.png') }}')"></div>
                
                <div class="h-20 flex items-center border-b border-white/5 dark:border-white/[0.02] relative z-10 transition-all duration-300"
                     :class="(sidebarCollapsed && !sidebarHovered) ? 'px-3 justify-center' : 'px-6 justify-between'">
                    <a href="{{ route('portal.index') }}"
                       title="Kembali ke Portal Modul"
                       aria-label="Kembali ke Portal Modul SIBIMA"
                       class="flex items-center gap-3 overflow-hidden cursor-pointer group">
                        <img src="{{ asset('logo_unsub.png') }}" alt="Logo UNSUB" class="w-10 h-10 object-contain shrink-0 transition-transform duration-300 group-hover:scale-105">
                        <div x-show="!sidebarCollapsed || sidebarHovered" x-transition.opacity.duration.200ms class="sidebar-header-title whitespace-nowrap overflow-hidden">
                            <h1 class="text-xl font-black text-white tracking-tighter">SIBIMA</h1>
                            <span class="text-[11px] uppercase tracking-wider text-orange-400 font-bold block -mt-1">Fasilkom UNSUB</span>
                        </div>
                    </a>
                    <!-- Close Button for Mobile -->
                    <button type="button" @click="sidebarOpen = false" aria-label="Tutup menu navigasi" title="Tutup menu navigasi" class="md:hidden w-8 h-8 rounded-lg flex items-center justify-center text-slate-500 dark:text-slate-400 hover:text-white hover:bg-white/5 transition-all">
                        <svg aria-hidden="true" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>
                
                <div class="flex-1 overflow-y-auto py-6 custom-scrollbar relative z-10 transition-all duration-300"
                     :class="(sidebarCollapsed && !sidebarHovered) ? 'px-2 py-4' : 'px-4 py-6'">
                    @php
                        $activeModule = $resolvedActiveModule ?? 'skripsi';
                        $activeModuleConfig = config("modules.items.{$activeModule}") ?? config('modules.items.skripsi');
                        $moduleHomeRoute = $activeModuleConfig['route'] ?? 'dashboard';
                        $sidebarUserRole = Auth::user()->role ?? 'mahasiswa';
                        $isGraduatedStudent = ($sidebarUserRole === 'mahasiswa') && Auth::user()->isAlumniEligible();
                        if ($activeModule === 'tracer_study') {
                            $moduleHomeRoute = match (true) {
                                $isGraduatedStudent => 'tracer-study.questionnaire',
                                in_array($sidebarUserRole, ['admin', 'kaprodi'], true) => 'tracer-study.dashboard',
                                default => 'tracer-study.employer-surveys',
                            };
                        }
                        $isModuleHomeActive = match ($activeModule) {
                            'perwalian' => request()->routeIs('perwalian.index'),
                            'mbkm' => request()->routeIs('mbkm.index'),
                            'capstone' => request()->routeIs('capstone.index') || request()->routeIs('capstone.projects.show'),
                            'executive' => request()->routeIs('executive.index'),
                            'alumni' => request()->routeIs('alumni.dashboard'),
                            'tracer_study' => request()->routeIs($moduleHomeRoute),
                            'sistem' => request()->routeIs('system-management.index'),
                            default => request()->routeIs('dashboard'),
                        };
                        $hideGeneralMenu = $activeModule === 'tracer_study' && in_array($sidebarUserRole, ['dosen', 'mitra', 'mahasiswa'], true);
                        $hideGeneralUtilityLinks = $activeModule === 'executive' || (in_array($activeModule, ['perwalian', 'mbkm', 'skripsi', 'capstone', 'alumni', 'tracer_study'], true) && in_array($sidebarUserRole, ['admin', 'kaprodi'], true));
                    @endphp

                    @if(! $hideGeneralMenu)
                    <!-- General Menu -->
                    <div class="sidebar-section-header px-4 mb-4">
                        <p class="sidebar-section-title text-[11px] font-extrabold text-slate-500 dark:text-slate-400 uppercase tracking-[0.18em]">Menu Utama</p>
                        <div class="sidebar-section-divider hidden w-6 h-0.5 bg-white/10 rounded-full mx-auto my-2" title="Menu Utama"></div>
                    </div>
                    <nav class="space-y-1 {{ in_array($activeModule, ['perwalian', 'mbkm', 'skripsi', 'capstone', 'alumni', 'tracer_study'], true) && in_array($sidebarUserRole, ['admin', 'kaprodi'], true) ? 'mb-1' : ($hideGeneralUtilityLinks ? 'mb-4' : 'mb-10') }}">
                        <a href="{{ route($moduleHomeRoute) }}" 
                           data-tooltip="Dashboard" title="Dashboard"
                           class="sidebar-link group flex items-center px-4 py-3 rounded-xl text-sm transition-all duration-300 {{ $isModuleHomeActive ? 'bg-gradient-to-r from-orange-600 to-orange-500 text-white font-bold shadow-lg shadow-orange-900/20' : 'text-slate-500 dark:text-slate-400 hover:text-white hover:bg-white/5 font-medium' }}">
                            <svg class="w-5 h-5 mr-3 transition-colors {{ $isModuleHomeActive ? 'text-white' : 'text-slate-500 group-hover:text-slate-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path></svg>
                            <span class="sidebar-text">Dashboard</span>
                        </a>

                        @if(! $hideGeneralUtilityLinks)
                        <a href="{{ route('chat.index') }}" 
                           data-tooltip="Pesan" title="Pesan"
                           class="sidebar-link group flex items-center px-4 py-3 rounded-xl text-sm transition-all duration-300 {{ request()->routeIs('chat.*') ? 'bg-gradient-to-r from-orange-600 to-orange-500 text-white font-bold shadow-lg shadow-orange-900/20' : 'text-slate-500 dark:text-slate-400 hover:text-white hover:bg-white/5 font-medium' }}">
                            <svg class="w-5 h-5 mr-3 transition-colors {{ request()->routeIs('chat.*') ? 'text-white' : 'text-slate-500 group-hover:text-slate-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"></path></svg>
                            <span class="sidebar-text">Pesan</span>
                        </a>
                        @if(Auth::user()->role !== 'mitra')
                        <a href="{{ route('calendar.index') }}" 
                           data-tooltip="Kalender Akademik" title="Kalender Akademik"
                           class="sidebar-link group flex items-center px-4 py-3 rounded-xl text-sm transition-all duration-300 {{ request()->routeIs('calendar.index') ? 'bg-gradient-to-r from-orange-600 to-orange-500 text-white font-bold shadow-lg shadow-orange-900/20' : 'text-slate-500 dark:text-slate-400 hover:text-white hover:bg-white/5 font-medium' }}">
                            <svg class="w-5 h-5 mr-3 transition-colors {{ request()->routeIs('calendar.index') ? 'text-white' : 'text-slate-500 group-hover:text-slate-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                            <span class="sidebar-text">Kalender Akademik</span>
                        </a>
                        <a href="{{ route('repositories.index') }}" 
                           data-tooltip="Katalog Pustaka" title="Katalog Pustaka"
                           class="sidebar-link group flex items-center px-4 py-3 rounded-xl text-sm transition-all duration-300 {{ request()->routeIs('repositories.*') ? 'bg-gradient-to-r from-orange-600 to-orange-500 text-white font-bold shadow-lg shadow-orange-900/20' : 'text-slate-500 dark:text-slate-400 hover:text-white hover:bg-white/5 font-medium' }}">
                            <svg class="w-5 h-5 mr-3 transition-colors {{ request()->routeIs('repositories.*') ? 'text-white' : 'text-slate-500 group-hover:text-slate-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path></svg>
                            <span class="sidebar-text">Katalog Pustaka</span>
                        </a>
                        <a href="{{ route('guidance-documents.index') }}" 
                           data-tooltip="Panduan & Dokumen" title="Panduan & Dokumen"
                           class="sidebar-link group flex items-center px-4 py-3 rounded-xl text-sm transition-all duration-300 {{ request()->routeIs('guidance-documents.*') ? 'bg-gradient-to-r from-orange-600 to-orange-500 text-white font-bold shadow-lg shadow-orange-900/20' : 'text-slate-500 dark:text-slate-400 hover:text-white hover:bg-white/5 font-medium' }}">
                            <svg class="w-5 h-5 mr-3 transition-colors {{ request()->routeIs('guidance-documents.*') ? 'text-white' : 'text-slate-500 group-hover:text-slate-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                            <span class="sidebar-text">Panduan & Dokumen</span>
                        </a>
                        <a href="{{ route('faqs.index') }}" 
                           data-tooltip="Pusat Bantuan (FAQ)" title="Pusat Bantuan (FAQ)"
                           class="sidebar-link group flex items-center px-4 py-3 rounded-xl text-sm transition-all duration-300 {{ request()->routeIs('faqs.index') ? 'bg-gradient-to-r from-orange-600 to-orange-500 text-white font-bold shadow-lg shadow-orange-900/20' : 'text-slate-500 dark:text-slate-400 hover:text-white hover:bg-white/5 font-medium' }}">
                            <svg class="w-5 h-5 mr-3 transition-colors {{ request()->routeIs('faqs.index') ? 'text-white' : 'text-slate-500 group-hover:text-slate-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                            <span class="sidebar-text">Pusat Bantuan (FAQ)</span>
                        </a>
                        <button type="button" 
                                data-tooltip="Lapor Kendala / Bug" title="Lapor Kendala / Bug"
                                @click="sidebarOpen = false; if (window.openBugReportModal) window.openBugReportModal();"
                                class="w-full sidebar-link group flex items-center px-4 py-3 rounded-xl text-sm transition-all duration-300 text-slate-500 dark:text-slate-400 hover:text-white hover:bg-white/5 font-medium text-left cursor-pointer">
                            <svg class="w-5 h-5 mr-3 transition-colors text-slate-500 group-hover:text-orange-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                            </svg>
                            <span class="sidebar-text">Lapor Kendala / Bug</span>
                        </button>
                        @endif
                        @endif
                    </nav>
                    @endif

                        @if($activeModule === 'skripsi')
                        @if(Auth::user()->role === 'mahasiswa')
                        @php 
                            $thesis = cache()->remember('u_' . Auth::id() . '_thesis_sidebar', 30, fn() => \App\Models\Thesis::where('student_id', Auth::id())->first());
                        @endphp

                        <div class="sidebar-section-header px-4 pt-12 pb-4 border-t border-white/[0.05] mt-10">
                            <p class="sidebar-section-title text-[11px] font-extrabold text-slate-500 dark:text-slate-400 uppercase tracking-[0.18em]">Tahapan Skripsi</p>
                            <div class="sidebar-section-divider hidden w-6 h-0.5 bg-white/10 rounded-full mx-auto my-2" title="Tahapan Skripsi"></div>
                        </div>
                        <nav data-tour="sidebar-tahapan-skripsi" class="space-y-1 mb-10">
                            @if($thesis)
                            <button type="button"
                               @click="$dispatch('notify', { title: 'Tahap 1 Selesai', message: 'Anda sudah mengajukan judul skripsi. Silakan pantau progres bimbingan pada Dashboard atau Logbook.', type: 'success' })"
                               data-tooltip="1. Pengajuan Judul (Selesai)" title="1. Pengajuan Judul (Selesai)"
                               class="w-full group flex items-center justify-between px-4 py-3 rounded-xl text-sm text-emerald-400/90 hover:text-emerald-300 bg-emerald-500/[0.06] hover:bg-emerald-500/10 border border-emerald-500/20 font-semibold transition-all cursor-pointer text-left">
                                <span class="flex items-center min-w-0">
                                    <svg aria-hidden="true" class="w-5 h-5 mr-3 text-emerald-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                    <span class="sidebar-text truncate">1. Pengajuan Judul</span>
                                </span>
                                <span class="sidebar-badge px-2 py-0.5 rounded-full text-[11px] font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 leading-none shrink-0">Selesai</span>
                            </button>
                            @else
                            <a href="{{ route('theses.create') }}" 
                               data-tooltip="1. Pengajuan Judul" title="1. Pengajuan Judul"
                               class="sidebar-link group flex items-center px-4 py-3 rounded-xl text-sm transition-all duration-300 {{ request()->routeIs('theses.*') ? 'bg-gradient-to-r from-orange-600 to-orange-500 text-white font-bold shadow-lg shadow-orange-900/20' : 'text-slate-500 dark:text-slate-400 hover:text-white hover:bg-white/5 font-medium' }}">
                                <svg class="w-5 h-5 mr-3 transition-colors {{ request()->routeIs('theses.*') ? 'text-white' : 'text-slate-500 group-hover:text-slate-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                                <span class="sidebar-text">1. Pengajuan Judul</span>
                            </a>
                            @endif

                            @php
                                $hasSeminar = $thesis ? cache()->remember('u_' . Auth::id() . '_has_sem', 30, fn() => \App\Models\SeminarApplication::where('thesis_id', $thesis->id)->whereIn('status', ['approved', 'completed', 'finished'])->exists() || \App\Models\SeminarScheduleDetail::where('thesis_id', $thesis->id)->exists()) : false;
                            @endphp
                            @if($hasSeminar)
                            <a href="{{ route('seminar-applications.index') }}"
                               data-tooltip="2. Pendaftaran Seminar (Selesai)" title="2. Pendaftaran Seminar (Selesai - Klik untuk lihat detail)"
                               class="group flex items-center justify-between px-4 py-3 rounded-xl text-sm {{ request()->routeIs('seminar-applications.*') ? 'bg-emerald-500/15 text-emerald-300 border-emerald-500/40 ring-1 ring-emerald-400/30' : 'text-emerald-400/90 hover:text-emerald-300 bg-emerald-500/[0.06] hover:bg-emerald-500/10 border-emerald-500/20' }} border font-semibold transition-all">
                                <span class="flex items-center min-w-0">
                                    <svg aria-hidden="true" class="w-5 h-5 mr-3 text-emerald-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                    <span class="sidebar-text truncate">2. Pendaftaran Seminar</span>
                                </span>
                                <span class="sidebar-badge px-2 py-0.5 rounded-full text-[11px] font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 leading-none shrink-0">Selesai</span>
                            </a>
                            @else
                            <a href="{{ route('seminar-applications.index') }}" 
                               data-tooltip="2. Pendaftaran Seminar" title="2. Pendaftaran Seminar"
                               class="sidebar-link group flex items-center px-4 py-3 rounded-xl text-sm transition-all duration-300 {{ request()->routeIs('seminar-applications.*') ? 'bg-gradient-to-r from-orange-600 to-orange-500 text-white font-bold shadow-lg shadow-orange-900/20' : 'text-slate-500 dark:text-slate-400 hover:text-white hover:bg-white/5 font-medium' }}">
                                <svg class="w-5 h-5 mr-3 transition-colors {{ request()->routeIs('seminar-applications.*') ? 'text-white' : 'text-slate-500 group-hover:text-slate-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                                <span class="sidebar-text">2. Pendaftaran Seminar</span>
                            </a>
                            @endif

                            @php
                                $hasSeminarRev = $thesis ? cache()->remember('u_' . Auth::id() . '_has_sem_rev', 30, fn() => $thesis->hasPassedSeminarRevision()) : false;
                            @endphp
                            @if($hasSeminarRev)
                            <a href="{{ route('student-seminar-revisions.index') }}"
                               data-tooltip="3. Revisi Seminar (Selesai)" title="3. Revisi Seminar (Selesai - Klik untuk lihat detail)"
                               class="group flex items-center justify-between px-4 py-3 rounded-xl text-sm {{ request()->routeIs('student-seminar-revisions.*') ? 'bg-emerald-500/15 text-emerald-300 border-emerald-500/40 ring-1 ring-emerald-400/30' : 'text-emerald-400/90 hover:text-emerald-300 bg-emerald-500/[0.06] hover:bg-emerald-500/10 border-emerald-500/20' }} border font-semibold transition-all">
                                <span class="flex items-center min-w-0">
                                    <svg aria-hidden="true" class="w-5 h-5 mr-3 text-emerald-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                    <span class="sidebar-text truncate">3. Revisi Seminar</span>
                                </span>
                                <span class="sidebar-badge px-2 py-0.5 rounded-full text-[11px] font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 leading-none shrink-0">Selesai</span>
                            </a>
                            @else
                            <a href="{{ route('student-seminar-revisions.index') }}" 
                               data-tooltip="3. Revisi Seminar" title="3. Revisi Seminar"
                               class="sidebar-link group flex items-center px-4 py-3 rounded-xl text-sm transition-all duration-300 {{ request()->routeIs('student-seminar-revisions.*') ? 'bg-gradient-to-r from-orange-600 to-orange-500 text-white font-bold shadow-lg shadow-orange-900/20' : 'text-slate-500 dark:text-slate-400 hover:text-white hover:bg-white/5 font-medium' }}">
                                <svg class="w-5 h-5 mr-3 transition-colors {{ request()->routeIs('student-seminar-revisions.*') ? 'text-white' : 'text-slate-500 group-hover:text-slate-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                <span class="sidebar-text">3. Revisi Seminar</span>
                            </a>
                            @endif

                            @php
                                $hasDefense = $thesis ? cache()->remember('u_' . Auth::id() . '_has_def', 30, fn() => \App\Models\ThesisDefenseApplication::where('thesis_id', $thesis->id)->whereIn('status', ['approved', 'completed', 'finished'])->exists() || \App\Models\ThesisDefenseScheduleDetail::where('thesis_id', $thesis->id)->exists()) : false;
                            @endphp
                            @if($hasDefense)
                            <a href="{{ route('thesis-defense-applications.index') }}"
                               data-tooltip="4. Pendaftaran Sidang (Selesai)" title="4. Pendaftaran Sidang (Selesai - Klik untuk lihat detail)"
                               class="group flex items-center justify-between px-4 py-3 rounded-xl text-sm {{ request()->routeIs('thesis-defense-applications.*') ? 'bg-emerald-500/15 text-emerald-300 border-emerald-500/40 ring-1 ring-emerald-400/30' : 'text-emerald-400/90 hover:text-emerald-300 bg-emerald-500/[0.06] hover:bg-emerald-500/10 border-emerald-500/20' }} border font-semibold transition-all">
                                <span class="flex items-center min-w-0">
                                    <svg aria-hidden="true" class="w-5 h-5 mr-3 text-emerald-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                    <span class="sidebar-text truncate">4. Pendaftaran Sidang</span>
                                </span>
                                <span class="sidebar-badge px-2 py-0.5 rounded-full text-[11px] font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 leading-none shrink-0">Selesai</span>
                            </a>
                            @else
                            <a href="{{ route('thesis-defense-applications.index') }}" 
                               data-tooltip="4. Pendaftaran Sidang" title="4. Pendaftaran Sidang"
                               class="sidebar-link group flex items-center px-4 py-3 rounded-xl text-sm transition-all duration-300 {{ request()->routeIs('thesis-defense-applications.*') ? 'bg-gradient-to-r from-orange-600 to-orange-500 text-white font-bold shadow-lg shadow-orange-900/20' : 'text-slate-500 dark:text-slate-400 hover:text-white hover:bg-white/5 font-medium' }}">
                                <svg class="w-5 h-5 mr-3 transition-colors {{ request()->routeIs('thesis-defense-applications.*') ? 'text-white' : 'text-slate-500 group-hover:text-slate-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path></svg>
                                <span class="sidebar-text">4. Pendaftaran Sidang</span>
                            </a>
                            @endif

                            @php
                                $hasDefenseRev = $thesis ? cache()->remember('u_' . Auth::id() . '_has_def_rev', 30, fn() => $thesis->hasPassedDefenseRevision()) : false;
                            @endphp
                            @if($hasDefenseRev)
                            <a href="{{ route('student-defense-revisions.index') }}" 
                               data-tooltip="5. Revisi Sidang (Selesai)" title="5. Revisi Sidang (Selesai - Klik untuk lihat detail)"
                               class="group flex items-center justify-between px-4 py-3 rounded-xl text-sm {{ request()->routeIs('student-defense-revisions.*') ? 'bg-emerald-500/15 text-emerald-300 border-emerald-500/40 ring-1 ring-emerald-400/30' : 'text-emerald-400/90 hover:text-emerald-300 bg-emerald-500/[0.06] hover:bg-emerald-500/10 border-emerald-500/20' }} border font-semibold transition-all">
                                <span class="flex items-center min-w-0">
                                    <svg aria-hidden="true" class="w-5 h-5 mr-3 text-emerald-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                    <span class="sidebar-text truncate">5. Revisi Sidang</span>
                                </span>
                                <span class="sidebar-badge px-2 py-0.5 rounded-full text-[11px] font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 leading-none shrink-0">Selesai</span>
                            </a>
                            @else
                            <a href="{{ route('student-defense-revisions.index') }}" 
                               data-tooltip="5. Revisi Sidang" title="5. Revisi Sidang"
                               class="sidebar-link group flex items-center px-4 py-3 rounded-xl text-sm transition-all duration-300 {{ request()->routeIs('student-defense-revisions.*') ? 'bg-gradient-to-r from-orange-600 to-orange-500 text-white font-bold shadow-lg shadow-orange-900/20' : 'text-slate-500 dark:text-slate-400 hover:text-white hover:bg-white/5 font-medium' }}">
                                <svg class="w-5 h-5 mr-3 transition-colors {{ request()->routeIs('student-defense-revisions.*') ? 'text-white' : 'text-slate-500 group-hover:text-slate-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                <span class="sidebar-text">5. Revisi Sidang</span>
                            </a>
                            @endif

                            @php
                                $hasGraduated = $thesis ? cache()->remember('u_' . Auth::id() . '_has_grad', 30, fn() => $thesis->isGraduated()) : false;
                            @endphp
                            @if($hasGraduated)
                            <a href="{{ route('student.graduation') }}" 
                               data-tooltip="6. Yudisium & SKL (Selesai)" title="6. Yudisium & SKL (Selesai - Klik untuk lihat detail)"
                               class="group flex items-center justify-between px-4 py-3 rounded-xl text-sm {{ request()->routeIs('student.graduation') ? 'bg-emerald-500/15 text-emerald-300 border-emerald-500/40 ring-1 ring-emerald-400/30' : 'text-emerald-400/90 hover:text-emerald-300 bg-emerald-500/[0.06] hover:bg-emerald-500/10 border-emerald-500/20' }} border font-semibold transition-all">
                                <span class="flex items-center min-w-0">
                                    <svg aria-hidden="true" class="w-5 h-5 mr-3 text-emerald-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                    <span class="sidebar-text truncate">6. Yudisium & SKL</span>
                                </span>
                                <span class="sidebar-badge px-2 py-0.5 rounded-full text-[11px] font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 leading-none shrink-0">Selesai</span>
                            </a>
                            @else
                            <a href="{{ route('student.graduation') }}" 
                               data-tooltip="6. Yudisium & SKL" title="6. Yudisium & SKL"
                               class="sidebar-link group flex items-center px-4 py-3 rounded-xl text-sm transition-all duration-300 {{ request()->routeIs('student.graduation') ? 'bg-gradient-to-r from-orange-600 to-orange-500 text-white font-bold shadow-lg shadow-orange-900/20' : 'text-slate-500 dark:text-slate-400 hover:text-white hover:bg-white/5 font-medium' }}">
                                <svg class="w-5 h-5 mr-3 transition-colors {{ request()->routeIs('student.graduation') ? 'text-white' : 'text-slate-500 group-hover:text-slate-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l9-5-9-5-9 5 9 5z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z"></path></svg>
                                <span class="sidebar-text">6. Yudisium & SKL</span>
                            </a>
                            @endif
                        </nav>

                        <div class="sidebar-section-header px-4 pt-12 pb-4 border-t border-white/[0.05] mt-10">
                            <p class="sidebar-section-title text-[11px] font-extrabold text-slate-500 dark:text-slate-400 uppercase tracking-[0.18em]">Aktivitas & Bimbingan</p>
                            <div class="sidebar-section-divider hidden w-6 h-0.5 bg-white/10 rounded-full mx-auto my-2" title="Aktivitas & Bimbingan"></div>
                        </div>
                        <nav data-tour="sidebar-aktivitas-bimbingan" class="space-y-1 mb-10">
                            <a href="{{ route('mentoring-sessions.index') }}" 
                               data-tooltip="Jadwal Bimbingan" title="Jadwal Bimbingan"
                               class="sidebar-link group flex items-center px-4 py-3 rounded-xl text-sm transition-all duration-300 {{ request()->routeIs('mentoring-sessions.*') ? 'bg-gradient-to-r from-orange-600 to-orange-500 text-white font-bold shadow-lg shadow-orange-900/20' : 'text-slate-500 dark:text-slate-400 hover:text-white hover:bg-white/5 font-medium' }}">
                                <svg class="w-5 h-5 mr-3 transition-colors {{ request()->routeIs('mentoring-sessions.*') ? 'text-white' : 'text-slate-500 group-hover:text-slate-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                                <span class="sidebar-text">Jadwal Bimbingan</span>
                            </a>
                            <a href="{{ route('logbooks.index') }}" 
                               data-tooltip="Logbook Bimbingan" title="Logbook Bimbingan"
                               class="sidebar-link group flex items-center px-4 py-3 rounded-xl text-sm transition-all duration-300 {{ request()->routeIs('logbooks.*') ? 'bg-gradient-to-r from-orange-600 to-orange-500 text-white font-bold shadow-lg shadow-orange-900/20' : 'text-slate-500 dark:text-slate-400 hover:text-white hover:bg-white/5 font-medium' }}">
                                <svg class="w-5 h-5 mr-3 transition-colors {{ request()->routeIs('logbooks.*') ? 'text-white' : 'text-slate-500 group-hover:text-slate-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path></svg>
                                <span class="sidebar-text">Logbook Bimbingan</span>
                            </a>
                        </nav>
                        @endif

                    <!-- Admin & Kaprodi Specific -->
                    @if(Auth::user()->role === 'admin' || Auth::user()->role === 'kaprodi')
                    <nav class="space-y-1 mb-10">
                        <!-- Dropdown 1: Pengajuan & Bimbingan -->
                        @php $isBimbinganActive = request()->routeIs('theses.index') || request()->routeIs('advisor-decrees.*') || request()->routeIs('mentoring-sessions.*') || request()->routeIs('monitoring.index'); @endphp
                        <div x-data="{ open: {{ $isBimbinganActive ? 'true' : 'false' }} }">
                            <button type="button" @click="if (sidebarCollapsed) { sidebarCollapsed = false; } open = !open" 
                                    data-tooltip="Pengajuan & Bimbingan" title="Pengajuan & Bimbingan"
                                    class="sidebar-link group w-full flex items-center justify-between px-4 py-3 rounded-xl text-sm transition-all duration-300 {{ $isBimbinganActive ? 'text-white bg-white/10 font-bold' : 'text-slate-500 dark:text-slate-400 hover:text-white hover:bg-white/5 font-medium' }}">
                                <div class="flex items-center">
                                    <svg class="w-5 h-5 mr-3 transition-colors {{ $isBimbinganActive ? 'text-orange-400' : 'text-slate-500 group-hover:text-slate-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path>
                                    </svg>
                                    <span class="sidebar-text">Pengajuan & Bimbingan</span>
                                </div>
                                <svg class="sidebar-arrow w-4 h-4 transition-transform duration-200" :class="{ 'rotate-90': open }" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                            </button>
                            <div x-show="open" x-cloak class="sidebar-dropdown-content pl-12 pr-2 py-1.5 space-y-1">
                                <a href="{{ route('theses.index') }}" 
                                   class="flex items-center px-3 py-2 rounded-lg text-xs transition-all {{ request()->routeIs('theses.index') ? 'text-orange-400 font-black bg-orange-500/10' : 'text-slate-500 dark:text-slate-400 hover:text-white hover:bg-white/5 font-medium' }}">
                                    • Pengajuan Judul
                                </a>
                                <a href="{{ route('advisor-decrees.index') }}" 
                                   class="flex items-center px-3 py-2 rounded-lg text-xs transition-all {{ request()->routeIs('advisor-decrees.*') ? 'text-orange-400 font-black bg-orange-500/10' : 'text-slate-500 dark:text-slate-400 hover:text-white hover:bg-white/5 font-medium' }}">
                                    • SK Pembimbing
                                </a>
                                <a href="{{ route('mentoring-sessions.index') }}" 
                                   class="flex items-center px-3 py-2 rounded-lg text-xs transition-all {{ request()->routeIs('mentoring-sessions.*') ? 'text-orange-400 font-black bg-orange-500/10' : 'text-slate-500 dark:text-slate-400 hover:text-white hover:bg-white/5 font-medium' }}">
                                    • Jadwal Bimbingan
                                </a>
                                <a href="{{ route('monitoring.index') }}"
                                   class="flex items-center px-3 py-2 rounded-lg text-xs transition-all {{ request()->routeIs('monitoring.index') ? 'text-orange-400 font-black bg-orange-500/10' : 'text-slate-500 dark:text-slate-400 hover:text-white hover:bg-white/5 font-medium' }}">
                                    • Progress Bimbingan
                                </a>
                            </div>
                        </div>

                        <!-- Dropdown 2: Seminar Proposal -->
                        @php $isSeminarActive = request()->routeIs('seminar-applications.*') || request()->routeIs('seminar-schedules.*') || request()->routeIs('seminar-examiner.*') || request()->routeIs('monitoring.revisions'); @endphp
                        <div x-data="{ open: {{ $isSeminarActive ? 'true' : 'false' }} }">
                            <button type="button" @click="if (sidebarCollapsed) { sidebarCollapsed = false; } open = !open" 
                                    data-tooltip="Seminar Proposal" title="Seminar Proposal"
                                    class="sidebar-link group w-full flex items-center justify-between px-4 py-3 rounded-xl text-sm transition-all duration-300 {{ $isSeminarActive ? 'text-white bg-white/10 font-bold' : 'text-slate-500 dark:text-slate-400 hover:text-white hover:bg-white/5 font-medium' }}">
                                <div class="flex items-center">
                                    <svg class="w-5 h-5 mr-3 transition-colors {{ $isSeminarActive ? 'text-orange-400' : 'text-slate-500 group-hover:text-slate-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                    </svg>
                                    <span class="sidebar-text">Seminar Proposal</span>
                                </div>
                                <svg class="sidebar-arrow w-4 h-4 transition-transform duration-200" :class="{ 'rotate-90': open }" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                            </button>
                            <div x-show="open" x-cloak class="sidebar-dropdown-content pl-12 pr-2 py-1.5 space-y-1">
                                <a href="{{ route('seminar-applications.index') }}" 
                                   class="flex items-center px-3 py-2 rounded-lg text-xs transition-all {{ request()->routeIs('seminar-applications.*') ? 'text-orange-400 font-black bg-orange-500/10' : 'text-slate-500 dark:text-slate-400 hover:text-white hover:bg-white/5 font-medium' }}">
                                    • Validasi Pendaftaran
                                </a>
                                <a href="{{ route('seminar-schedules.index') }}" 
                                   class="flex items-center px-3 py-2 rounded-lg text-xs transition-all {{ request()->routeIs('seminar-schedules.*') ? 'text-orange-400 font-black bg-orange-500/10' : 'text-slate-500 dark:text-slate-400 hover:text-white hover:bg-white/5 font-medium' }}">
                                    • Jadwal Seminar
                                </a>
                                <a href="{{ route('seminar-examiner.index') }}" 
                                   class="flex items-center px-3 py-2 rounded-lg text-xs transition-all {{ request()->routeIs('seminar-examiner.*') ? 'text-orange-400 font-black bg-orange-500/10' : 'text-slate-500 dark:text-slate-400 hover:text-white hover:bg-white/5 font-medium' }}">
                                    • Penguji Seminar
                                </a>
                                <a href="{{ route('monitoring.revisions') }}" 
                                   class="flex items-center px-3 py-2 rounded-lg text-xs transition-all {{ request()->routeIs('monitoring.revisions') ? 'text-orange-400 font-black bg-orange-500/10' : 'text-slate-500 dark:text-slate-400 hover:text-white hover:bg-white/5 font-medium' }}">
                                    • Revisi Seminar
                                </a>
                            </div>
                        </div>

                        <!-- Dropdown 3: Sidang Skripsi -->
                        @php $isSidangActive = request()->routeIs('thesis-defense-applications.*') || request()->routeIs('thesis-defense-schedules.*') || request()->routeIs('defense-examiner.*') || request()->routeIs('monitoring.defense-revisions') || request()->routeIs('monitoring.defense-scores'); @endphp
                        <div x-data="{ open: {{ $isSidangActive ? 'true' : 'false' }} }">
                            <button type="button" @click="if (sidebarCollapsed) { sidebarCollapsed = false; } open = !open" 
                                    data-tooltip="Sidang Skripsi" title="Sidang Skripsi"
                                    class="sidebar-link group w-full flex items-center justify-between px-4 py-3 rounded-xl text-sm transition-all duration-300 {{ $isSidangActive ? 'text-white bg-white/10 font-bold' : 'text-slate-500 dark:text-slate-400 hover:text-white hover:bg-white/5 font-medium' }}">
                                <div class="flex items-center">
                                    <svg class="w-5 h-5 mr-3 transition-colors {{ $isSidangActive ? 'text-orange-400' : 'text-slate-500 group-hover:text-slate-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path>
                                    </svg>
                                    <span class="sidebar-text">Sidang Skripsi</span>
                                </div>
                                <svg class="sidebar-arrow w-4 h-4 transition-transform duration-200" :class="{ 'rotate-90': open }" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                            </button>
                            <div x-show="open" x-cloak class="sidebar-dropdown-content pl-12 pr-2 py-1.5 space-y-1">
                                <a href="{{ route('thesis-defense-applications.index') }}" 
                                   class="flex items-center px-3 py-2 rounded-lg text-xs transition-all {{ request()->routeIs('thesis-defense-applications.*') ? 'text-orange-400 font-black bg-orange-500/10' : 'text-slate-500 dark:text-slate-400 hover:text-white hover:bg-white/5 font-medium' }}">
                                    • Validasi Pendaftaran
                                </a>
                                <a href="{{ route('thesis-defense-schedules.index') }}" 
                                   class="flex items-center px-3 py-2 rounded-lg text-xs transition-all {{ request()->routeIs('thesis-defense-schedules.*') ? 'text-orange-400 font-black bg-orange-500/10' : 'text-slate-500 dark:text-slate-400 hover:text-white hover:bg-white/5 font-medium' }}">
                                    • Jadwal Sidang
                                </a>
                                <a href="{{ route('defense-examiner.index') }}" 
                                   class="flex items-center px-3 py-2 rounded-lg text-xs transition-all {{ request()->routeIs('defense-examiner.*') ? 'text-orange-400 font-black bg-orange-500/10' : 'text-slate-500 dark:text-slate-400 hover:text-white hover:bg-white/5 font-medium' }}">
                                    • Penguji Sidang
                                </a>
                                <a href="{{ route('monitoring.defense-revisions') }}" 
                                   class="flex items-center px-3 py-2 rounded-lg text-xs transition-all {{ request()->routeIs('monitoring.defense-revisions') ? 'text-orange-400 font-black bg-orange-500/10' : 'text-slate-500 dark:text-slate-400 hover:text-white hover:bg-white/5 font-medium' }}">
                                    • Revisi Sidang
                                </a>
                                <a href="{{ route('monitoring.defense-scores') }}" 
                                   class="flex items-center px-3 py-2 rounded-lg text-xs transition-all {{ request()->routeIs('monitoring.defense-scores') ? 'text-orange-400 font-black bg-orange-500/10' : 'text-slate-500 dark:text-slate-400 hover:text-white hover:bg-white/5 font-medium' }}">
                                    • Nilai Sidang &amp; Rekap
                                </a>
                            </div>
                        </div>

                        <!-- Direct Link: Yudisium & SKL -->
                        @php
                            $pendingGraduationsCount = cache()->remember('sidebar_pending_graduations_count', 60, function () {
                                return \App\Models\Graduation::where('status', 'pending')->count();
                            });
                        @endphp
                        <a href="{{ route('graduations.index') }}" 
                           data-tooltip="Yudisium & SKL" title="Yudisium & SKL"
                           class="sidebar-link group flex items-center justify-between px-4 py-3 rounded-xl text-sm transition-all duration-300 {{ request()->routeIs('graduations.*') ? 'bg-gradient-to-r from-orange-600 to-orange-500 text-white font-bold shadow-lg shadow-orange-900/20' : 'text-slate-500 dark:text-slate-400 hover:text-white hover:bg-white/5 font-medium' }}">
                            <div class="flex items-center">
                                <svg class="w-5 h-5 mr-3 transition-colors {{ request()->routeIs('graduations.*') ? 'text-white' : 'text-slate-500 group-hover:text-slate-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l9-5-9-5-9 5 9 5z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z"></path></svg>
                                <span class="sidebar-text">Yudisium & SKL</span>
                            </div>
                            @if($pendingGraduationsCount > 0)
                                <span class="sidebar-badge px-2 py-0.5 text-[11px] font-black rounded-full bg-orange-500 text-white animate-pulse">
                                    {{ $pendingGraduationsCount }}
                                </span>
                            @endif
                        </a>
                    </nav>
                    @endif

                    <!-- Dosen Specific -->
                    @if(Auth::user()->role === 'dosen')
                    <div class="sidebar-section-header px-4 pt-12 pb-4 border-t border-white/[0.05] mt-10">
                        <p class="sidebar-section-title text-[11px] font-extrabold text-slate-500 dark:text-slate-400 uppercase tracking-[0.18em]">Dokumentasi & Bimbingan</p>
                        <div class="sidebar-section-divider"></div>
                    </div>
                    <nav data-tour="sidebar-dosen-skripsi" class="space-y-1 mb-10">
                        <a href="{{ route('theses.index') }}" 
                           data-tooltip="Mahasiswa Bimbingan" title="Mahasiswa Bimbingan"
                           class="sidebar-link group flex items-center px-4 py-3 rounded-xl text-sm transition-all duration-300 {{ (request()->routeIs('theses.*') || request()->routeIs('logbooks.*')) ? 'bg-gradient-to-r from-orange-600 to-orange-500 text-white font-bold shadow-lg shadow-orange-900/20' : 'text-slate-500 dark:text-slate-400 hover:text-white hover:bg-white/5 font-medium' }}">
                            <svg class="w-5 h-5 mr-3 transition-colors {{ (request()->routeIs('theses.*') || request()->routeIs('logbooks.*')) ? 'text-white' : 'text-slate-500 group-hover:text-slate-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                            <span class="sidebar-text">Mahasiswa Bimbingan</span>
                        </a>
                        <a href="{{ route('mentoring-sessions.index') }}" 
                           data-tooltip="Jadwal Bimbingan" title="Jadwal Bimbingan"
                           class="sidebar-link group flex items-center px-4 py-3 rounded-xl text-sm transition-all duration-300 {{ request()->routeIs('mentoring-sessions.*') ? 'bg-gradient-to-r from-orange-600 to-orange-500 text-white font-bold shadow-lg shadow-orange-900/20' : 'text-slate-500 dark:text-slate-400 hover:text-white hover:bg-white/5 font-medium' }}">
                            <svg class="w-5 h-5 mr-3 transition-colors {{ request()->routeIs('mentoring-sessions.*') ? 'text-white' : 'text-slate-500 group-hover:text-slate-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                            <span class="sidebar-text">Jadwal Bimbingan</span>
                        </a>

                        <!-- Direct Link: Surat Tugas Pembimbing (BKD / SISTER) -->
                        <a href="{{ route('advisor-decrees.surat-tugas') }}" 
                           data-tooltip="Surat Tugas" title="Surat Tugas"
                           class="sidebar-link group flex items-center px-4 py-3 rounded-xl text-sm transition-all duration-300 {{ request()->routeIs('advisor-decrees.*') ? 'bg-gradient-to-r from-orange-600 to-orange-500 text-white font-bold shadow-lg shadow-orange-900/20' : 'text-slate-500 dark:text-slate-400 hover:text-white hover:bg-white/5 font-medium' }}">
                            <svg class="w-5 h-5 mr-3 transition-colors {{ request()->routeIs('advisor-decrees.*') ? 'text-white' : 'text-slate-500 group-hover:text-slate-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                            <span class="sidebar-text">Surat Tugas</span>
                        </a>

                        <!-- Dropdown: Jadwal Ujian (Seminar & Sidang) -->
                        @php $isJadwalUjianActive = request()->routeIs('seminar-schedules.*') || request()->routeIs('thesis-defense-schedules.*'); @endphp
                        <div x-data="{ open: {{ $isJadwalUjianActive ? 'true' : 'false' }} }">
                            <button type="button" @click="if (sidebarCollapsed) { sidebarCollapsed = false; } open = !open" 
                                    data-tooltip="Jadwal Ujian" title="Jadwal Ujian"
                                    class="sidebar-link group w-full flex items-center justify-between px-4 py-3 rounded-xl text-sm transition-all duration-300 {{ $isJadwalUjianActive ? 'text-white bg-white/10 font-bold' : 'text-slate-500 dark:text-slate-400 hover:text-white hover:bg-white/5 font-medium' }}">
                                <div class="flex items-center">
                                    <svg class="w-5 h-5 mr-3 transition-colors {{ $isJadwalUjianActive ? 'text-orange-400' : 'text-slate-500 group-hover:text-slate-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                                    <span class="sidebar-text">Jadwal Ujian</span>
                                </div>
                                <svg class="sidebar-arrow w-4 h-4 transition-transform duration-200" :class="{ 'rotate-90': open }" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                            </button>
                            <div x-show="open" x-cloak class="sidebar-dropdown-content pl-12 pr-2 py-1.5 space-y-1">
                                <a href="{{ route('seminar-schedules.index') }}" 
                                   class="flex items-center px-3 py-2 rounded-lg text-xs transition-all {{ request()->routeIs('seminar-schedules.*') ? 'text-orange-400 font-black bg-orange-500/10' : 'text-slate-500 dark:text-slate-400 hover:text-white hover:bg-white/5 font-medium' }}">
                                    • Jadwal Seminar
                                </a>
                                <a href="{{ route('thesis-defense-schedules.index') }}" 
                                   class="flex items-center px-3 py-2 rounded-lg text-xs transition-all {{ request()->routeIs('thesis-defense-schedules.*') ? 'text-orange-400 font-black bg-orange-500/10' : 'text-slate-500 dark:text-slate-400 hover:text-white hover:bg-white/5 font-medium' }}">
                                    • Jadwal Sidang
                                </a>
                            </div>
                        </div>

                        <!-- Dropdown: Tugas Penguji (Seminar & Sidang) -->
                        @php $isTugasPengujiActive = request()->routeIs('seminar-examiner.*') || request()->routeIs('defense-examiner.*'); @endphp
                        <div x-data="{ open: {{ $isTugasPengujiActive ? 'true' : 'false' }} }">
                            <button type="button" @click="if (sidebarCollapsed) { sidebarCollapsed = false; } open = !open" 
                                    data-tooltip="Tugas Penguji" title="Tugas Penguji"
                                    class="sidebar-link group w-full flex items-center justify-between px-4 py-3 rounded-xl text-sm transition-all duration-300 {{ $isTugasPengujiActive ? 'text-white bg-white/10 font-bold' : 'text-slate-500 dark:text-slate-400 hover:text-white hover:bg-white/5 font-medium' }}">
                                <div class="flex items-center">
                                    <svg class="w-5 h-5 mr-3 transition-colors {{ $isTugasPengujiActive ? 'text-orange-400' : 'text-slate-500 group-hover:text-slate-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"></path></svg>
                                    <span class="sidebar-text">Tugas Penguji</span>
                                </div>
                                <svg class="sidebar-arrow w-4 h-4 transition-transform duration-200" :class="{ 'rotate-90': open }" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                            </button>
                            <div x-show="open" x-cloak class="sidebar-dropdown-content pl-12 pr-2 py-1.5 space-y-1">
                                <a href="{{ route('seminar-examiner.index') }}" 
                                   class="flex items-center px-3 py-2 rounded-lg text-xs transition-all {{ request()->routeIs('seminar-examiner.*') ? 'text-orange-400 font-black bg-orange-500/10' : 'text-slate-500 dark:text-slate-400 hover:text-white hover:bg-white/5 font-medium' }}">
                                    • Penguji Seminar
                                </a>
                                <a href="{{ route('defense-examiner.index') }}" 
                                   class="flex items-center px-3 py-2 rounded-lg text-xs transition-all {{ request()->routeIs('defense-examiner.*') ? 'text-orange-400 font-black bg-orange-500/10' : 'text-slate-500 dark:text-slate-400 hover:text-white hover:bg-white/5 font-medium' }}">
                                    • Penguji Sidang
                                </a>
                            </div>
                        </div>
                    </nav>
                    @endif
                    @elseif($activeModule === 'perwalian')
                        @if(! $hideGeneralUtilityLinks)
                        <div class="sidebar-section-header px-4 pt-12 pb-4 border-t border-white/[0.05] mt-10">
                            <p class="sidebar-section-title text-[11px] font-extrabold text-slate-500 dark:text-slate-400 uppercase tracking-[0.18em]">Perwalian Akademik</p>
                            <div class="sidebar-section-divider hidden w-6 h-0.5 bg-white/10 rounded-full mx-auto my-2" title="Perwalian Akademik"></div>
                        </div>
                        @endif
                        <nav data-tour="sidebar-perwalian" class="space-y-1 mb-10">
                            <a href="{{ route('perwalian.schedule.index') }}"
                               data-tooltip="Jadwal Perwalian" title="Jadwal Perwalian"
                               class="sidebar-link group flex items-center px-4 py-3 rounded-xl text-sm transition-all duration-300 {{ request()->routeIs('perwalian.schedule.*') ? 'bg-gradient-to-r from-orange-600 to-orange-500 text-white font-bold shadow-lg shadow-orange-900/20' : 'text-slate-500 dark:text-slate-400 hover:text-white hover:bg-white/5 font-medium' }}">
                                <svg class="w-5 h-5 mr-3 transition-colors {{ request()->routeIs('perwalian.schedule.*') ? 'text-white' : 'text-slate-500 group-hover:text-slate-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
                                <span class="sidebar-text">Jadwal Perwalian</span>
                            </a>
                            @php
                                $perwalianHistoryLabel = Auth::user()->role === 'mahasiswa' ? 'Perwalian' : 'Riwayat Perwalian';
                            @endphp
                            <a href="{{ route('perwalian.history.index') }}"
                               data-tooltip="{{ $perwalianHistoryLabel }}" title="{{ $perwalianHistoryLabel }}"
                               class="sidebar-link group flex items-center px-4 py-3 rounded-xl text-sm transition-all duration-300 {{ request()->routeIs('perwalian.history.*') ? 'bg-gradient-to-r from-orange-600 to-orange-500 text-white font-bold shadow-lg shadow-orange-900/20' : 'text-slate-500 dark:text-slate-400 hover:text-white hover:bg-white/5 font-medium' }}">
                                <svg class="w-5 h-5 mr-3 transition-colors {{ request()->routeIs('perwalian.history.*') ? 'text-white' : 'text-slate-500 group-hover:text-slate-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                <span class="sidebar-text">{{ $perwalianHistoryLabel }}</span>
                            </a>
                            @if(in_array(Auth::user()->role, ['dosen', 'kaprodi', 'admin'], true))
                                <a href="{{ route('perwalian.students.index') }}"
                                   data-tooltip="Mahasiswa Perwalian" title="Mahasiswa Perwalian"
                                   class="sidebar-link group flex items-center px-4 py-3 rounded-xl text-sm transition-all duration-300 {{ request()->routeIs('perwalian.students.*') ? 'bg-gradient-to-r from-orange-600 to-orange-500 text-white font-bold shadow-lg shadow-orange-900/20' : 'text-slate-500 dark:text-slate-400 hover:text-white hover:bg-white/5 font-medium' }}">
                                    <svg class="w-5 h-5 mr-3 transition-colors {{ request()->routeIs('perwalian.students.*') ? 'text-white' : 'text-slate-500 group-hover:text-slate-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                                    <span class="sidebar-text">Mahasiswa Perwalian</span>
                                </a>
                                @if(Auth::user()->role === 'dosen')
                                    <a href="{{ route('perwalian.map.index') }}"
                                       data-tooltip="Peta Sebaran" title="Peta Sebaran"
                                       class="sidebar-link group flex items-center px-4 py-3 rounded-xl text-sm transition-all duration-300 {{ request()->routeIs('perwalian.map.*') ? 'bg-gradient-to-r from-orange-600 to-orange-500 text-white font-bold shadow-lg shadow-orange-900/20' : 'text-slate-500 dark:text-slate-400 hover:text-white hover:bg-white/5 font-medium' }}">
                                        <svg class="w-5 h-5 mr-3 transition-colors {{ request()->routeIs('perwalian.map.*') ? 'text-white' : 'text-slate-500 group-hover:text-slate-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                                        <span class="sidebar-text">Peta Sebaran</span>
                                    </a>
                                @endif
                            @endif
                            @if(Auth::user()->role === 'mahasiswa')
                                <a href="{{ route('perwalian.academic-history') }}"
                                   data-tooltip="Riwayat Akademik" title="Riwayat Akademik"
                                   class="sidebar-link group flex items-center px-4 py-3 rounded-xl text-sm transition-all duration-300 {{ request()->routeIs('perwalian.academic-history') ? 'bg-gradient-to-r from-orange-600 to-orange-500 text-white font-bold shadow-lg shadow-orange-900/20' : 'text-slate-500 dark:text-slate-400 hover:text-white hover:bg-white/5 font-medium' }}">
                                    <svg class="w-5 h-5 mr-3 transition-colors {{ request()->routeIs('perwalian.academic-history') ? 'text-white' : 'text-slate-500 group-hover:text-slate-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" /></svg>
                                    <span class="sidebar-text">Riwayat Akademik</span>
                                </a>
                            @endif
                            @if(in_array(Auth::user()->role, ['admin', 'kaprodi'], true))
                                <a href="{{ route('perwalian.assignments.index') }}"
                                   data-tooltip="Penetapan Dosen PA" title="Penetapan Dosen PA"
                                   class="sidebar-link group flex items-center px-4 py-3 rounded-xl text-sm transition-all duration-300 {{ request()->routeIs('perwalian.assignments.*') ? 'bg-gradient-to-r from-orange-600 to-orange-500 text-white font-bold shadow-lg shadow-orange-900/20' : 'text-slate-500 dark:text-slate-400 hover:text-white hover:bg-white/5 font-medium' }}">
                                    <svg class="w-5 h-5 mr-3 transition-colors {{ request()->routeIs('perwalian.assignments.*') ? 'text-white' : 'text-slate-500 group-hover:text-slate-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" /></svg>
                                    <span class="sidebar-text">Penetapan Dosen PA</span>
                                </a>
                            @endif
                        </nav>
                    @elseif($activeModule === 'mbkm')
                        @if(! $hideGeneralUtilityLinks)
                        <div class="sidebar-section-header px-4 pt-12 pb-4 border-t border-white/[0.05] mt-10">
                            <p class="sidebar-section-title text-[11px] font-extrabold text-slate-500 dark:text-slate-400 uppercase tracking-[0.18em]">MBKM &amp; Praktik Kerja</p>
                            <div class="sidebar-section-divider hidden w-6 h-0.5 bg-white/10 rounded-full mx-auto my-2" title="MBKM & Praktik Kerja"></div>
                        </div>
                        @endif
                        <nav data-tour="sidebar-mbkm" class="space-y-1 mb-10">
                            @php
                                $mbkmStudentsLabel = match (Auth::user()->role) {
                                    'mahasiswa' => 'Kegiatan MBKM Saya',
                                    'mitra' => 'Peserta MBKM',
                                    default => 'Mahasiswa MBKM',
                                };
                                $isMbkmStudentsActive = request()->routeIs('mbkm.students.*') || request()->routeIs('mbkm.registrations.*');
                            @endphp
                            <a href="{{ route('mbkm.students.index') }}"
                               data-tooltip="{{ $mbkmStudentsLabel }}" title="{{ $mbkmStudentsLabel }}"
                               class="sidebar-link group flex items-center px-4 py-3 rounded-xl text-sm transition-all duration-300 {{ $isMbkmStudentsActive ? 'bg-gradient-to-r from-orange-600 to-orange-500 text-white font-bold shadow-lg shadow-orange-900/20' : 'text-slate-500 dark:text-slate-400 hover:text-white hover:bg-white/5 font-medium' }}">
                                <svg class="w-5 h-5 mr-3 transition-colors {{ $isMbkmStudentsActive ? 'text-white' : 'text-slate-500 group-hover:text-slate-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                                <span class="sidebar-text">{{ $mbkmStudentsLabel }}</span>
                            </a>
                            @if(Auth::user()->role !== 'mitra')
                            <a href="{{ route('mbkm.mentoring.index') }}"
                               data-tooltip="Bimbingan MBKM" title="Bimbingan MBKM"
                               class="sidebar-link group flex items-center px-4 py-3 rounded-xl text-sm transition-all duration-300 {{ request()->routeIs('mbkm.mentoring.*') ? 'bg-gradient-to-r from-orange-600 to-orange-500 text-white font-bold shadow-lg shadow-orange-900/20' : 'text-slate-500 dark:text-slate-400 hover:text-white hover:bg-white/5 font-medium' }}">
                                <svg class="w-5 h-5 mr-3 transition-colors {{ request()->routeIs('mbkm.mentoring.*') ? 'text-white' : 'text-slate-500 group-hover:text-slate-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z" /></svg>
                                <span class="sidebar-text">Bimbingan MBKM</span>
                            </a>
                            <a href="{{ route('mbkm.seminars.index') }}"
                               data-tooltip="Seminar MBKM" title="Seminar MBKM"
                               class="sidebar-link group flex items-center px-4 py-3 rounded-xl text-sm transition-all duration-300 {{ request()->routeIs('mbkm.seminars.*') ? 'bg-gradient-to-r from-orange-600 to-orange-500 text-white font-bold shadow-lg shadow-orange-900/20' : 'text-slate-500 dark:text-slate-400 hover:text-white hover:bg-white/5 font-medium' }}">
                                <svg class="w-5 h-5 mr-3 transition-colors {{ request()->routeIs('mbkm.seminars.*') ? 'text-white' : 'text-slate-500 group-hover:text-slate-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
                                <span class="sidebar-text">Seminar MBKM</span>
                            </a>
                            @endif
                            @if(Auth::user()->role === 'mahasiswa')
                                @php
                                    $activeMbkmPeriodId = \App\Models\AcademicPeriod::activeFor('mbkm')?->id;
                                    $hasRegisteredMbkm = \App\Models\MbkmRegistration::query()
                                        ->where('student_id', Auth::id())
                                        ->where('status', '!=', \App\Models\MbkmRegistration::STATUS_REJECTED)
                                        ->where(function ($q) use ($activeMbkmPeriodId) {
                                            $q->whereIn('status', [
                                                \App\Models\MbkmRegistration::STATUS_PENDING,
                                                \App\Models\MbkmRegistration::STATUS_REVISION,
                                                \App\Models\MbkmRegistration::STATUS_APPROVED,
                                            ]);
                                            if ($activeMbkmPeriodId) {
                                                $q->orWhere('academic_period_id', $activeMbkmPeriodId);
                                            }
                                        })
                                        ->exists();
                                @endphp
                                @if($hasRegisteredMbkm)
                                    <span aria-disabled="true"
                                          data-tooltip="Pendaftaran MBKM (Sudah Terdaftar)" title="Anda sudah terdaftar pada program MBKM"
                                          class="sidebar-link flex items-center px-4 py-3 rounded-xl text-sm font-medium text-slate-500/60 dark:text-slate-500/60 opacity-60 cursor-not-allowed select-none">
                                        <svg class="w-5 h-5 mr-3 text-slate-500/60 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" /></svg>
                                        <span class="sidebar-text">Pendaftaran MBKM</span>
                                        <svg class="w-3.5 h-3.5 ml-auto text-slate-500/60 shrink-0 sidebar-text" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" /></svg>
                                    </span>
                                @else
                                    <a href="{{ route('mbkm.create') }}"
                                       data-tooltip="Pendaftaran MBKM" title="Pendaftaran MBKM"
                                       class="sidebar-link group flex items-center px-4 py-3 rounded-xl text-sm transition-all duration-300 {{ request()->routeIs('mbkm.create') ? 'bg-gradient-to-r from-orange-600 to-orange-500 text-white font-bold shadow-lg shadow-orange-900/20' : 'text-slate-500 dark:text-slate-400 hover:text-white hover:bg-white/5 font-medium' }}">
                                        <svg class="w-5 h-5 mr-3 transition-colors {{ request()->routeIs('mbkm.create') ? 'text-white' : 'text-slate-500 group-hover:text-slate-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" /></svg>
                                        <span class="sidebar-text">Pendaftaran MBKM</span>
                                    </a>
                                @endif
                            @endif
                            @if(in_array(Auth::user()->role, ['admin', 'kaprodi', 'dosen', 'mitra'], true))
                                <a href="{{ route('mbkm.attendances.index') }}"
                                   data-tooltip="Absensi MBKM" title="Absensi MBKM"
                                   class="sidebar-link group flex items-center px-4 py-3 rounded-xl text-sm transition-all duration-300 {{ request()->routeIs('mbkm.attendances.*') ? 'bg-gradient-to-r from-orange-600 to-orange-500 text-white font-bold shadow-lg shadow-orange-900/20' : 'text-slate-500 dark:text-slate-400 hover:text-white hover:bg-white/5 font-medium' }}">
                                    <svg class="w-5 h-5 mr-3 transition-colors {{ request()->routeIs('mbkm.attendances.*') ? 'text-white' : 'text-slate-500 group-hover:text-slate-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                                    <span class="sidebar-text">Absensi MBKM</span>
                                </a>
                            @endif
                            @if(in_array(Auth::user()->role, ['admin', 'kaprodi'], true))
                                <a href="{{ route('mbkm.logbooks.index') }}"
                                   data-tooltip="Logbook MBKM" title="Logbook MBKM"
                                   class="sidebar-link group flex items-center px-4 py-3 rounded-xl text-sm transition-all duration-300 {{ request()->routeIs('mbkm.logbooks.index') ? 'bg-gradient-to-r from-orange-600 to-orange-500 text-white font-bold shadow-lg shadow-orange-900/20' : 'text-slate-500 dark:text-slate-400 hover:text-white hover:bg-white/5 font-medium' }}">
                                    <svg class="w-5 h-5 mr-3 transition-colors {{ request()->routeIs('mbkm.logbooks.index') ? 'text-white' : 'text-slate-500 group-hover:text-slate-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" /></svg>
                                    <span class="sidebar-text">Logbook MBKM</span>
                                </a>
                                <a href="{{ route('mbkm.partners.index') }}"
                                   data-tooltip="Data Mitra & MoU" title="Data Mitra & MoU"
                                   class="sidebar-link group flex items-center px-4 py-3 rounded-xl text-sm transition-all duration-300 {{ request()->routeIs('mbkm.partners.*') ? 'bg-gradient-to-r from-orange-600 to-orange-500 text-white font-bold shadow-lg shadow-orange-900/20' : 'text-slate-500 dark:text-slate-400 hover:text-white hover:bg-white/5 font-medium' }}">
                                    <svg class="w-5 h-5 mr-3 transition-colors {{ request()->routeIs('mbkm.partners.*') ? 'text-white' : 'text-slate-500 group-hover:text-slate-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" /></svg>
                                    <span class="sidebar-text">Data Mitra &amp; MoU</span>
                                </a>
                            @endif
                        </nav>
                    @elseif($activeModule === 'capstone')
                        @if(! $hideGeneralUtilityLinks)
                        <div class="sidebar-section-header px-4 pt-10 pb-4 border-t border-white/[0.05] mt-8">
                            <span class="text-[11px] font-bold uppercase tracking-[0.2em] text-slate-500 dark:text-slate-400">Capstone Project</span>
                        </div>
                        @endif
                        <nav class="space-y-1.5 {{ $hideGeneralUtilityLinks ? 'mt-4' : '' }}">
                            @if(Auth::user()->role === 'mahasiswa')
                                <a href="{{ route('capstone.role-interest.index') }}"
                                   data-tooltip="Minat Peran Mahasiswa" title="Minat Peran Mahasiswa"
                                   class="sidebar-link group flex items-center px-4 py-3 rounded-xl text-sm transition-all duration-300 {{ request()->routeIs('capstone.role-interest.*') ? 'bg-gradient-to-r from-orange-600 to-orange-500 text-white font-bold shadow-lg shadow-orange-900/20' : 'text-slate-500 dark:text-slate-400 hover:text-white hover:bg-white/5 font-medium' }}">
                                    <svg class="w-5 h-5 mr-3 transition-colors {{ request()->routeIs('capstone.role-interest.*') ? 'text-white' : 'text-slate-500 group-hover:text-slate-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                                    <span class="sidebar-text">Minat Peran Mahasiswa</span>
                                </a>
                                <a href="{{ route('capstone.groups.index') }}"
                                   data-tooltip="Kelompok Capstone" title="Kelompok Capstone"
                                   class="sidebar-link group flex items-center px-4 py-3 rounded-xl text-sm transition-all duration-300 {{ request()->routeIs('capstone.groups.*') ? 'bg-gradient-to-r from-orange-600 to-orange-500 text-white font-bold shadow-lg shadow-orange-900/20' : 'text-slate-500 dark:text-slate-400 hover:text-white hover:bg-white/5 font-medium' }}">
                                    <svg class="w-5 h-5 mr-3 transition-colors {{ request()->routeIs('capstone.groups.*') ? 'text-white' : 'text-slate-500 group-hover:text-slate-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                                    <span class="sidebar-text">Kelompok Capstone</span>
                                </a>
                            @else
                                <a href="{{ route('capstone.role-interest.index') }}"
                                   data-tooltip="Hasil Minat Peran Mahasiswa" title="Hasil Minat Peran Mahasiswa"
                                   class="sidebar-link group flex items-center px-4 py-3 rounded-xl text-sm transition-all duration-300 {{ request()->routeIs('capstone.role-interest.*') ? 'bg-gradient-to-r from-orange-600 to-orange-500 text-white font-bold shadow-lg shadow-orange-900/20' : 'text-slate-500 dark:text-slate-400 hover:text-white hover:bg-white/5 font-medium' }}">
                                    <svg class="w-5 h-5 mr-3 transition-colors {{ request()->routeIs('capstone.role-interest.*') ? 'text-white' : 'text-slate-500 group-hover:text-slate-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                                    <span class="sidebar-text">Hasil Minat Peran Mahasiswa</span>
                                </a>
                                <a href="{{ route('capstone.groups.index') }}"
                                   data-tooltip="Kelompok Capstone" title="Kelompok Capstone"
                                   class="sidebar-link group flex items-center px-4 py-3 rounded-xl text-sm transition-all duration-300 {{ request()->routeIs('capstone.groups.*') ? 'bg-gradient-to-r from-orange-600 to-orange-500 text-white font-bold shadow-lg shadow-orange-900/20' : 'text-slate-500 dark:text-slate-400 hover:text-white hover:bg-white/5 font-medium' }}">
                                    <svg class="w-5 h-5 mr-3 transition-colors {{ request()->routeIs('capstone.groups.*') ? 'text-white' : 'text-slate-500 group-hover:text-slate-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                                    <span class="sidebar-text">Kelompok Capstone</span>
                                </a>
                            @endif
                            <a href="{{ route('capstone.milestones.index') }}"
                               data-tooltip="Milestone Project" title="Milestone Project"
                               class="sidebar-link group flex items-center px-4 py-3 rounded-xl text-sm transition-all duration-300 {{ request()->routeIs('capstone.milestones.*') ? 'bg-gradient-to-r from-orange-600 to-orange-500 text-white font-bold shadow-lg shadow-orange-900/20' : 'text-slate-500 dark:text-slate-400 hover:text-white hover:bg-white/5 font-medium' }}">
                                <svg class="w-5 h-5 mr-3 transition-colors {{ request()->routeIs('capstone.milestones.*') ? 'text-white' : 'text-slate-500 group-hover:text-slate-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 6h8M3 12h13M3 18h6m8-12h4m-2 6h2m-8 6h10" /></svg>
                                <span class="sidebar-text">Milestone Project</span>
                            </a>
                            <a href="{{ route('capstone.attendance.index') }}"
                               data-tooltip="Kehadiran & Log Bimbingan" title="Kehadiran & Log Bimbingan"
                               class="sidebar-link group flex items-center px-4 py-3 rounded-xl text-sm transition-all duration-300 {{ request()->routeIs('capstone.attendance.*', 'capstone.mentoring.*') ? 'bg-gradient-to-r from-orange-600 to-orange-500 text-white font-bold shadow-lg shadow-orange-900/20' : 'text-slate-500 dark:text-slate-400 hover:text-white hover:bg-white/5 font-medium' }}">
                                <svg class="w-5 h-5 mr-3 transition-colors {{ request()->routeIs('capstone.attendance.*', 'capstone.mentoring.*') ? 'text-white' : 'text-slate-500 group-hover:text-slate-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" /></svg>
                                <span class="sidebar-text">Kehadiran &amp; Log Bimbingan</span>
                            </a>
                            <a href="{{ route('capstone.report.index') }}"
                               data-tooltip="Laporan Capstone" title="Laporan Capstone"
                               class="sidebar-link group flex items-center px-4 py-3 rounded-xl text-sm transition-all duration-300 {{ request()->routeIs('capstone.report.*') ? 'bg-gradient-to-r from-orange-600 to-orange-500 text-white font-bold shadow-lg shadow-orange-900/20' : 'text-slate-500 dark:text-slate-400 hover:text-white hover:bg-white/5 font-medium' }}">
                                <svg class="w-5 h-5 mr-3 transition-colors {{ request()->routeIs('capstone.report.*') ? 'text-white' : 'text-slate-500 group-hover:text-slate-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z" /></svg>
                                <span class="sidebar-text">Laporan Capstone</span>
                            </a>
                            <a href="{{ route('capstone.deliverables.index') }}"
                               data-tooltip="Luaran Capstone" title="Luaran Capstone"
                               class="sidebar-link group flex items-center px-4 py-3 rounded-xl text-sm transition-all duration-300 {{ request()->routeIs('capstone.deliverables.*') ? 'bg-gradient-to-r from-orange-600 to-orange-500 text-white font-bold shadow-lg shadow-orange-900/20' : 'text-slate-500 dark:text-slate-400 hover:text-white hover:bg-white/5 font-medium' }}">
                                <svg class="w-5 h-5 mr-3 transition-colors {{ request()->routeIs('capstone.deliverables.*') ? 'text-white' : 'text-slate-500 group-hover:text-slate-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" /></svg>
                                <span class="sidebar-text">Luaran Capstone</span>
                            </a>
                            <a href="{{ route('capstone.presentations.index') }}"
                               data-tooltip="Jadwal Presentasi" title="Jadwal Presentasi"
                               class="sidebar-link group flex items-center px-4 py-3 rounded-xl text-sm transition-all duration-300 {{ request()->routeIs('capstone.presentations.*') ? 'bg-gradient-to-r from-orange-600 to-orange-500 text-white font-bold shadow-lg shadow-orange-900/20' : 'text-slate-500 dark:text-slate-400 hover:text-white hover:bg-white/5 font-medium' }}">
                                <svg class="w-5 h-5 mr-3 transition-colors {{ request()->routeIs('capstone.presentations.*') ? 'text-white' : 'text-slate-500 group-hover:text-slate-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
                                <span class="sidebar-text">Jadwal Presentasi</span>
                            </a>
                            <a href="{{ route('capstone.evaluations.index') }}"
                               data-tooltip="Penilaian Capstone" title="Penilaian Capstone"
                               class="sidebar-link group flex items-center px-4 py-3 rounded-xl text-sm transition-all duration-300 {{ request()->routeIs('capstone.evaluations.*') ? 'bg-gradient-to-r from-orange-600 to-orange-500 text-white font-bold shadow-lg shadow-orange-900/20' : 'text-slate-500 dark:text-slate-400 hover:text-white hover:bg-white/5 font-medium' }}">
                                <svg class="w-5 h-5 mr-3 transition-colors {{ request()->routeIs('capstone.evaluations.*') ? 'text-white' : 'text-slate-500 group-hover:text-slate-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z" /></svg>
                                <span class="sidebar-text">Penilaian Capstone</span>
                            </a>
                            @if(in_array(Auth::user()->role, ['admin', 'kaprodi'], true))
                                <a href="{{ route('capstone.lecturers.index') }}"
                                   data-tooltip="Plot Dosen Capstone" title="Plot Dosen Capstone"
                                   class="sidebar-link group flex items-center px-4 py-3 rounded-xl text-sm transition-all duration-300 {{ request()->routeIs('capstone.lecturers.*') ? 'bg-gradient-to-r from-orange-600 to-orange-500 text-white font-bold shadow-lg shadow-orange-900/20' : 'text-slate-500 dark:text-slate-400 hover:text-white hover:bg-white/5 font-medium' }}">
                                    <svg class="w-5 h-5 mr-3 transition-colors {{ request()->routeIs('capstone.lecturers.*') ? 'text-white' : 'text-slate-500 group-hover:text-slate-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" /></svg>
                                    <span class="sidebar-text">Plot Dosen Capstone</span>
                                </a>
                                <a href="{{ route('capstone.student-plots.index') }}"
                                   data-tooltip="Plot Mahasiswa Capstone" title="Plot Mahasiswa Capstone"
                                   class="sidebar-link group flex items-center px-4 py-3 rounded-xl text-sm transition-all duration-300 {{ request()->routeIs('capstone.student-plots.*') ? 'bg-gradient-to-r from-orange-600 to-orange-500 text-white font-bold shadow-lg shadow-orange-900/20' : 'text-slate-500 dark:text-slate-400 hover:text-white hover:bg-white/5 font-medium' }}">
                                    <svg class="w-5 h-5 mr-3 transition-colors {{ request()->routeIs('capstone.student-plots.*') ? 'text-white' : 'text-slate-500 group-hover:text-slate-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" /></svg>
                                    <span class="sidebar-text">Plot Mahasiswa Capstone</span>
                                </a>
                                <a href="{{ route('capstone.create', ['legacy' => 1]) }}"
                                   data-tooltip="Input Data Lama" title="Input Data Lama (Sem > 6)"
                                   class="sidebar-link group flex items-center px-4 py-3 rounded-xl text-sm transition-all duration-300 {{ request()->routeIs('capstone.create') ? 'bg-gradient-to-r from-orange-600 to-orange-500 text-white font-bold shadow-lg shadow-orange-900/20' : 'text-slate-500 dark:text-slate-400 hover:text-white hover:bg-white/5 font-medium' }}">
                                    <svg class="w-5 h-5 mr-3 transition-colors {{ request()->routeIs('capstone.create') ? 'text-white' : 'text-slate-500 group-hover:text-slate-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" /></svg>
                                    <span class="sidebar-text">Input Data Lama</span>
                                </a>
                            @endif
                        </nav>
                    @elseif($activeModule === 'executive' && in_array(Auth::user()->role, ['admin', 'kaprodi'], true))
                        @php
                            $execTaActive = request()->routeIs('executive.ta.*') || request()->routeIs('analytics.*') || request()->routeIs('monitoring.advanced-reporting') || request()->routeIs('monitoring.critical') || request()->routeIs('monitoring.weekly') || request()->routeIs('monitoring.activity*') || request()->routeIs('monitoring.uncompleted-mentoring*') || request()->routeIs('theses.unsubmitted-students*');
                            $execMbkmActive = request()->routeIs('executive.mbkm.*') || request()->routeIs('mbkm.analytics.*');
                            $execPerwalianActive = request()->routeIs('executive.perwalian.*') || request()->routeIs('perwalian.analytics.*') || request()->routeIs('perwalian.map.*') || request()->routeIs('perwalian.monitoring.*');
                            $execPbmActive = request()->routeIs('executive.pbm.*');
                            $execAlumniActive = request()->routeIs('executive.alumni.*') || request()->routeIs('alumni.analytics');
                            $execTaSection = request()->route('section') ?? 'funnel';
                            $execMbkmSection = request()->route('section') ?? 'ringkasan';
                            $execPerwalianSection = request()->route('section') ?? 'cakupan';
                            $execPbmSection = request()->route('section') ?? 'audit-kelas';
                            $execAlumniSection = request()->route('section') ?? 'alumni';
                        @endphp

                        <div class="sidebar-section-header px-4 pt-6 pb-3 border-t border-white/[0.05] mt-4">
                            <p class="sidebar-section-title text-[11px] font-extrabold text-slate-500 dark:text-slate-400 uppercase tracking-[0.18em]">Ringkasan &amp; Akreditasi</p>
                            <div class="sidebar-section-divider hidden w-6 h-0.5 bg-white/10 rounded-full mx-auto my-2" title="Ringkasan & Akreditasi"></div>
                        </div>
                        <nav class="space-y-1 mb-6">
                            <a href="{{ route('executive.workload') }}"
                               data-tooltip="Beban Kerja Dosen" title="Beban Kerja Dosen"
                               class="sidebar-link group flex items-center px-4 py-3 rounded-xl text-sm transition-all duration-300 {{ request()->routeIs('executive.workload') ? 'bg-gradient-to-r from-orange-600 to-orange-500 text-white font-bold shadow-lg shadow-orange-900/20' : 'text-slate-500 dark:text-slate-400 hover:text-white hover:bg-white/5 font-medium' }}">
                                <svg class="w-5 h-5 mr-3 transition-colors {{ request()->routeIs('executive.workload') ? 'text-white' : 'text-slate-500 group-hover:text-slate-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                                <span class="sidebar-text">Beban Kerja Dosen</span>
                            </a>
                            <a href="{{ route('executive.accreditation') }}"
                               data-tooltip="Laporan AMI & Akreditasi" title="Laporan AMI & Akreditasi"
                               class="sidebar-link group flex items-center px-4 py-3 rounded-xl text-sm transition-all duration-300 {{ request()->routeIs('executive.accreditation') ? 'bg-gradient-to-r from-orange-600 to-orange-500 text-white font-bold shadow-lg shadow-orange-900/20' : 'text-slate-500 dark:text-slate-400 hover:text-white hover:bg-white/5 font-medium' }}">
                                <svg class="w-5 h-5 mr-3 transition-colors {{ request()->routeIs('executive.accreditation') ? 'text-white' : 'text-slate-500 group-hover:text-slate-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                                <span class="sidebar-text">Laporan AMI &amp; Akreditasi</span>
                            </a>
                        </nav>

                        <div class="sidebar-section-header px-4 pt-6 pb-3 border-t border-white/[0.05]">
                            <p class="sidebar-section-title text-[11px] font-extrabold text-slate-500 dark:text-slate-400 uppercase tracking-[0.18em]">Pilar Monitoring</p>
                            <div class="sidebar-section-divider hidden w-6 h-0.5 bg-white/10 rounded-full mx-auto my-2" title="Pilar Monitoring"></div>
                        </div>

                        <nav class="space-y-1.5 mb-10"
                             x-data="{
                                openTa: @js($execTaActive),
                                openMbkm: @js($execMbkmActive),
                                openPerwalian: @js($execPerwalianActive),
                                openPbm: @js($execPbmActive),
                                openAlumni: @js($execAlumniActive),
                             }">
                            {{-- 1. Monitoring Tugas Akhir --}}
                            <div>
                                <button type="button"
                                        @click="openTa = !openTa"
                                        data-tooltip="Monitoring Tugas Akhir" title="Monitoring Tugas Akhir"
                                        class="sidebar-link w-full group flex items-center justify-between px-4 py-2.5 rounded-xl text-sm transition-all duration-300 cursor-pointer {{ $execTaActive ? 'bg-white/10 text-white font-bold' : 'text-slate-500 dark:text-slate-400 hover:text-white hover:bg-white/5 font-medium' }}">
                                    <span class="flex items-center min-w-0">
                                        <svg class="w-5 h-5 mr-3 shrink-0 {{ $execTaActive ? 'text-orange-400' : 'text-slate-500 group-hover:text-slate-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l9-5-9-5-9 5 9 5z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z" /></svg>
                                        <span class="sidebar-text truncate">1. Tugas Akhir</span>
                                    </span>
                                    <svg class="sidebar-text w-4 h-4 text-slate-400 transition-transform shrink-0" :class="openTa ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" /></svg>
                                </button>
                                <div x-show="openTa" x-collapse class="sidebar-text mt-1 ml-4 pl-3 border-l border-white/10 space-y-0.5">
                                    <a href="{{ route('executive.ta.index', 'funnel') }}"
                                       class="block px-3 py-2 rounded-lg text-xs transition-colors {{ request()->routeIs('executive.ta.*') ? 'bg-orange-600 text-white font-bold' : 'text-slate-400 hover:text-white hover:bg-white/5' }}">
                                        Monitoring Tugas Akhir
                                    </a>
                                    <a href="{{ route('monitoring.weekly') }}"
                                       class="block px-3 py-2 rounded-lg text-xs transition-colors {{ request()->routeIs('monitoring.weekly') ? 'bg-orange-600 text-white font-bold' : 'text-slate-400 hover:text-white hover:bg-white/5' }}">
                                        Monitoring Mingguan
                                    </a>
                                    <a href="{{ route('monitoring.activity') }}"
                                       class="block px-3 py-2 rounded-lg text-xs transition-colors {{ request()->routeIs('monitoring.activity*') ? 'bg-orange-600 text-white font-bold' : 'text-slate-400 hover:text-white hover:bg-white/5' }}">
                                        Radar Keaktifan
                                    </a>
                                    <a href="{{ route('monitoring.uncompleted-mentoring') }}"
                                       class="block px-3 py-2 rounded-lg text-xs transition-colors {{ request()->routeIs('monitoring.uncompleted-mentoring*') ? 'bg-orange-600 text-white font-bold' : 'text-slate-400 hover:text-white hover:bg-white/5' }}">
                                        Sesi Belum Selesai
                                    </a>
                                    <a href="{{ route('analytics.index') }}"
                                       class="block px-3 py-2 rounded-lg text-xs transition-colors {{ request()->routeIs('analytics.*') ? 'bg-orange-600 text-white font-bold' : 'text-slate-400 hover:text-white hover:bg-white/5' }}">
                                        Grafik Analitik
                                    </a>
                                    <a href="{{ route('monitoring.advanced-reporting') }}"
                                       class="block px-3 py-2 rounded-lg text-xs transition-colors {{ request()->routeIs('monitoring.advanced-reporting') ? 'bg-orange-600 text-white font-bold' : 'text-slate-400 hover:text-white hover:bg-white/5' }}">
                                        Statistik &amp; Pelaporan
                                    </a>
                                </div>
                            </div>

                            {{-- 2. Monitoring MBKM --}}
                            <div>
                                <button type="button"
                                        @click="openMbkm = !openMbkm"
                                        data-tooltip="Monitoring MBKM" title="Monitoring MBKM"
                                        class="sidebar-link w-full group flex items-center justify-between px-4 py-2.5 rounded-xl text-sm transition-all duration-300 cursor-pointer {{ $execMbkmActive ? 'bg-white/10 text-white font-bold' : 'text-slate-500 dark:text-slate-400 hover:text-white hover:bg-white/5 font-medium' }}">
                                    <span class="flex items-center min-w-0">
                                        <svg class="w-5 h-5 mr-3 shrink-0 {{ $execMbkmActive ? 'text-emerald-400' : 'text-slate-500 group-hover:text-slate-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" /></svg>
                                        <span class="sidebar-text truncate">2. MBKM / PDPS</span>
                                    </span>
                                    <svg class="sidebar-text w-4 h-4 text-slate-400 transition-transform shrink-0" :class="openMbkm ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" /></svg>
                                </button>
                                <div x-show="openMbkm" x-collapse class="sidebar-text mt-1 ml-4 pl-3 border-l border-white/10 space-y-0.5">
                                    <a href="{{ route('executive.mbkm.index', 'ringkasan') }}"
                                       class="block px-3 py-2 rounded-lg text-xs transition-colors {{ request()->routeIs('executive.mbkm.*') ? 'bg-orange-600 text-white font-bold' : 'text-slate-400 hover:text-white hover:bg-white/5' }}">
                                        Monitoring MBKM
                                    </a>
                                    <a href="{{ route('mbkm.analytics.index') }}"
                                       class="block px-3 py-2 rounded-lg text-xs transition-colors {{ request()->routeIs('mbkm.analytics.*') ? 'bg-orange-600 text-white font-bold' : 'text-slate-400 hover:text-white hover:bg-white/5' }}">
                                        Grafik Analitik MBKM
                                    </a>
                                </div>
                            </div>

                            {{-- 3. Monitoring Perwalian --}}
                            <div>
                                <button type="button"
                                        @click="openPerwalian = !openPerwalian"
                                        data-tooltip="Monitoring Perwalian" title="Monitoring Perwalian"
                                        class="sidebar-link w-full group flex items-center justify-between px-4 py-2.5 rounded-xl text-sm transition-all duration-300 cursor-pointer {{ $execPerwalianActive ? 'bg-white/10 text-white font-bold' : 'text-slate-500 dark:text-slate-400 hover:text-white hover:bg-white/5 font-medium' }}">
                                    <span class="flex items-center min-w-0">
                                        <svg class="w-5 h-5 mr-3 shrink-0 {{ $execPerwalianActive ? 'text-blue-400' : 'text-slate-500 group-hover:text-slate-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" /></svg>
                                        <span class="sidebar-text truncate">3. Perwalian (PA)</span>
                                    </span>
                                    <svg class="sidebar-text w-4 h-4 text-slate-400 transition-transform shrink-0" :class="openPerwalian ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" /></svg>
                                </button>
                                <div x-show="openPerwalian" x-collapse class="sidebar-text mt-1 ml-4 pl-3 border-l border-white/10 space-y-0.5">
                                    <a href="{{ route('executive.perwalian.index', 'cakupan') }}"
                                       class="block px-3 py-2 rounded-lg text-xs transition-colors {{ request()->routeIs('executive.perwalian.*') ? 'bg-orange-600 text-white font-bold' : 'text-slate-400 hover:text-white hover:bg-white/5' }}">
                                        Monitoring Perwalian
                                    </a>
                                    <a href="{{ route('perwalian.analytics.index') }}"
                                       class="block px-3 py-2 rounded-lg text-xs transition-colors {{ request()->routeIs('perwalian.analytics.*') ? 'bg-orange-600 text-white font-bold' : 'text-slate-400 hover:text-white hover:bg-white/5' }}">
                                        Grafik Perwalian
                                    </a>
                                    <a href="{{ route('perwalian.map.index') }}"
                                       class="block px-3 py-2 rounded-lg text-xs transition-colors {{ request()->routeIs('perwalian.map.*') ? 'bg-orange-600 text-white font-bold' : 'text-slate-400 hover:text-white hover:bg-white/5' }}">
                                        Peta Sebaran
                                    </a>
                                    <a href="{{ route('perwalian.monitoring.index') }}"
                                       class="block px-3 py-2 rounded-lg text-xs transition-colors {{ request()->routeIs('perwalian.monitoring.*') ? 'bg-orange-600 text-white font-bold' : 'text-slate-400 hover:text-white hover:bg-white/5' }}">
                                        Rekap &amp; Pengingat WA
                                    </a>
                                </div>
                            </div>

                            {{-- 4. Monitoring Perkuliahan (LMS) --}}
                            <div>
                                <button type="button"
                                        @click="openPbm = !openPbm"
                                        data-tooltip="Monitoring Perkuliahan" title="Monitoring Perkuliahan"
                                        class="sidebar-link w-full group flex items-center justify-between px-4 py-2.5 rounded-xl text-sm transition-all duration-300 cursor-pointer {{ $execPbmActive ? 'bg-white/10 text-white font-bold' : 'text-slate-500 dark:text-slate-400 hover:text-white hover:bg-white/5 font-medium' }}">
                                    <span class="flex items-center min-w-0">
                                        <svg class="w-5 h-5 mr-3 shrink-0 {{ $execPbmActive ? 'text-orange-400' : 'text-slate-500 group-hover:text-slate-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" /></svg>
                                        <span class="sidebar-text truncate">4. Perkuliahan (LMS)</span>
                                    </span>
                                    <svg class="sidebar-text w-4 h-4 text-slate-400 transition-transform shrink-0" :class="openPbm ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" /></svg>
                                </button>
                                <div x-show="openPbm" x-collapse class="sidebar-text mt-1 ml-4 pl-3 border-l border-white/10 space-y-0.5">
                                    <a href="{{ route('executive.pbm.index', 'audit-kelas') }}"
                                       class="block px-3 py-2 rounded-lg text-xs transition-colors {{ request()->routeIs('executive.pbm.*') ? 'bg-orange-600 text-white font-bold' : 'text-slate-400 hover:text-white hover:bg-white/5' }}">
                                        Audit &amp; Monitoring LMS
                                    </a>
                                    <a href="{{ route('system-management.lms.index') }}"
                                       class="block px-3 py-2 rounded-lg text-xs transition-colors text-slate-400 hover:text-white hover:bg-white/5">
                                        Pengaturan &amp; Explorer LMS
                                    </a>
                                </div>
                            </div>

                            {{-- 5. Monitoring Alumni, Tracer & Kepuasan --}}
                            <div>
                                <button type="button"
                                        @click="openAlumni = !openAlumni"
                                        data-tooltip="Alumni & Kepuasan" title="Alumni & Kepuasan"
                                        class="sidebar-link w-full group flex items-center justify-between px-4 py-2.5 rounded-xl text-sm transition-all duration-300 cursor-pointer {{ $execAlumniActive ? 'bg-white/10 text-white font-bold' : 'text-slate-500 dark:text-slate-400 hover:text-white hover:bg-white/5 font-medium' }}">
                                    <span class="flex items-center min-w-0">
                                        <svg class="w-5 h-5 mr-3 shrink-0 {{ $execAlumniActive ? 'text-orange-400' : 'text-slate-500 group-hover:text-slate-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z" /></svg>
                                        <span class="sidebar-text truncate">5. Alumni &amp; Kepuasan</span>
                                    </span>
                                    <svg class="sidebar-text w-4 h-4 text-slate-400 transition-transform shrink-0" :class="openAlumni ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" /></svg>
                                </button>
                                <div x-show="openAlumni" x-collapse class="sidebar-text mt-1 ml-4 pl-3 border-l border-white/10 space-y-0.5">
                                    <a href="{{ route('executive.alumni.index', 'alumni') }}"
                                       class="block px-3 py-2 rounded-lg text-xs transition-colors {{ request()->routeIs('executive.alumni.*') ? 'bg-orange-600 text-white font-bold' : 'text-slate-400 hover:text-white hover:bg-white/5' }}">
                                        Ringkasan Alumni &amp; Kepuasan
                                    </a>
                                    <a href="{{ route('alumni.analytics') }}"
                                       class="block px-3 py-2 rounded-lg text-xs transition-colors {{ request()->routeIs('alumni.analytics') ? 'bg-orange-600 text-white font-bold' : 'text-slate-400 hover:text-white hover:bg-white/5' }}">
                                        Analitik &amp; LKPS
                                    </a>
                                </div>
                            </div>
                        </nav>
                    @elseif($activeModule === 'alumni')
                        @if(! $hideGeneralUtilityLinks)
                        <div class="sidebar-section-header px-4 pt-10 pb-4 border-t border-white/[0.05] mt-8">
                            <p class="sidebar-section-title text-[11px] font-extrabold text-slate-500 dark:text-slate-400 uppercase tracking-[0.18em]">Pengelolaan Alumni</p>
                            <div class="sidebar-section-divider hidden w-6 h-0.5 bg-white/10 rounded-full mx-auto my-2" title="Pengelolaan Alumni"></div>
                        </div>
                        @endif
                        <nav class="space-y-1 mb-10">
                            <a href="{{ route('alumni.index') }}"
                               data-tooltip="Direktori Alumni" title="Direktori Alumni"
                               class="sidebar-link group flex items-center px-4 py-3 rounded-xl text-sm transition-all duration-300 {{ request()->routeIs('alumni.index') ? 'bg-gradient-to-r from-orange-600 to-orange-500 text-white font-bold shadow-lg shadow-orange-900/20' : 'text-slate-500 dark:text-slate-400 hover:text-white hover:bg-white/5 font-medium' }}">
                                <svg class="w-5 h-5 mr-3 transition-colors {{ request()->routeIs('alumni.index') ? 'text-white' : 'text-slate-500 group-hover:text-slate-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                                <span class="sidebar-text">Direktori Alumni</span>
                            </a>

                            @if(Auth::user()->role === 'mahasiswa')
                                <a href="{{ route('alumni.my-profile') }}"
                                   data-tooltip="Profil Karier Saya" title="Profil Karier Saya"
                                   class="sidebar-link group flex items-center px-4 py-3 rounded-xl text-sm transition-all duration-300 {{ request()->routeIs('alumni.my-profile') ? 'bg-gradient-to-r from-orange-600 to-orange-500 text-white font-bold shadow-lg shadow-orange-900/20' : 'text-slate-500 dark:text-slate-400 hover:text-white hover:bg-white/5 font-medium' }}">
                                    <svg class="w-5 h-5 mr-3 transition-colors {{ request()->routeIs('alumni.my-profile') ? 'text-white' : 'text-slate-500 group-hover:text-slate-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" /></svg>
                                    <span class="sidebar-text">Profil Karier Saya</span>
                                </a>
                            @endif

                            @if(!in_array(Auth::user()->role, ['admin', 'kaprodi'], true))
                                <a href="{{ route('alumni.analytics') }}"
                                   data-tooltip="Analitik & LKPS" title="Analitik & LKPS"
                                   class="sidebar-link group flex items-center px-4 py-3 rounded-xl text-sm transition-all duration-300 {{ request()->routeIs('alumni.analytics') ? 'bg-gradient-to-r from-orange-600 to-orange-500 text-white font-bold shadow-lg shadow-orange-900/20' : 'text-slate-500 dark:text-slate-400 hover:text-white hover:bg-white/5 font-medium' }}">
                                    <svg class="w-5 h-5 mr-3 transition-colors {{ request()->routeIs('alumni.analytics') ? 'text-white' : 'text-slate-500 group-hover:text-slate-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" /></svg>
                                    <span class="sidebar-text">Analitik &amp; LKPS</span>
                                </a>
                            @endif
                        </nav>
                    @elseif($activeModule === 'tracer_study')
                        @php $tracerRole = Auth::user()->role ?? 'mahasiswa'; @endphp
                        @if(! $hideGeneralUtilityLinks)
                        <div class="sidebar-section-header {{ $hideGeneralMenu ? 'px-4 mb-4' : 'px-4 pt-10 pb-4 border-t border-white/[0.05] mt-8' }}">
                            <p class="sidebar-section-title text-[11px] font-extrabold text-slate-500 dark:text-slate-400 uppercase tracking-[0.18em]">Tracer Study &amp; Survei</p>
                            <div class="sidebar-section-divider hidden w-6 h-0.5 bg-white/10 rounded-full mx-auto my-2" title="Tracer Study"></div>
                        </div>
                        @endif
                        <nav class="space-y-1 mb-10">
                            @if(in_array($tracerRole, ['dosen', 'mitra'], true) || ($tracerRole === 'mahasiswa' && ! $isGraduatedStudent))
                                <a href="{{ route('tracer-study.employer-surveys') }}"
                                   data-tooltip="Survei Kepuasan" title="Survei Kepuasan"
                                   class="sidebar-link group flex items-center px-4 py-3 rounded-xl text-sm transition-all duration-300 {{ request()->routeIs('tracer-study.employer-surveys') ? 'bg-gradient-to-r from-orange-600 to-orange-500 text-white font-bold shadow-lg shadow-orange-900/20' : 'text-slate-500 dark:text-slate-400 hover:text-white hover:bg-white/5 font-medium' }}">
                                    <svg class="w-5 h-5 mr-3 transition-colors {{ request()->routeIs('tracer-study.employer-surveys') ? 'text-white' : 'text-slate-500 group-hover:text-slate-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" /></svg>
                                    <span class="sidebar-text">Survei Kepuasan</span>
                                </a>
                            @elseif($isGraduatedStudent)
                                <a href="{{ route('tracer-study.questionnaire') }}"
                                   data-tooltip="Tracer Study" title="Tracer Study"
                                   class="sidebar-link group flex items-center px-4 py-3 rounded-xl text-sm transition-all duration-300 {{ request()->routeIs('tracer-study.questionnaire') ? 'bg-gradient-to-r from-orange-600 to-orange-500 text-white font-bold shadow-lg shadow-orange-900/20' : 'text-slate-500 dark:text-slate-400 hover:text-white hover:bg-white/5 font-medium' }}">
                                    <svg class="w-5 h-5 mr-3 transition-colors {{ request()->routeIs('tracer-study.questionnaire') ? 'text-white' : 'text-slate-500 group-hover:text-slate-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" /></svg>
                                    <span class="sidebar-text">Tracer Study</span>
                                </a>
                                <a href="{{ route('tracer-study.employer-surveys') }}"
                                   data-tooltip="Survei Kepuasan" title="Survei Kepuasan"
                                   class="sidebar-link group flex items-center px-4 py-3 rounded-xl text-sm transition-all duration-300 {{ request()->routeIs('tracer-study.employer-surveys') ? 'bg-gradient-to-r from-orange-600 to-orange-500 text-white font-bold shadow-lg shadow-orange-900/20' : 'text-slate-500 dark:text-slate-400 hover:text-white hover:bg-white/5 font-medium' }}">
                                    <svg class="w-5 h-5 mr-3 transition-colors {{ request()->routeIs('tracer-study.employer-surveys') ? 'text-white' : 'text-slate-500 group-hover:text-slate-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" /></svg>
                                    <span class="sidebar-text">Survei Kepuasan</span>
                                </a>
                            @else
                                <a href="{{ route('tracer-study.index') }}"
                                   data-tooltip="Rekap Tracer Study" title="Rekap Tracer Study"
                                   class="sidebar-link group flex items-center px-4 py-3 rounded-xl text-sm transition-all duration-300 {{ request()->routeIs('tracer-study.index') ? 'bg-gradient-to-r from-orange-600 to-orange-500 text-white font-bold shadow-lg shadow-orange-900/20' : 'text-slate-500 dark:text-slate-400 hover:text-white hover:bg-white/5 font-medium' }}">
                                    <svg class="w-5 h-5 mr-3 transition-colors {{ request()->routeIs('tracer-study.index') ? 'text-white' : 'text-slate-500 group-hover:text-slate-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" /></svg>
                                    <span class="sidebar-text">Rekap Tracer Study</span>
                                </a>
                                <a href="{{ route('tracer-study.employer-surveys') }}"
                                   data-tooltip="Hasil Survei Kepuasan" title="Hasil Survei Kepuasan"
                                   class="sidebar-link group flex items-center px-4 py-3 rounded-xl text-sm transition-all duration-300 {{ request()->routeIs('tracer-study.employer-surveys') ? 'bg-gradient-to-r from-orange-600 to-orange-500 text-white font-bold shadow-lg shadow-orange-900/20' : 'text-slate-500 dark:text-slate-400 hover:text-white hover:bg-white/5 font-medium' }}">
                                    <svg class="w-5 h-5 mr-3 transition-colors {{ request()->routeIs('tracer-study.employer-surveys') ? 'text-white' : 'text-slate-500 group-hover:text-slate-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" /></svg>
                                    <span class="sidebar-text">Hasil Survei Kepuasan</span>
                                </a>
                                <a href="{{ route('tracer-study.manage-surveys.index') }}"
                                   data-tooltip="Kelola Survei" title="Kelola Survei"
                                   class="sidebar-link group flex items-center px-4 py-3 rounded-xl text-sm transition-all duration-300 {{ request()->routeIs('tracer-study.manage-surveys.*') ? 'bg-gradient-to-r from-orange-600 to-orange-500 text-white font-bold shadow-lg shadow-orange-900/20' : 'text-slate-500 dark:text-slate-400 hover:text-white hover:bg-white/5 font-medium' }}">
                                    <svg class="w-5 h-5 mr-3 transition-colors {{ request()->routeIs('tracer-study.manage-surveys.*') ? 'text-white' : 'text-slate-500 group-hover:text-slate-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" /></svg>
                                    <span class="sidebar-text">Kelola Survei</span>
                                </a>
                            @endif
                        </nav>
                    @elseif($activeModule === 'sistem' && in_array(Auth::user()->role, ['admin', 'kaprodi'], true))
                        @php
                            $sistemOpenBugCount = cache()->remember('sidebar_open_bug_count', 30, function() {
                                try {
                                    if (\Illuminate\Support\Facades\Schema::hasTable('bug_reports')) {
                                        return \App\Models\BugReport::where('status', 'open')->count();
                                    }
                                } catch (\Throwable $e) {}
                                return 0;
                            });
                            $sistemMaintenanceOn = \App\Models\Setting::getMaintenanceConfig()['enabled'] ?? false;
                        @endphp

                        <div class="sidebar-section-header px-4 pt-12 pb-4 border-t border-white/[0.05] mt-10">
                            <p class="sidebar-section-title text-[11px] font-extrabold text-slate-500 dark:text-slate-400 uppercase tracking-[0.18em]">Pengguna &amp; Informasi</p>
                            <div class="sidebar-section-divider hidden w-6 h-0.5 bg-white/10 rounded-full mx-auto my-2" title="Pengguna & Informasi"></div>
                        </div>
                        <nav class="space-y-1 mb-8">
                            <a href="{{ route('users.index') }}"
                               data-tooltip="Data Pengguna" title="Data Pengguna"
                               class="sidebar-link group flex items-center px-4 py-3 rounded-xl text-sm transition-all duration-300 {{ request()->routeIs('users.*') ? 'bg-gradient-to-r from-orange-600 to-orange-500 text-white font-bold shadow-lg shadow-orange-900/20' : 'text-slate-500 dark:text-slate-400 hover:text-white hover:bg-white/5 font-medium' }}">
                                <svg class="w-5 h-5 mr-3 transition-colors {{ request()->routeIs('users.*') ? 'text-white' : 'text-slate-500 group-hover:text-slate-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" /></svg>
                                <span class="sidebar-text">Data Pengguna</span>
                            </a>
                            <a href="{{ route('announcements.index') }}"
                               data-tooltip="Pengumuman" title="Pengumuman"
                               class="sidebar-link group flex items-center px-4 py-3 rounded-xl text-sm transition-all duration-300 {{ request()->routeIs('announcements.*') ? 'bg-gradient-to-r from-orange-600 to-orange-500 text-white font-bold shadow-lg shadow-orange-900/20' : 'text-slate-500 dark:text-slate-400 hover:text-white hover:bg-white/5 font-medium' }}">
                                <svg class="w-5 h-5 mr-3 transition-colors {{ request()->routeIs('announcements.*') ? 'text-white' : 'text-slate-500 group-hover:text-slate-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z" /></svg>
                                <span class="sidebar-text">Pengumuman</span>
                            </a>
                            <a href="{{ route('faqs.manage') }}"
                               data-tooltip="Kelola FAQ" title="Kelola FAQ"
                               class="sidebar-link group flex items-center px-4 py-3 rounded-xl text-sm transition-all duration-300 {{ request()->routeIs('faqs.manage') ? 'bg-gradient-to-r from-orange-600 to-orange-500 text-white font-bold shadow-lg shadow-orange-900/20' : 'text-slate-500 dark:text-slate-400 hover:text-white hover:bg-white/5 font-medium' }}">
                                <svg class="w-5 h-5 mr-3 transition-colors {{ request()->routeIs('faqs.manage') ? 'text-white' : 'text-slate-500 group-hover:text-slate-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                <span class="sidebar-text">Kelola FAQ</span>
                            </a>
                        </nav>

                        <div class="sidebar-section-header px-4 pt-8 pb-4 border-t border-white/[0.05]">
                            <p class="sidebar-section-title text-[11px] font-extrabold text-slate-500 dark:text-slate-400 uppercase tracking-[0.18em]">Konfigurasi &amp; Integrasi</p>
                            <div class="sidebar-section-divider hidden w-6 h-0.5 bg-white/10 rounded-full mx-auto my-2" title="Konfigurasi & Integrasi"></div>
                        </div>
                        <nav class="space-y-1 mb-8">
                            <a href="{{ route('admin.academic-periods.index') }}"
                               data-tooltip="Periode Akademik" title="Periode Akademik"
                               class="sidebar-link group flex items-center px-4 py-3 rounded-xl text-sm transition-all duration-300 {{ request()->routeIs('admin.academic-periods.*') ? 'bg-gradient-to-r from-orange-600 to-orange-500 text-white font-bold shadow-lg shadow-orange-900/20' : 'text-slate-500 dark:text-slate-400 hover:text-white hover:bg-white/5 font-medium' }}">
                                <svg class="w-5 h-5 mr-3 transition-colors {{ request()->routeIs('admin.academic-periods.*') ? 'text-white' : 'text-slate-500 group-hover:text-slate-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
                                <span class="sidebar-text">Periode Akademik</span>
                            </a>
                            <a href="{{ route('waves.index') }}"
                               data-tooltip="Gelombang Pelaksanaan" title="Gelombang Pelaksanaan"
                               class="sidebar-link group flex items-center px-4 py-3 rounded-xl text-sm transition-all duration-300 {{ request()->routeIs('waves.*') ? 'bg-gradient-to-r from-orange-600 to-orange-500 text-white font-bold shadow-lg shadow-orange-900/20' : 'text-slate-500 dark:text-slate-400 hover:text-white hover:bg-white/5 font-medium' }}">
                                <svg class="w-5 h-5 mr-3 transition-colors {{ request()->routeIs('waves.*') ? 'text-white' : 'text-slate-500 group-hover:text-slate-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" /></svg>
                                <span class="sidebar-text">Gelombang Pelaksanaan</span>
                            </a>
                            <a href="{{ route('admin.letter-settings.index') }}"
                               data-tooltip="Pengaturan Nomor Surat" title="Pengaturan Nomor Surat"
                               class="sidebar-link group flex items-center px-4 py-3 rounded-xl text-sm transition-all duration-300 {{ request()->routeIs('admin.letter-settings.*') ? 'bg-gradient-to-r from-orange-600 to-orange-500 text-white font-bold shadow-lg shadow-orange-900/20' : 'text-slate-500 dark:text-slate-400 hover:text-white hover:bg-white/5 font-medium' }}">
                                <svg class="w-5 h-5 mr-3 transition-colors {{ request()->routeIs('admin.letter-settings.*') ? 'text-white' : 'text-slate-500 group-hover:text-slate-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                                <span class="sidebar-text">Pengaturan Nomor Surat</span>
                            </a>
                            <a href="{{ route('wa-templates.index') }}"
                               data-tooltip="Template WA" title="Template WA"
                               class="sidebar-link group flex items-center px-4 py-3 rounded-xl text-sm transition-all duration-300 {{ request()->routeIs('wa-templates.*') ? 'bg-gradient-to-r from-orange-600 to-orange-500 text-white font-bold shadow-lg shadow-orange-900/20' : 'text-slate-500 dark:text-slate-400 hover:text-white hover:bg-white/5 font-medium' }}">
                                <svg class="w-5 h-5 mr-3 transition-colors {{ request()->routeIs('wa-templates.*') ? 'text-white' : 'text-slate-500 group-hover:text-slate-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z" /></svg>
                                <span class="sidebar-text">Template WA</span>
                            </a>
                            <a href="{{ route('wa-broadcasts.index') }}"
                               data-tooltip="Broadcast WA" title="Broadcast WA"
                               class="sidebar-link group flex items-center px-4 py-3 rounded-xl text-sm transition-all duration-300 {{ request()->routeIs('wa-broadcasts.*') ? 'bg-gradient-to-r from-orange-600 to-orange-500 text-white font-bold shadow-lg shadow-orange-900/20' : 'text-slate-500 dark:text-slate-400 hover:text-white hover:bg-white/5 font-medium' }}">
                                <svg class="w-5 h-5 mr-3 transition-colors {{ request()->routeIs('wa-broadcasts.*') ? 'text-white' : 'text-slate-500 group-hover:text-slate-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8" /></svg>
                                <span class="sidebar-text">Broadcast WA</span>
                            </a>
                            <a href="{{ route('perwalian.neo-feeder.index') }}"
                               data-tooltip="Integrasi Neo Feeder" title="Integrasi Neo Feeder"
                               class="sidebar-link group flex items-center px-4 py-3 rounded-xl text-sm transition-all duration-300 {{ request()->routeIs('perwalian.neo-feeder.*') ? 'bg-gradient-to-r from-orange-600 to-orange-500 text-white font-bold shadow-lg shadow-orange-900/20' : 'text-slate-500 dark:text-slate-400 hover:text-white hover:bg-white/5 font-medium' }}">
                                <svg class="w-5 h-5 mr-3 transition-colors {{ request()->routeIs('perwalian.neo-feeder.*') ? 'text-white' : 'text-slate-500 group-hover:text-slate-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" /></svg>
                                <span class="sidebar-text">Integrasi Neo Feeder</span>
                            </a>
                            <a href="{{ route('system-management.lms.index') }}"
                               data-tooltip="Integrasi LMS Unsub" title="Integrasi LMS Unsub"
                               class="sidebar-link group flex items-center px-4 py-3 rounded-xl text-sm transition-all duration-300 {{ request()->routeIs('system-management.lms.*') ? 'bg-gradient-to-r from-orange-600 to-orange-500 text-white font-bold shadow-lg shadow-orange-900/20' : 'text-slate-500 dark:text-slate-400 hover:text-white hover:bg-white/5 font-medium' }}">
                                <svg class="w-5 h-5 mr-3 transition-colors {{ request()->routeIs('system-management.lms.*') ? 'text-white' : 'text-slate-500 group-hover:text-slate-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" /></svg>
                                <span class="sidebar-text">Integrasi LMS Unsub</span>
                            </a>
                        </nav>

                        <div class="sidebar-section-header px-4 pt-8 pb-4 border-t border-white/[0.05]">
                            <p class="sidebar-section-title text-[11px] font-extrabold text-slate-500 dark:text-slate-400 uppercase tracking-[0.18em]">Pemeliharaan Sistem</p>
                            <div class="sidebar-section-divider hidden w-6 h-0.5 bg-white/10 rounded-full mx-auto my-2" title="Pemeliharaan Sistem"></div>
                        </div>
                        <nav class="space-y-1 mb-10">
                            <a href="{{ route('admin.maintenance.index') }}"
                               data-tooltip="Mode Pemeliharaan" title="Mode Pemeliharaan"
                               class="sidebar-link group flex items-center justify-between px-4 py-3 rounded-xl text-sm transition-all duration-300 {{ request()->routeIs('admin.maintenance.*') ? 'bg-gradient-to-r from-orange-600 to-orange-500 text-white font-bold shadow-lg shadow-orange-900/20' : 'text-slate-500 dark:text-slate-400 hover:text-white hover:bg-white/5 font-medium' }}">
                                <span class="flex items-center min-w-0">
                                    <svg class="w-5 h-5 mr-3 transition-colors {{ request()->routeIs('admin.maintenance.*') ? 'text-white' : 'text-slate-500 group-hover:text-slate-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" /></svg>
                                    <span class="sidebar-text truncate">Mode Pemeliharaan</span>
                                </span>
                                @if($sistemMaintenanceOn)
                                    <span class="sidebar-badge px-1.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-500 text-slate-950 leading-none shrink-0">ON</span>
                                @endif
                            </a>
                            @if(Auth::user()->role === 'admin')
                                <a href="{{ route('admin.backups.index') }}"
                                   data-tooltip="Backup & Restore" title="Backup & Restore"
                                   class="sidebar-link group flex items-center px-4 py-3 rounded-xl text-sm transition-all duration-300 {{ request()->routeIs('admin.backups.*') ? 'bg-gradient-to-r from-orange-600 to-orange-500 text-white font-bold shadow-lg shadow-orange-900/20' : 'text-slate-500 dark:text-slate-400 hover:text-white hover:bg-white/5 font-medium' }}">
                                    <svg class="w-5 h-5 mr-3 transition-colors {{ request()->routeIs('admin.backups.*') ? 'text-white' : 'text-slate-500 group-hover:text-slate-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4m0 5c0 2.21-3.582 4-8 4s-8-1.79-8-4" /></svg>
                                    <span class="sidebar-text">Backup &amp; Restore</span>
                                </a>
                            @endif
                            <a href="{{ route('admin.logs') }}"
                               data-tooltip="Log Sistem" title="Log Sistem"
                               class="sidebar-link group flex items-center px-4 py-3 rounded-xl text-sm transition-all duration-300 {{ request()->routeIs('admin.logs*') ? 'bg-gradient-to-r from-orange-600 to-orange-500 text-white font-bold shadow-lg shadow-orange-900/20' : 'text-slate-500 dark:text-slate-400 hover:text-white hover:bg-white/5 font-medium' }}">
                                <svg class="w-5 h-5 mr-3 transition-colors {{ request()->routeIs('admin.logs*') ? 'text-white' : 'text-slate-500 group-hover:text-slate-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" /></svg>
                                <span class="sidebar-text">Log Sistem</span>
                            </a>
                            <a href="{{ route('admin.bug-reports.index') }}"
                               data-tooltip="Laporan Bug" title="Laporan Bug"
                               class="sidebar-link group flex items-center justify-between px-4 py-3 rounded-xl text-sm transition-all duration-300 {{ request()->routeIs('admin.bug-reports.*') ? 'bg-gradient-to-r from-orange-600 to-orange-500 text-white font-bold shadow-lg shadow-orange-900/20' : 'text-slate-500 dark:text-slate-400 hover:text-white hover:bg-white/5 font-medium' }}">
                                <span class="flex items-center min-w-0">
                                    <svg class="w-5 h-5 mr-3 transition-colors {{ request()->routeIs('admin.bug-reports.*') ? 'text-white' : 'text-slate-500 group-hover:text-slate-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" /></svg>
                                    <span class="sidebar-text truncate">Laporan Bug</span>
                                </span>
                                @if($sistemOpenBugCount > 0)
                                    <span class="sidebar-badge px-1.5 py-0.5 rounded-full text-[11px] font-black bg-rose-500 text-white leading-none shrink-0">{{ $sistemOpenBugCount }}</span>
                                @endif
                            </a>
                            @if(Auth::user()->role === 'admin')
                                <a href="{{ route('system.clear-cache', ['migrate' => 1]) }}"
                                   target="_blank"
                                   data-confirm="Bersihkan cache sistem dan jalankan migrasi database sekarang?"
                                   data-confirm-title="Bersihkan Cache &amp; Migrasi"
                                   data-confirm-type="warning"
                                   data-confirm-button="Ya, Jalankan"
                                   data-tooltip="Bersihkan Cache" title="Bersihkan Cache"
                                   class="sidebar-link group flex items-center px-4 py-3 rounded-xl text-sm transition-all duration-300 text-slate-500 dark:text-slate-400 hover:text-amber-400 hover:bg-white/5 font-medium">
                                    <svg class="w-5 h-5 mr-3 transition-colors text-slate-500 group-hover:text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" /></svg>
                                    <span class="sidebar-text">Bersihkan Cache</span>
                                </a>
                            @endif
                        </nav>
                    @endif
                </div>
            </aside>
