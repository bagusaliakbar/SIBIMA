<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <x-breadcrumb :items="[
                    ['label' => 'Tugas Penguji Seminar', 'route' => null]
                ]" />
            </div>
        </div>
    </x-slot>

    <div data-tour="examiner-list" class="space-y-6">
        <x-table-card 
            title="Daftar Mahasiswa Seminar"
            :footer="$examinations->hasPages() ? $examinations->links() : null">
            
            <x-slot name="headerActions">
                <div class="flex flex-col sm:flex-row items-center gap-3">
                    <div data-tour="examiner-search">
                        <x-search-input 
                            name="search" 
                            :value="$search ?? ''" 
                            placeholder="Cari nama, NPM, atau judul..." 
                            route="seminar-examiner.index"
                            :params="[
                                'wave_id' => $selectedWaveId ?? ''
                            ]" />
                    </div>

                    <form data-tour="examiner-wave-filter" action="{{ route('seminar-examiner.index') }}" method="GET" class="relative group m-0 p-0 flex items-center">
                        @if(!empty($search))
                            <input type="hidden" name="search" value="{{ $search }}">
                        @endif
                        <select name="wave_id" onchange="this.form.submit()" 
                                class="block w-full sm:w-auto pl-4 pr-10 h-10 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-xs font-bold text-slate-700 dark:text-slate-300 focus:outline-none focus:ring-1 focus:ring-amber-500 focus:border-amber-500 transition-colors shadow-2xs min-w-[220px] cursor-pointer">
                            <option value="" {{ empty($selectedWaveId) ? 'selected' : '' }}>
                                Gelombang Aktif ({{ $activeWave?->name ?? 'Berjalan' }})
                            </option>
                            @foreach($waves as $wave)
                                <option value="{{ $wave->id }}" {{ $selectedWaveId == $wave->id ? 'selected' : '' }}>
                                    {{ $wave->name }} {{ $wave->is_active ? '(Aktif)' : '' }}
                                </option>
                            @endforeach
                        </select>
                    </form>
                </div>
            </x-slot>

            <!-- Mobile Card View -->
            <div class="sm:hidden divide-y divide-slate-100 dark:divide-slate-700/80">
                @forelse($examinations as $exam)
                    @php
                        $currentUserId = Auth::id();
                        $isExaminer1 = ($exam->examiner1_id === $currentUserId);
                        $isExaminer2 = ($exam->examiner2_id === $currentUserId);
                        $isStaff = in_array(Auth::user()->role, ['admin', 'kaprodi']);
                        $myRev = $exam->revisions->where('examiner_id', $currentUserId)->first();
                        $rev1 = $exam->revisions->where('examiner_id', $exam->examiner1_id)->first();
                        $rev2 = $exam->revisions->where('examiner_id', $exam->examiner2_id)->first();
                        $approvedCount = ($rev1?->status === 'approved' ? 1 : 0) + ($rev2?->status === 'approved' ? 1 : 0);
                        $semDate = \Carbon\Carbon::parse($exam->schedule->date)->format('Y-m-d');
                        $semStart = \Carbon\Carbon::parse($semDate . ' ' . \Carbon\Carbon::parse($exam->start_time)->format('H:i:s'));
                        $semEnd = \Carbon\Carbon::parse($semDate . ' ' . \Carbon\Carbon::parse($exam->end_time)->format('H:i:s'));
                        $isFinished = ($exam->thesis && $exam->thesis->seminarApplication && $exam->thesis->seminarApplication->status === 'completed')
                            || $exam->isGraded()
                            || $exam->isAllRevisionsApproved()
                            || $semEnd->isPast();
                        $app = $exam->thesis?->seminarApplications?->where('status', '!=', 'rejected')->sortByDesc('id')->first()
                            ?? $exam->thesis?->seminarApplication;
                        $filePath = $app?->file_skripsi;
                        $docUrl = $filePath ? (filter_var($filePath, FILTER_VALIDATE_URL) ? $filePath : route('download.private', ['path' => $filePath, 'inline' => 1])) : null;
                    @endphp
                    <div class="p-4 space-y-3 bg-white dark:bg-slate-800">
                        <div class="flex items-start gap-3">
                            <div class="w-10 h-10 rounded-xl overflow-hidden border border-slate-200 dark:border-slate-700 shrink-0 bg-slate-100 dark:bg-slate-800">
                                <img src="{{ $exam->thesis?->student?->avatar_url }}" alt="{{ $exam->thesis?->student?->name ?? 'Mahasiswa' }}" class="w-full h-full object-cover">
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <h4 class="font-bold text-sm text-slate-900 dark:text-slate-100 truncate">{{ $exam->thesis?->student?->name ?? 'Mahasiswa' }}</h4>
                                    @if($isExaminer1)
                                        <span class="px-2 py-0.5 bg-indigo-50 dark:bg-indigo-950/40 text-indigo-700 dark:text-indigo-300 text-[11px] font-bold rounded-md border border-indigo-200/60 dark:border-indigo-800/60">Penguji 1</span>
                                    @elseif($isExaminer2)
                                        <span class="px-2 py-0.5 bg-sky-50 dark:bg-sky-950/40 text-sky-700 dark:text-sky-300 text-[11px] font-bold rounded-md border border-sky-200/60 dark:border-sky-800/60">Penguji 2</span>
                                    @elseif($isStaff)
                                        <span class="px-2 py-0.5 bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 text-[11px] font-bold rounded-md border border-slate-200 dark:border-slate-700">P1 & P2</span>
                                    @endif
                                </div>
                                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1 line-clamp-2 italic">"{{ $exam->thesis?->title ?? '-' }}"</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-2 p-2.5 rounded-xl bg-slate-50 dark:bg-slate-900/50 border border-slate-100 dark:border-slate-700/60 text-xs">
                            <div>
                                <span class="text-[11px] font-bold uppercase text-slate-500 dark:text-slate-400 block">Jadwal</span>
                                <span class="font-bold text-slate-800 dark:text-slate-100 block">{{ $semStart->copy()->locale('id')->translatedFormat('d M Y') }}</span>
                                <span class="text-[11px] text-slate-500 dark:text-slate-400 tabular-nums">{{ $semStart->format('H:i') }} - {{ $semEnd->format('H:i') }} WIB</span>
                            </div>
                            <div>
                                <span class="text-[11px] font-bold uppercase text-slate-500 dark:text-slate-400 block">Lokasi & Status</span>
                                @if($exam->schedule->meeting_link && !$isFinished)
                                    <a href="{{ $exam->schedule->meeting_link }}" target="_blank" class="inline-flex items-center gap-1 text-indigo-600 dark:text-indigo-400 font-semibold hover:underline">
                                        <x-google-meet-icon class="w-3.5 h-3.5 shrink-0" />
                                        <span class="truncate">{{ $exam->schedule->location }}</span>
                                    </a>
                                @else
                                    <span class="font-medium text-slate-700 dark:text-slate-300 block truncate">{{ $exam->schedule->location }}</span>
                                @endif
                                <span class="text-[11px] font-semibold mt-0.5 block {{ $isStaff ? ($approvedCount === 2 ? 'text-emerald-600 dark:text-emerald-400' : 'text-amber-600 dark:text-amber-400') : ($myRev?->status === 'approved' ? 'text-emerald-600 dark:text-emerald-400' : ($myRev?->status === 'resubmitted' ? 'text-amber-600 dark:text-amber-400' : 'text-slate-500 dark:text-slate-400')) }}">
                                    @if($isStaff)
                                        {{ $approvedCount === 2 ? 'Selesai (2/2)' : ($approvedCount === 1 ? '1/2 Penguji ACC' : (($rev1?->status === 'resubmitted' || $rev2?->status === 'resubmitted') ? 'Revisi Masuk' : 'Menunggu Revisi')) }}
                                    @else
                                        {{ $myRev?->status === 'approved' ? 'Revisi Selesai' : ($myRev?->status === 'resubmitted' ? 'Revisi Masuk' : ($myRev ? 'Menunggu Mahasiswa' : 'Belum ada catatan')) }}
                                    @endif
                                </span>
                            </div>
                        </div>

                        <div class="flex items-center gap-2 pt-1">
                            @if($docUrl)
                                <a href="{{ $docUrl }}" target="_blank" class="flex-1 inline-flex items-center justify-center gap-1.5 h-9 px-3 rounded-xl bg-rose-50 hover:bg-rose-100 dark:bg-rose-950/30 text-rose-700 dark:text-rose-300 border border-rose-200/70 dark:border-rose-800/60 text-xs font-bold transition-colors">
                                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path></svg>
                                    <span>Dokumen</span>
                                </a>
                            @endif
                            <a href="{{ route('seminar-examiner.show', $exam->id) }}" class="flex-1 inline-flex items-center justify-center gap-1.5 h-9 px-3 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-bold transition-colors shadow-sm">
                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                <span>Catatan Revisi</span>
                            </a>
                        </div>
                    </div>
                @empty
                    <div class="p-8 text-center">
                        <h4 class="text-sm font-bold text-slate-800 dark:text-white">{{ !empty($search) ? 'Pencarian Tidak Ditemukan' : 'Tidak Ada Tugas Penguji Seminar' }}</h4>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Pilih gelombang lain pada filter di atas untuk melihat riwayat tugas penguji.</p>
                    </div>
                @endforelse
            </div>

            <table class="hidden sm:table w-full text-left text-sm">
                <thead>
                    <tr class="bg-slate-50/50 dark:bg-slate-900/50 text-slate-500 dark:text-slate-400 text-[11px] font-black uppercase tracking-widest border-b border-slate-50 dark:border-slate-700">
                        <th class="px-6 py-4">Mahasiswa & Judul</th>
                        <th class="px-6 py-4 text-center">Jadwal Seminar</th>
                        <th class="px-6 py-4 text-center">Lokasi</th>
                        <th class="px-6 py-4 text-center">Dokumen Skripsi</th>
                        <th class="px-6 py-4 text-center">Status Revisi</th>
                        <th class="px-6 py-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50 dark:divide-slate-700">
                    @forelse($examinations as $exam)
                        @php
                            $currentUserId = Auth::id();
                            $isExaminer1 = ($exam->examiner1_id === $currentUserId);
                            $isExaminer2 = ($exam->examiner2_id === $currentUserId);
                            $isExaminer = $isExaminer1 || $isExaminer2;
                            $isStaff = in_array(Auth::user()->role, ['admin', 'kaprodi']);
                            
                            $myRev = $exam->revisions->where('examiner_id', $currentUserId)->first();
                            $rev1 = $exam->revisions->where('examiner_id', $exam->examiner1_id)->first();
                            $rev2 = $exam->revisions->where('examiner_id', $exam->examiner2_id)->first();
                            $approvedCount = ($rev1?->status === 'approved' ? 1 : 0) + ($rev2?->status === 'approved' ? 1 : 0);

                            $semDate = \Carbon\Carbon::parse($exam->schedule->date)->format('Y-m-d');
                            $semStart = \Carbon\Carbon::parse($semDate . ' ' . \Carbon\Carbon::parse($exam->start_time)->format('H:i:s'));
                            $semEnd = \Carbon\Carbon::parse($semDate . ' ' . \Carbon\Carbon::parse($exam->end_time)->format('H:i:s'));
                            $isFinished = ($exam->thesis && $exam->thesis->seminarApplication && $exam->thesis->seminarApplication->status === 'completed')
                                || $exam->isGraded()
                                || $exam->isAllRevisionsApproved()
                                || $semEnd->isPast();
                            $now = now();
                            $isOngoing = !$isFinished && $now->betweenIncluded($semStart, $semEnd);
                            $isTodayUpcoming = !$isFinished && $semStart->isToday() && $now->lt($semStart);
                            $daysUntil = (!$isFinished && $semStart->isFuture() && !$semStart->isToday())
                                ? (int) $now->copy()->startOfDay()->diffInDays($semStart->copy()->startOfDay())
                                : null;

                            $app = $exam->thesis?->seminarApplications?->where('status', '!=', 'rejected')->sortByDesc('id')->first() 
                                ?? $exam->thesis?->seminarApplication;
                            $filePath = $app?->file_skripsi;
                            $docUrl = null;
                            if ($filePath) {
                                $docUrl = filter_var($filePath, FILTER_VALIDATE_URL) 
                                    ? $filePath 
                                    : route('download.private', ['path' => $filePath, 'inline' => 1]);
                            }
                        @endphp
                        <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40 transition-colors group">
                            <!-- Mahasiswa & Judul -->
                            <td class="px-6 py-5">
                                <div class="flex items-start">
                                    <div class="w-10 h-10 rounded-xl overflow-hidden mr-3.5 border border-slate-200 dark:border-slate-700 shadow-2xs shrink-0 flex items-center justify-center bg-slate-100 dark:bg-slate-800">
                                        <img src="{{ $exam->thesis?->student?->avatar_url }}" alt="{{ $exam->thesis?->student?->name ?? 'Mahasiswa' }}" class="w-full h-full object-cover">
                                    </div>
                                    <div class="max-w-xs md:max-w-md min-w-0">
                                        <div class="flex items-center gap-2 flex-wrap">
                                            <h4 class="font-bold text-slate-900 dark:text-slate-100 text-sm tracking-tight">{{ $exam->thesis?->student?->name ?? 'Mahasiswa' }}</h4>
                                            @if($isExaminer1)
                                                <span class="px-2 py-0.5 bg-indigo-50 dark:bg-indigo-950/40 text-indigo-700 dark:text-indigo-300 text-[11px] font-bold rounded-md border border-indigo-200/60 dark:border-indigo-800/60">Penguji 1</span>
                                            @elseif($isExaminer2)
                                                <span class="px-2 py-0.5 bg-sky-50 dark:bg-sky-950/40 text-sky-700 dark:text-sky-300 text-[11px] font-bold rounded-md border border-sky-200/60 dark:border-sky-800/60">Penguji 2</span>
                                            @elseif($isStaff)
                                                <span class="px-2 py-0.5 bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 text-[11px] font-bold rounded-md border border-slate-200 dark:border-slate-700">P1 & P2</span>
                                            @endif
                                        </div>
                                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1 line-clamp-1 italic font-normal" title="{{ $exam->thesis?->title ?? '-' }}">
                                            "{{ $exam->thesis?->title ?? '-' }}"
                                        </p>
                                    </div>
                                </div>
                            </td>

                            <!-- Jadwal Seminar -->
                            <!-- Jadwal Seminar -->
                            <td class="px-6 py-5 text-center">
                                <div class="flex flex-col items-center gap-1.5">
                                    <span class="text-xs font-bold text-slate-800 dark:text-slate-100 whitespace-nowrap">{{ $semStart->copy()->locale('id')->translatedFormat('l, d M Y') }}</span>
                                    <span class="text-xs text-slate-600 dark:text-slate-300 flex items-center font-medium tabular-nums whitespace-nowrap">
                                        <svg class="w-3.5 h-3.5 mr-1 text-slate-400 dark:text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                        {{ $semStart->format('H:i') }} - {{ $semEnd->format('H:i') }} WIB
                                    </span>
                                    @if($isFinished)
                                        <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md text-[11px] font-medium bg-slate-100 dark:bg-slate-800/80 text-slate-500 dark:text-slate-400 border border-slate-200/70 dark:border-slate-700/70">
                                            <span class="w-1.5 h-1.5 rounded-full bg-slate-400 dark:bg-slate-500"></span>
                                            Selesai
                                        </span>
                                    @elseif($isOngoing)
                                        <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md text-[11px] font-semibold bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 border border-emerald-200/80 dark:border-emerald-800/60">
                                            <span class="relative flex h-1.5 w-1.5">
                                                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                                                <span class="relative inline-flex rounded-full h-1.5 w-1.5 bg-emerald-500"></span>
                                            </span>
                                            Berlangsung
                                        </span>
                                    @elseif($isTodayUpcoming)
                                        <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md text-[11px] font-semibold bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-300 border border-amber-200/80 dark:border-amber-800/60">
                                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                            Hari Ini
                                        </span>
                                    @elseif($daysUntil === 1)
                                        <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md text-[11px] font-semibold bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-300 border border-blue-200/80 dark:border-blue-800/60">
                                            <span class="w-1.5 h-1.5 rounded-full bg-blue-500"></span>
                                            Besok
                                        </span>
                                    @elseif($daysUntil !== null)
                                        <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md text-[11px] font-medium bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 border border-slate-200/80 dark:border-slate-700">
                                            {{ $daysUntil }} hari lagi
                                        </span>
                                    @endif
                                </div>
                            </td>

                            <!-- Lokasi -->
                            <td class="px-6 py-5 text-center">
                                <div class="inline-flex items-center justify-center">
                                    @if($exam->schedule->meeting_link)
                                        @if(!$isFinished)
                                            <a href="{{ $exam->schedule->meeting_link }}" target="_blank" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-indigo-50/70 hover:bg-indigo-100 dark:bg-indigo-950/40 dark:hover:bg-indigo-900/50 text-indigo-600 dark:text-indigo-400 border border-indigo-200/60 dark:border-indigo-800/60 text-xs font-medium transition-colors" title="Buka tautan Google Meet">
                                                <x-google-meet-icon class="w-3.5 h-3.5 shrink-0" />
                                                <span>{{ $exam->schedule->location }}</span>
                                            </a>
                                        @else
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-slate-100/80 dark:bg-slate-800/60 text-slate-500 dark:text-slate-400 border border-slate-200/80 dark:border-slate-700/80 text-xs font-medium" title="Sesi seminar telah selesai">
                                                <x-google-meet-icon class="w-3.5 h-3.5 shrink-0 opacity-60 grayscale" />
                                                <span>{{ $exam->schedule->location }}</span>
                                            </span>
                                        @endif
                                    @else
                                        <span class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-600 dark:text-slate-300">
                                            <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                                            <span>{{ $exam->schedule->location }}</span>
                                        </span>
                                    @endif
                                </div>
                            </td>

                            <!-- Dokumen Skripsi -->
                            <td class="px-6 py-5 text-center">
                                @if($docUrl)
                                    <a href="{{ $docUrl }}" target="_blank" 
                                       class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-rose-50/80 hover:bg-rose-100 dark:bg-rose-950/30 dark:hover:bg-rose-900/40 border border-rose-200/70 dark:border-rose-800/60 text-rose-700 dark:text-rose-300 text-xs font-semibold transition-all shadow-2xs group/doc"
                                       title="Buka / Baca Dokumen Skripsi">
                                        <svg class="w-3.5 h-3.5 text-rose-500 group-hover/doc:scale-110 transition-transform shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path>
                                        </svg>
                                        <span>Dokumen</span>
                                    </a>
                                @else
                                    <span class="text-xs text-slate-500 dark:text-slate-400 font-medium italic">-</span>
                                @endif
                            </td>

                            <!-- Status Revisi -->
                            <td class="px-6 py-5 text-center">
                                <div class="flex flex-col items-center gap-1.5">
                                    {{-- Revision Status Badge (Purposeful Subtle Colors) --}}
                                    @if($isStaff)
                                        @if($approvedCount === 2)
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-semibold bg-emerald-50 dark:bg-emerald-950/30 text-emerald-700 dark:text-emerald-300 border border-emerald-200/60 dark:border-emerald-800/60">
                                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                                Selesai (2/2)
                                            </span>
                                        @elseif($approvedCount === 1)
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-semibold bg-blue-50 dark:bg-blue-950/30 text-blue-700 dark:text-blue-300 border border-blue-200/60 dark:border-blue-800/60">
                                                <span class="w-1.5 h-1.5 rounded-full bg-blue-500"></span>
                                                1/2 Penguji ACC
                                            </span>
                                        @elseif(($rev1 && $rev1->status === 'resubmitted') || ($rev2 && $rev2->status === 'resubmitted'))
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-semibold bg-amber-50 dark:bg-amber-950/30 text-amber-700 dark:text-amber-300 border border-amber-200/60 dark:border-amber-800/60">
                                                <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                                                Revisi Masuk
                                            </span>
                                        @elseif($rev1 || $rev2)
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-medium text-slate-600 dark:text-slate-400 bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                                                <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>
                                                Menunggu Mahasiswa
                                            </span>
                                        @else
                                            <span class="text-xs text-slate-500 dark:text-slate-400 font-medium">Belum ada catatan</span>
                                        @endif
                                    @else
                                        @if($myRev)
                                            @if($myRev->status === 'approved')
                                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-semibold bg-emerald-50 dark:bg-emerald-950/30 text-emerald-700 dark:text-emerald-300 border border-emerald-200/60 dark:border-emerald-800/60">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                                    Revisi Selesai
                                                </span>
                                            @elseif($myRev->status === 'resubmitted')
                                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-semibold bg-amber-50 dark:bg-amber-950/30 text-amber-700 dark:text-amber-300 border border-amber-200/60 dark:border-amber-800/60">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                                                    Revisi Masuk
                                                </span>
                                            @else
                                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-medium text-slate-600 dark:text-slate-400 bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>
                                                    Menunggu Mahasiswa
                                                </span>
                                            @endif
                                        @else
                                            <span class="text-xs text-slate-500 dark:text-slate-400 font-medium">Belum ada catatan</span>
                                        @endif
                                    @endif
                                </div>
                            </td>

                            <!-- Aksi -->
                            <td class="px-6 py-5 text-right">
                                <div class="flex items-center justify-end">
                                    <a @if($loop->first) data-tour="examiner-revision-btn" @endif href="{{ route('seminar-examiner.show', $exam->id) }}" 
                                       class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-orange-600 hover:bg-orange-700 dark:bg-orange-600 dark:hover:bg-orange-500 text-white rounded-xl text-xs font-bold transition-colors shadow-sm"
                                       title="Buka Catatan & Thread Revisi">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                        <span>Catatan Revisi</span>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-12 text-center">
                                <div class="w-14 h-14 mx-auto rounded-2xl bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400 flex items-center justify-center mb-3">
                                    <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                                </div>
                                <h4 class="text-sm font-bold text-slate-800 dark:text-white">
                                    {{ !empty($search) ? 'Pencarian Tidak Ditemukan' : (empty($selectedWaveId) ? 'Tidak Ada Tugas Penguji Seminar Aktif / Mendatang' : 'Tidak Ada Tugas Penguji Pada Gelombang Ini') }}
                                </h4>
                                <p class="text-xs text-slate-500 dark:text-slate-400 max-w-md mx-auto mt-1 leading-relaxed">
                                    @if(!empty($search))
                                        Tidak ditemukan data mahasiswa seminar dengan kata kunci "<span class="font-bold text-slate-700 dark:text-slate-200">{{ $search }}</span>". Coba gunakan kata kunci nama atau NPM lain.
                                    @elseif(empty($selectedWaveId))
                                        Jadwal seminar pada tanggal pelaksanaan sebelumnya telah selesai. Untuk melihat riwayat tugas penguji terdahulu, silakan <strong>pilih Gelombang Pelaksanaan</strong> pada menu di atas.
                                    @else
                                        Belum ada penugasan penguji seminar untuk gelombang yang dipilih.
                                    @endif
                                </p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </x-table-card>
    </div>
</x-app-layout>
