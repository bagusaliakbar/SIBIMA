<section class="grid grid-cols-2 lg:grid-cols-4 gap-4">
    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm">
        <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Mahasiswa Bimbingan</p>
        <p class="text-2xl font-bold text-slate-800 dark:text-slate-100 mt-1 tabular-nums">{{ $dashboard['total'] }}</p>
    </div>
    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm">
        <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Perlu Review Anda</p>
        <p class="text-2xl font-bold text-amber-600 dark:text-amber-400 mt-1 tabular-nums">{{ $dashboard['pending'] }}</p>
    </div>
    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm">
        <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Sudah ACC</p>
        <p class="text-2xl font-bold text-emerald-600 dark:text-emerald-400 mt-1 tabular-nums">{{ $dashboard['approved'] }}</p>
    </div>
    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm">
        <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Belum Mengajukan</p>
        <p class="text-2xl font-bold text-rose-600 dark:text-rose-400 mt-1 tabular-nums">{{ $dashboard['belum'] }}</p>
    </div>
</section>

@include('perwalian.dashboard.insights')

@include('perwalian.dashboard.ews')

<section class="grid grid-cols-1 lg:grid-cols-2 gap-4">
    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between">
            <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100">Perlu Tindakan Anda</h3>
            <a href="{{ route('perwalian.students.index', ['status' => 'pending']) }}" class="text-xs font-semibold text-orange-700 dark:text-orange-400 hover:underline">Lihat semua</a>
        </div>
        <ul class="divide-y divide-slate-100 dark:divide-slate-800">
            @forelse($dashboard['pending_queue'] as $item)
                <li class="px-5 py-3 flex items-center gap-3">
                    <img src="{{ $item->student?->avatar_url }}" alt="" class="w-9 h-9 rounded-xl object-cover border border-slate-200 dark:border-slate-700 shrink-0">
                    <div class="min-w-0 flex-1">
                        <p class="text-xs font-bold text-slate-800 dark:text-slate-100 truncate">{{ $item->student?->name ?? '-' }}</p>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">Diajukan {{ $item->session_date->locale('id')->translatedFormat('d M Y') }}</p>
                    </div>
                    <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold border bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60">Menunggu ACC</span>
                </li>
            @empty
                <li class="px-5 py-8 text-center text-xs text-slate-500 dark:text-slate-400">Tidak ada pengajuan yang menunggu review.</li>
            @endforelse
        </ul>
    </div>

    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between">
            <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100">Belum Mengajukan Perwalian</h3>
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
                    <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold border bg-rose-50 text-rose-800 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60">Belum</span>
                </li>
            @empty
                <li class="px-5 py-8 text-center text-xs text-slate-500 dark:text-slate-400">Seluruh mahasiswa bimbingan sudah mengajukan perwalian.</li>
            @endforelse
        </ul>
    </div>
</section>
