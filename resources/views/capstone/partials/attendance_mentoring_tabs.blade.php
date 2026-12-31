@php
    $isAttendanceTab = request()->routeIs('capstone.attendance.*');
    $isMentoringTab = request()->routeIs('capstone.mentoring.*');
@endphp

<nav aria-label="Tab Kehadiran & Log Bimbingan" class="w-full">
    <div class="grid grid-cols-2 sm:inline-flex items-center gap-1 p-1.5 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm w-full sm:w-auto">
        <a href="{{ route('capstone.attendance.index') }}"
           @if($isAttendanceTab) aria-current="page" @endif
           class="h-10 px-4 rounded-xl text-xs font-semibold inline-flex items-center justify-center gap-2 whitespace-nowrap transition-colors {{ $isAttendanceTab ? 'bg-orange-600 text-white shadow-sm' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-900 dark:hover:text-white' }}">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <span>Kehadiran</span>
        </a>
        <a href="{{ route('capstone.mentoring.index') }}"
           @if($isMentoringTab) aria-current="page" @endif
           class="h-10 px-4 rounded-xl text-xs font-semibold inline-flex items-center justify-center gap-2 whitespace-nowrap transition-colors {{ $isMentoringTab ? 'bg-orange-600 text-white shadow-sm' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-900 dark:hover:text-white' }}">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" />
            </svg>
            <span>Log Bimbingan</span>
        </a>
    </div>
</nav>
