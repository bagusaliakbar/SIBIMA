                @php
                    $topbarUser = Auth::user();
                    $topbarModules = collect(config('modules.items', []))
                        ->filter(fn ($m) => in_array($topbarUser->role ?? 'mahasiswa', $m['roles'] ?? [], true));
                    $topbarActiveModuleKey = $resolvedActiveModule ?? 'skripsi';
                    $topbarCurrentModule = $topbarModules->get($topbarActiveModuleKey) ?? $topbarModules->first();
                    $topbarActivePeriod = null;
                    try {
                        $topbarActivePeriod = \App\Models\AcademicPeriod::active();
                    } catch (\Throwable $e) {
                        $topbarActivePeriod = null;
                    }
                @endphp

                <!-- Top Header (Clean & Modern, Fluid Mobile Height h-14 sm:h-20) -->
                <header class="h-14 sm:h-20 bg-white dark:bg-slate-800 border-b border-slate-100 dark:border-slate-700 flex items-center justify-between px-3 sm:px-6 lg:px-10 shrink-0 transition-all duration-300">
                    <div class="flex items-center md:hidden gap-1.5 sm:gap-2">
                        <!-- Hamburger toggle for mobile sidebar -->
                        <button type="button" @click="sidebarOpen = !sidebarOpen" :aria-expanded="sidebarOpen" aria-label="Buka atau tutup menu navigasi" title="Menu Navigasi" class="w-10 h-10 rounded-xl flex items-center justify-center text-slate-500 dark:text-slate-400 hover:text-orange-600 dark:hover:text-orange-400 hover:bg-orange-50 dark:hover:bg-slate-700/50 transition-all cursor-pointer">
                            <svg aria-hidden="true" class="w-5 h-5 sm:w-6 sm:h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4 6h16M4 12h16M4 18h16" />
                            </svg>
                        </button>
                        <a href="{{ route('portal.index') }}" class="flex items-center gap-1.5 sm:gap-2" title="Kembali ke Portal Modul">
                            <img src="{{ asset('logo_unsub.png') }}" alt="Logo UNSUB" class="w-7 h-7 sm:w-8 sm:h-8 object-contain">
                            <span class="text-base sm:text-lg font-black text-slate-800 dark:text-white tracking-tighter">SIBIMA</span>
                        </a>
                    </div>

                    <!-- Desktop Sidebar Toggle & Modular Switcher -->
                    <div class="hidden md:flex items-center gap-2.5">
                        <button type="button" 
                                @click="sidebarCollapsed = !sidebarCollapsed" 
                                :aria-expanded="!sidebarCollapsed"
                                :aria-label="sidebarCollapsed ? 'Perluas Sidebar' : 'Kecilkan Sidebar'"
                                class="h-10 px-3.5 rounded-xl flex items-center gap-2 text-slate-500 dark:text-slate-400 hover:text-orange-600 dark:hover:text-orange-400 hover:bg-orange-50/80 dark:hover:bg-slate-700/60 transition-all border border-slate-200/80 dark:border-slate-700/60 shadow-xs cursor-pointer group"
                                :title="sidebarCollapsed ? 'Perluas Sidebar' : 'Kecilkan Sidebar'">
                            <div class="w-5 h-5 flex items-center justify-center transition-colors">
                                <svg aria-hidden="true" class="w-5 h-5 transition-transform duration-300" :class="{ 'rotate-180': sidebarCollapsed }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h10M4 18h14" />
                                </svg>
                            </div>
                            <span class="text-xs font-bold text-slate-600 dark:text-slate-300 group-hover:text-orange-600 dark:group-hover:text-orange-400 transition-colors" x-text="sidebarCollapsed ? 'Buka Menu' : 'Kecilkan'"></span>
                        </button>

                        @if($topbarCurrentModule)
                        <div class="relative" x-data="{ modOpen: false }">
                            <button
                                type="button"
                                @click="modOpen = !modOpen"
                                @keydown.escape.window="modOpen = false"
                                class="h-10 px-3.5 rounded-xl flex items-center gap-2 bg-slate-50 hover:bg-slate-100 dark:bg-slate-900/70 dark:hover:bg-slate-700/70 border border-slate-200 dark:border-slate-700 text-xs font-bold text-slate-700 dark:text-slate-200 transition-colors cursor-pointer"
                            >
                                <span class="w-2 h-2 rounded-full {{ $topbarActiveModuleKey === 'perwalian' ? 'bg-blue-500' : ($topbarActiveModuleKey === 'mbkm' ? 'bg-emerald-500' : ($topbarActiveModuleKey === 'executive' ? 'bg-rose-500' : ($topbarActiveModuleKey === 'alumni' ? 'bg-indigo-500' : ($topbarActiveModuleKey === 'tracer_study' ? 'bg-amber-500' : ($topbarActiveModuleKey === 'sistem' ? 'bg-slate-600 dark:bg-slate-400' : 'bg-orange-500'))))) }}"></span>
                                <span>{{ $topbarCurrentModule['short_name'] }}</span>
                                <svg class="w-3.5 h-3.5 text-slate-400 transition-transform" :class="{ 'rotate-180': modOpen }" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                </svg>
                            </button>

                            <div
                                x-show="modOpen"
                                x-cloak
                                @click.away="modOpen = false"
                                x-transition
                                class="absolute left-0 mt-2 w-72 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 shadow-xl py-2 z-50"
                            >
                                <div class="px-3.5 py-1.5 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between">
                                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Ganti Modul</span>
                                    <a href="{{ route('portal.index') }}" class="text-[11px] font-semibold text-orange-600 dark:text-orange-400 hover:underline">Portal Hub</a>
                                </div>
                                <div class="p-1.5 space-y-1">
                                    @foreach($topbarModules as $mod)
                                        @if($mod['is_available'] ?? false)
                                            <a
                                                href="{{ route('portal.switch', $mod['key']) }}"
                                                class="flex items-start gap-2.5 px-3 py-2 rounded-xl transition-colors {{ $topbarActiveModuleKey === $mod['key'] ? 'bg-orange-50 dark:bg-orange-950/40 text-orange-900 dark:text-orange-100' : 'hover:bg-slate-50 dark:hover:bg-slate-800 text-slate-700 dark:text-slate-200' }}"
                                            >
                                                <span class="w-2 h-2 rounded-full mt-1.5 shrink-0 {{ $mod['accent'] === 'blue' ? 'bg-blue-500' : ($mod['accent'] === 'emerald' ? 'bg-emerald-500' : ($mod['accent'] === 'rose' ? 'bg-rose-500' : ($mod['accent'] === 'indigo' ? 'bg-indigo-500' : ($mod['accent'] === 'amber' ? 'bg-amber-500' : ($mod['accent'] === 'slate' ? 'bg-slate-600 dark:bg-slate-400' : 'bg-orange-500'))))) }}"></span>
                                                <div class="min-w-0 flex-1">
                                                    <div class="flex items-center justify-between gap-2">
                                                        <p class="text-xs font-bold leading-tight">{{ $mod['name'] }}</p>
                                                        @if($mod['key'] === 'alumni' && $topbarUser && ! $topbarUser->isAlumniEligible())
                                                            <span class="px-1.5 py-0.5 rounded-md bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60 text-[10px] font-semibold shrink-0">Khusus Lulusan</span>
                                                        @endif
                                                    </div>
                                                    <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate mt-0.5">{{ $mod['tagline'] }}</p>
                                                </div>
                                            </a>
                                        @else
                                            <div
                                                aria-disabled="true"
                                                class="flex items-start justify-between gap-2 px-3 py-2 rounded-xl opacity-60 cursor-not-allowed select-none text-slate-500 dark:text-slate-400"
                                            >
                                                <div class="flex items-start gap-2.5 min-w-0">
                                                    <span class="w-2 h-2 rounded-full mt-1.5 shrink-0 {{ $mod['accent'] === 'blue' ? 'bg-blue-400' : ($mod['accent'] === 'emerald' ? 'bg-emerald-400' : 'bg-orange-400') }}"></span>
                                                    <div class="min-w-0">
                                                        <p class="text-xs font-bold leading-tight">{{ $mod['name'] }}</p>
                                                        <p class="text-[11px] text-slate-400 dark:text-slate-500 truncate mt-0.5">{{ $mod['tagline'] }}</p>
                                                    </div>
                                                </div>
                                                <span class="px-1.5 py-0.5 rounded-md bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60 text-[10px] font-semibold shrink-0 mt-0.5">
                                                    Coming Soon
                                                </span>
                                            </div>
                                        @endif
                                    @endforeach
                                </div>
                            </div>
                        </div>
                        @endif

                        @if($topbarActivePeriod)
                            @if(in_array($topbarUser->role ?? '', ['admin', 'kaprodi'], true))
                                <a href="{{ route('admin.academic-periods.index') }}" class="hidden xl:inline-flex items-center gap-1.5 h-10 px-3 rounded-xl bg-emerald-50 hover:bg-emerald-100 dark:bg-emerald-950/30 dark:hover:bg-emerald-900/40 border border-emerald-200 dark:border-emerald-800/60 text-xs font-semibold text-emerald-800 dark:text-emerald-300 transition-colors" title="Kelola Periode Akademik">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                    <span>{{ $topbarActivePeriod->name }}</span>
                                </a>
                            @else
                                <span class="hidden xl:inline-flex items-center gap-1.5 h-10 px-3 rounded-xl bg-slate-50 dark:bg-slate-900/70 border border-slate-200 dark:border-slate-700 text-xs font-semibold text-slate-600 dark:text-slate-300">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                    <span>{{ $topbarActivePeriod->name }}</span>
                                </span>
                            @endif
                        @endif
                    </div>



                    <div class="flex items-center space-x-1 sm:space-x-5">
                        <div class="flex items-center space-x-0.5 sm:space-x-2">
                            @include('layouts.partials.skripsi-tour-widget')
                            <!-- Quick Search Trigger (Icon-only, left of Dark/Light Mode) -->
                            <button type="button" @click="$dispatch('sibima-open-search')" aria-label="Buka Pencarian Cepat (Ctrl+K)" class="w-10 h-10 rounded-xl flex items-center justify-center text-slate-500 dark:text-slate-400 hover:text-orange-600 dark:hover:text-orange-400 hover:bg-orange-50 dark:hover:bg-slate-700 transition-all cursor-pointer" title="Cari Cepat (Ctrl+K)">
                                <svg aria-hidden="true" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                            </button>
                            <!-- Dark Mode Toggle -->
                            <button type="button" @click="darkMode = !darkMode" :aria-label="darkMode ? 'Aktifkan Mode Terang' : 'Aktifkan Mode Gelap'" class="w-10 h-10 rounded-xl flex items-center justify-center text-slate-500 dark:text-slate-400 hover:text-orange-600 dark:hover:text-orange-400 hover:bg-orange-50 dark:hover:bg-slate-700 transition-all relative cursor-pointer" title="Toggle Mode Gelap/Terang">
                                <svg aria-hidden="true" x-cloak x-show="!darkMode" class="w-5 h-5 dark:hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"></path></svg>
                                <svg aria-hidden="true" x-cloak x-show="darkMode" class="w-5 h-5 text-yellow-400 hidden dark:block" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                            </button>

                            @include('layouts.partials.notification-dropdown')

                            <!-- Cool Divider -->
                            <div class="h-5 sm:h-6 w-px bg-slate-200 dark:bg-slate-700 mx-0.5 sm:mx-1 self-center"></div>

                            <!-- Logout Button (Direct Button Sibling for Perfect Flexbox Alignment) -->
                            <form id="header-logout-form" method="POST" action="{{ route('logout') }}" class="hidden">
                                @csrf
                            </form>
                            <button type="button" 
                                    onclick="event.preventDefault(); document.getElementById('header-logout-form').submit();" 
                                    aria-label="Keluar dari akun"
                                    class="w-10 h-10 rounded-xl flex items-center justify-center text-slate-500 dark:text-slate-400 hover:text-rose-600 dark:hover:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-900/20 transition-all group cursor-pointer" 
                                    title="Keluar">
                                <svg aria-hidden="true" class="w-5 h-5 group-hover:scale-110 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>
                            </button>
                        </div>

                        <audio id="notif-sound" preload="none" class="hidden" hidden>
                            <source src="{{ asset('sounds/notification.mp3') }}" type="audio/mpeg">
                        </audio>

                        @include('layouts.partials.notification-script')
                        
                        <a href="{{ route('profile.edit') }}" aria-label="Buka profil {{ Auth::user()->name }}" class="flex items-center pl-2.5 sm:pl-5 border-l border-slate-100 dark:border-slate-700 ml-1 sm:ml-2 group/profile">
                            <div class="hidden sm:flex flex-col items-end mr-4">
                                <span class="text-xs font-bold text-slate-800 dark:text-slate-200 leading-none mb-1 group-hover/profile:text-orange-600 transition-colors">{{ Auth::user()->name }}</span>
                                <span class="text-[11px] font-black text-orange-600 uppercase tracking-widest">{{ Auth::user()->role }}</span>
                            </div>
                            <div class="w-10 h-10 rounded-xl overflow-hidden shadow-md shadow-orange-200 dark:shadow-none ring-2 ring-white dark:ring-slate-700 cursor-pointer hover:scale-105 transition-transform relative group">
                                <img src="{{ Auth::user()->avatar_url }}" alt="{{ Auth::user()->name }}" class="w-full h-full object-cover">
                                <div class="absolute inset-0 bg-white/20 opacity-0 group-hover:opacity-100 transition-opacity"></div>
                            </div>
                        </a>
                    </div>
                </header>
