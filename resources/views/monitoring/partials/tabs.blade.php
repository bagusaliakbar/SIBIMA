@if(! request()->routeIs('monitoring.index'))
    @php
        $uncompletedCount = 0;
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('mentoring_sessions')) {
                $uncompletedCount = \App\Models\MentoringSession::whereNotIn('status', ['completed', 'rejected'])
                    ->where('scheduled_at', '<=', now())
                    ->count();
            }
        } catch (\Throwable $e) {
            $uncompletedCount = 0;
        }
    @endphp
    <div class="bg-white dark:bg-slate-800 p-1.5 rounded-2xl shadow-xs border border-slate-200/80 dark:border-slate-700/80 flex flex-wrap items-center gap-1.5 mb-6">
        <!-- Tab 1: Monitoring Bimbingan Mingguan -->
        <a href="{{ route('monitoring.weekly') }}"
           class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs sm:text-sm font-bold transition-all duration-200 {{ request()->routeIs('monitoring.weekly') ? 'bg-orange-600 text-white shadow-sm shadow-orange-600/30' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white hover:bg-slate-100/80 dark:hover:bg-slate-700/50' }}">
            <svg class="w-4 h-4 {{ request()->routeIs('monitoring.weekly') ? 'text-white' : 'text-slate-400 dark:text-slate-500' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
            </svg>
            <span>Monitoring Mingguan</span>
            <span class="px-2 py-0.5 text-[11px] font-black rounded-full uppercase tracking-wider {{ request()->routeIs('monitoring.weekly') ? 'bg-white/20 text-white' : 'bg-orange-100 dark:bg-orange-950/50 text-orange-700 dark:text-orange-400 border border-orange-200/60 dark:border-orange-800/40' }}">
                Wajib P1 &amp; P2
            </span>
        </a>

        <!-- Tab 2: Radar Keaktifan & Leaderboard Bimbingan -->
        <a href="{{ route('monitoring.activity') }}"
           class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs sm:text-sm font-bold transition-all duration-200 {{ request()->routeIs('monitoring.activity*') ? 'bg-orange-600 text-white shadow-sm shadow-orange-600/30' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white hover:bg-slate-100/80 dark:hover:bg-slate-700/50' }}">
            <svg class="w-4 h-4 {{ request()->routeIs('monitoring.activity*') ? 'text-white' : 'text-amber-500' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path>
            </svg>
            <span>Radar Keaktifan</span>
            <span class="px-2 py-0.5 text-[11px] font-black rounded-full uppercase tracking-wider {{ request()->routeIs('monitoring.activity*') ? 'bg-white/20 text-white' : 'bg-amber-100 dark:bg-amber-950/50 text-amber-700 dark:text-amber-300 border border-amber-200/60 dark:border-amber-800/40' }}">
                Ranking
            </span>
        </a>

        <!-- Tab 3: Sesi Belum Selesai (Dosen) -->
        <a href="{{ route('monitoring.uncompleted-mentoring') }}"
           class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs sm:text-sm font-bold transition-all duration-200 {{ request()->routeIs('monitoring.uncompleted-mentoring*') ? 'bg-orange-600 text-white shadow-sm shadow-orange-600/30' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white hover:bg-slate-100/80 dark:hover:bg-slate-700/50' }}">
            <svg class="w-4 h-4 {{ request()->routeIs('monitoring.uncompleted-mentoring*') ? 'text-white' : 'text-rose-500 dark:text-rose-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
            </svg>
            <span>Sesi Belum Selesai</span>
            @if($uncompletedCount > 0)
                <span class="px-2 py-0.5 text-[11px] font-black rounded-full uppercase tracking-wider {{ request()->routeIs('monitoring.uncompleted-mentoring*') ? 'bg-white/20 text-white' : 'bg-rose-100 dark:bg-rose-950/80 text-rose-700 dark:text-rose-300 border border-rose-200/60 dark:border-rose-800/40' }}">
                    {{ $uncompletedCount }}
                </span>
            @endif
        </a>
    </div>
@endif
