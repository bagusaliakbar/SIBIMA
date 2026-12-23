<section class="grid grid-cols-2 lg:grid-cols-4 gap-4">
    <a href="{{ route('perwalian.students.index') }}" class="group bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 hover:border-orange-300 dark:hover:border-orange-700 rounded-2xl p-4 sm:p-5 shadow-sm flex items-start justify-between gap-3 transition-colors">
        <div>
            <p class="text-xs font-medium text-slate-500 dark:text-slate-400 group-hover:text-slate-700 dark:group-hover:text-slate-200">Mahasiswa Bimbingan</p>
            <p class="text-2xl font-bold text-slate-800 dark:text-slate-100 mt-1 tabular-nums">{{ $dashboard['total'] }}</p>
        </div>
        <span class="w-10 h-10 rounded-xl bg-slate-50 dark:bg-slate-800/70 border border-slate-200 dark:border-slate-700 text-slate-500 dark:text-slate-400 flex items-center justify-center shrink-0">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
        </span>
    </a>
    <a href="{{ route('perwalian.students.index', ['status' => 'sudah']) }}" class="group bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 hover:border-emerald-300 dark:hover:border-emerald-700 rounded-2xl p-4 sm:p-5 shadow-sm flex items-start justify-between gap-3 transition-colors">
        <div>
            <p class="text-xs font-medium text-slate-500 dark:text-slate-400 group-hover:text-emerald-700 dark:group-hover:text-emerald-300">Sudah Perwalian</p>
            <p class="text-2xl font-bold text-emerald-600 dark:text-emerald-400 mt-1 tabular-nums">{{ $dashboard['completed'] }}</p>
        </div>
        <span class="w-10 h-10 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
        </span>
    </a>
    <a href="{{ route('perwalian.students.index', ['status' => 'belum']) }}" class="group bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 hover:border-rose-300 dark:hover:border-rose-700 rounded-2xl p-4 sm:p-5 shadow-sm flex items-start justify-between gap-3 transition-colors">
        <div>
            <p class="text-xs font-medium text-slate-500 dark:text-slate-400 group-hover:text-rose-700 dark:group-hover:text-rose-300">Belum Perwalian</p>
            <p class="text-2xl font-bold text-rose-600 dark:text-rose-400 mt-1 tabular-nums">{{ $dashboard['belum'] }}</p>
        </div>
        <span class="w-10 h-10 rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800/60 text-rose-600 dark:text-rose-400 flex items-center justify-center shrink-0">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
        </span>
    </a>
    <a href="{{ route('perwalian.students.index') }}" class="group bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 hover:border-blue-300 dark:hover:border-blue-700 rounded-2xl p-4 sm:p-5 shadow-sm flex items-start justify-between gap-3 transition-colors">
        <div>
            <p class="text-xs font-medium text-slate-500 dark:text-slate-400 group-hover:text-blue-700 dark:group-hover:text-blue-300">Sudah Isi KRS</p>
            <p class="text-2xl font-bold text-blue-600 dark:text-blue-400 mt-1 tabular-nums">{{ $dashboard['krs_yes'] }}</p>
        </div>
        <span class="w-10 h-10 rounded-xl bg-blue-50 dark:bg-blue-950/40 border border-blue-200 dark:border-blue-800/60 text-blue-600 dark:text-blue-400 flex items-center justify-center shrink-0">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
        </span>
    </a>
</section>

@include('perwalian.dashboard.insights')

@include('perwalian.dashboard.ews')

<section class="grid grid-cols-1 lg:grid-cols-2 gap-4">
    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between">
            <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100">Sudah Perwalian Terbaru</h3>
            <a href="{{ route('perwalian.students.index', ['status' => 'sudah']) }}" class="text-xs font-semibold text-orange-700 dark:text-orange-400 hover:underline">Lihat semua</a>
        </div>
        <ul class="divide-y divide-slate-100 dark:divide-slate-800">
            @forelse($dashboard['recent_completed'] as $item)
                <li class="px-5 py-3 flex items-center gap-3">
                    <img src="{{ $item->student?->avatar_url }}" alt="" class="w-9 h-9 rounded-xl object-cover border border-slate-200 dark:border-slate-700 shrink-0">
                    <div class="min-w-0 flex-1">
                        <p class="text-xs font-bold text-slate-800 dark:text-slate-100 truncate">{{ $item->student?->name ?? '-' }}</p>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">Dicatat {{ $item->session_date->locale('id')->translatedFormat('d M Y') }}</p>
                    </div>
                    <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold border bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60">Sudah Perwalian</span>
                </li>
            @empty
                <li class="px-5 py-8 text-center text-xs text-slate-500 dark:text-slate-400">Belum ada mahasiswa yang tercatat perwalian pada periode ini.</li>
            @endforelse
        </ul>
    </div>

    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between">
            <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100">Belum Perwalian</h3>
            <a href="{{ route('perwalian.students.index', ['status' => 'belum']) }}" class="text-xs font-semibold text-orange-700 dark:text-orange-400 hover:underline">Lihat semua</a>
        </div>
        <ul class="divide-y divide-slate-100 dark:divide-slate-800">
            @forelse($dashboard['not_yet'] as $row)
                <li class="px-5 py-3 flex items-center gap-3">
                    <img src="{{ $row->student->avatar_url }}" alt="" class="w-9 h-9 rounded-xl object-cover border border-slate-200 dark:border-slate-700 shrink-0">
                    <div class="min-w-0 flex-1">
                        <p class="text-xs font-bold text-slate-800 dark:text-slate-100 truncate">{{ $row->student->name }}</p>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400 font-mono">{{ $row->student->identifier ?? '-' }} &middot; {{ $row->student->entry_year ?? '-' }}</p>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold border bg-rose-50 text-rose-800 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60">Belum</span>
                        <a href="{{ route('perwalian.students.index', ['search' => $row->student->identifier ?: $row->student->name]) }}"
                           class="h-7 px-2.5 rounded-lg bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-[11px] font-semibold inline-flex items-center transition-colors">
                            Tinjau &rarr;
                        </a>
                    </div>
                </li>
            @empty
                <li class="px-5 py-8 text-center text-xs text-slate-500 dark:text-slate-400">Seluruh mahasiswa bimbingan sudah melaksanakan perwalian.</li>
            @endforelse
        </ul>
    </div>
</section>
