<x-app-layout>
    <x-slot name="header">
        <div class="w-full flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <x-breadcrumb :items="[
                    ['label' => 'Portal Modul', 'route' => route('portal.index')],
                    ['label' => 'Perwalian Akademik', 'route' => route('perwalian.index')],
                    ['label' => 'Mahasiswa Perwalian', 'route' => null],
                ]" />
                <h1 class="text-xl sm:text-2xl font-bold text-slate-800 dark:text-slate-100 tracking-tight">
                    Mahasiswa Perwalian
                </h1>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                    @if($user->role === 'admin')
                        Daftar seluruh mahasiswa yang telah dipetakan ke Dosen Pembimbing Akademik (PA).
                    @else
                        Daftar mahasiswa bimbingan akademik yang dibimbing oleh <strong class="text-slate-700 dark:text-slate-200">{{ $user->name }}</strong>.
                    @endif
                </p>
            </div>
        </div>
    </x-slot>

    <div x-data="perwalianStudentsPage()" class="w-full space-y-6">
        @if(session('success'))
            <div class="p-4 rounded-2xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60 flex items-center gap-3">
                <span class="w-8 h-8 rounded-full bg-emerald-100 dark:bg-emerald-900/60 text-emerald-700 dark:text-emerald-300 flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" /></svg>
                </span>
                <p class="text-xs sm:text-sm font-semibold text-emerald-800 dark:text-emerald-200">{{ session('success') }}</p>
            </div>
        @endif

        @if(session('error'))
            <div class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800/60 flex items-center gap-3">
                <span class="w-8 h-8 rounded-full bg-rose-100 dark:bg-rose-900/60 text-rose-700 dark:text-rose-300 flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                </span>
                <p class="text-xs sm:text-sm font-semibold text-rose-800 dark:text-rose-200">{{ session('error') }}</p>
            </div>
        @endif

        {{-- KPI Cards --}}
        <section class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm">
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Mahasiswa Perwalian</p>
                <p class="text-2xl font-bold text-slate-800 dark:text-slate-100 mt-1 tabular-nums">{{ $stats['total'] }}</p>
            </div>
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm">
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Sudah ACC PA</p>
                <p class="text-2xl font-bold text-emerald-600 dark:text-emerald-400 mt-1 tabular-nums">{{ $stats['approved'] }}</p>
            </div>
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm">
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Menunggu Review PA</p>
                <p class="text-2xl font-bold text-amber-600 dark:text-amber-400 mt-1 tabular-nums">{{ $stats['pending'] }}</p>
            </div>
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm">
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Belum Perwalian</p>
                <p class="text-2xl font-bold text-rose-600 dark:text-rose-400 mt-1 tabular-nums">{{ $stats['belum'] }}</p>
            </div>
        </section>

        {{-- 2-Tier Table Card --}}
        <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
            {{-- Tier 1 --}}
            <div class="p-4 sm:px-6 sm:py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-bold text-slate-800 dark:text-slate-100">Daftar Mahasiswa Bimbingan PA</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        Status perwalian pada periode: <strong class="text-slate-700 dark:text-slate-200">{{ $selectedPeriod?->name ?? 'Belum ada periode' }}</strong>
                    </p>
                </div>
                <span class="text-xs font-semibold text-slate-500 dark:text-slate-400 tabular-nums">
                    Menampilkan {{ $students->total() }} mahasiswa
                </span>
            </div>

            {{-- Tier 2 Filters --}}
            <form method="GET" action="{{ route('perwalian.students.index') }}" class="px-4 sm:px-6 py-3.5 border-t border-b border-slate-200 dark:border-slate-800 bg-slate-50/60 dark:bg-slate-800/40 flex flex-col xl:flex-row xl:items-center justify-between gap-3">
                <div class="flex flex-col sm:flex-row flex-wrap items-stretch sm:items-center gap-2.5 flex-1">
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama atau NPM..." class="h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 sm:w-56" />

                    <select name="period_id" class="h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-semibold text-slate-700 dark:text-slate-200">
                        @foreach($periods as $p)
                            <option value="{{ $p->id }}" @selected($selectedPeriod && $selectedPeriod->id === $p->id)>{{ $p->name }} {{ $p->is_active ? '(Aktif)' : '' }}</option>
                        @endforeach
                    </select>

                    <select name="entry_year" class="h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-700 dark:text-slate-200">
                        <option value="">Semua Angkatan</option>
                        @foreach($entryYears as $yr)
                            <option value="{{ $yr }}" @selected((string) request('entry_year') === (string) $yr)>Angkatan {{ $yr }}</option>
                        @endforeach
                    </select>

                    <select name="status" class="h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-700 dark:text-slate-200">
                        <option value="">Semua Status</option>
                        <option value="belum" @selected(request('status') === 'belum')>Belum Perwalian</option>
                        <option value="pending" @selected(request('status') === 'pending')>Menunggu ACC</option>
                        <option value="approved" @selected(request('status') === 'approved')>Disetujui PA</option>
                        <option value="revision" @selected(request('status') === 'revision')>Perlu Revisi</option>
                    </select>

                    @if($user->role === 'admin' && $advisors->isNotEmpty())
                        <select name="advisor_id" class="h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-700 dark:text-slate-200">
                            <option value="">Semua Dosen PA</option>
                            @foreach($advisors as $adv)
                                <option value="{{ $adv->id }}" @selected((string) request('advisor_id') === (string) $adv->id)>{{ $adv->name }}</option>
                            @endforeach
                        </select>
                    @endif
                </div>

                <div class="flex items-center gap-2">
                    <button type="submit" class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm cursor-pointer">Filter</button>
                    @if(request()->hasAny(['search', 'entry_year', 'status', 'period_id', 'advisor_id']))
                        <a href="{{ route('perwalian.students.index') }}" class="h-10 px-3.5 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center">Reset</a>
                    @endif
                </div>
            </form>

            {{-- Table --}}
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-left">
                    <thead class="bg-slate-50/70 dark:bg-slate-800/50">
                        <tr>
                            <th class="px-4 sm:px-6 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Mahasiswa</th>
                            <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Prodi &amp; Angkatan</th>
                            @if($user->role === 'admin')
                                <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Dosen PA</th>
                            @endif
                            <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Kontak</th>
                            <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Status Perwalian</th>
                            <th class="px-4 sm:px-6 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($students as $student)
                            @php
                                $pa = $student->academicAdvisorAssignment;
                                $mandatorySession = $student->advisingSessions->firstWhere('session_type', \App\Models\AdvisingSession::TYPE_MANDATORY);
                                $latestSession = $mandatorySession ?? $student->advisingSessions->first();
                                $consultationCount = $student->advisingSessions->where('session_type', \App\Models\AdvisingSession::TYPE_CONSULTATION)->count();
                            @endphp
                            <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/30">
                                <td class="px-4 sm:px-6 py-3.5">
                                    <div class="flex items-center gap-3">
                                        <img src="{{ $student->avatar_url }}" alt="{{ $student->name }}" class="w-9 h-9 rounded-xl object-cover border border-slate-200 dark:border-slate-700 shrink-0">
                                        <div class="min-w-0">
                                            <p class="text-xs sm:text-sm font-bold text-slate-800 dark:text-slate-100 truncate">{{ $student->name }}</p>
                                            <p class="text-[11px] text-slate-500 dark:text-slate-400 font-mono">{{ $student->identifier ?? '-' }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3.5 text-xs text-slate-600 dark:text-slate-300">
                                    <p>{{ $student->study_program ?? '-' }}</p>
                                    <p class="text-[11px] text-slate-500 dark:text-slate-400">Angkatan {{ $student->entry_year ?? '-' }}</p>
                                </td>
                                @if($user->role === 'admin')
                                    <td class="px-4 py-3.5 text-xs text-slate-700 dark:text-slate-200">
                                        {{ $pa?->advisor?->name ?? '-' }}
                                    </td>
                                @endif
                                <td class="px-4 py-3.5 text-xs text-slate-600 dark:text-slate-300">
                                    <p class="truncate max-w-[180px]">{{ $student->email ?? '-' }}</p>
                                    <p class="text-[11px] text-slate-500 dark:text-slate-400">{{ $student->phone_number ?: '-' }}</p>
                                </td>
                                <td class="px-4 py-3.5">
                                    @if($mandatorySession)
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border {{ $mandatorySession->status_badge_class }}">
                                            {{ $mandatorySession->status_label }}
                                        </span>
                                        <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">
                                            {{ $mandatorySession->session_date->locale('id')->translatedFormat('d M Y') }}
                                            @if($consultationCount > 0)
                                                &middot; +{{ $consultationCount }} konsultasi
                                            @endif
                                        </p>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-rose-50 text-rose-800 border border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60">
                                            Belum Perwalian
                                        </span>
                                        @if($consultationCount > 0)
                                            <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">+{{ $consultationCount }} konsultasi insidental</p>
                                        @endif
                                    @endif
                                </td>
                                <td class="px-4 sm:px-6 py-3.5 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center justify-end gap-1.5">
                                        <a href="{{ route('perwalian.control-card', ['student' => $student->id, 'period_id' => $selectedPeriod?->id]) }}" target="_blank" class="h-8 px-2.5 rounded-lg bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center">
                                            Kartu PDF
                                        </a>
                                        @if($latestSession)
                                            <button
                                                type="button"
                                                @click="openReviewModal(@js([
                                                    'studentName' => $student->name,
                                                    'studentIdentifier' => $student->identifier ?? '-',
                                                    'sessionType' => $latestSession->session_type_label,
                                                    'studyPlan' => $latestSession->study_plan,
                                                    'studentNotes' => $latestSession->student_notes ?? '',
                                                    'status' => $latestSession->status === 'revision' ? 'revision' : 'approved',
                                                    'advisorNotes' => $latestSession->advisor_notes ?? '',
                                                    'reviewUrl' => route('perwalian.sessions.review', $latestSession),
                                                ]))"
                                                class="h-8 px-3 rounded-lg bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm cursor-pointer"
                                            >
                                                Tinjau / ACC
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $user->role === 'admin' ? 6 : 5 }}" class="px-6 py-12 text-center space-y-1">
                                    <p class="text-sm font-bold text-slate-800 dark:text-slate-100">Belum Ada Mahasiswa Perwalian</p>
                                    <p class="text-xs text-slate-500 dark:text-slate-400">Belum ada mahasiswa bimbingan PA yang cocok dengan filter atau dipetakan untuk Anda.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($students->hasPages())
                <div class="px-4 sm:px-6 py-3 border-t border-slate-200 dark:border-slate-800">
                    {{ $students->links() }}
                </div>
            @endif
        </section>

        {{-- Review Modal --}}
        <div x-show="reviewModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs" role="dialog" aria-modal="true">
            <div @click.away="reviewModalOpen = false" class="w-full max-w-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-xl overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between">
                    <div>
                        <h3 class="text-base font-bold text-slate-800 dark:text-slate-100">Tinjau Perwalian Mahasiswa</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400" x-text="reviewData.studentName + ' (' + reviewData.studentIdentifier + ')'"></p>
                    </div>
                    <button type="button" @click="reviewModalOpen = false" class="w-8 h-8 rounded-lg flex items-center justify-center text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                    </button>
                </div>

                <form :action="reviewAction" method="POST" class="p-5 space-y-4">
                    @csrf
                    <input type="hidden" name="redirect_to" value="students">

                    <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700 space-y-1">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400" x-text="reviewData.sessionType"></p>
                        <p class="text-xs text-slate-700 dark:text-slate-200 whitespace-pre-line" x-text="reviewData.studyPlan"></p>
                        <p x-show="reviewData.studentNotes" class="text-xs text-slate-500 dark:text-slate-400 pt-1" x-text="'Catatan: ' + reviewData.studentNotes"></p>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Keputusan Dosen PA</label>
                        <select name="status" x-model="reviewData.status" required class="w-full h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100">
                            <option value="approved">Setujui Perwalian (ACC PA)</option>
                            <option value="revision">Minta Perbaikan / Revisi</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Catatan / Arahan Dosen PA</label>
                        <textarea name="advisor_notes" x-model="reviewData.advisorNotes" rows="3" :required="reviewData.status === 'revision'" placeholder="Berikan arahan mata kuliah atau catatan perbaikan untuk mahasiswa..." class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100"></textarea>
                    </div>

                    <div class="pt-3 border-t border-slate-200 dark:border-slate-800 flex items-center justify-end gap-2">
                        <button type="button" @click="reviewModalOpen = false" class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold cursor-pointer">Batal</button>
                        <button type="submit" class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm cursor-pointer">Simpan Keputusan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            function perwalianStudentsPage() {
                return {
                    reviewModalOpen: false,
                    reviewAction: '',
                    reviewData: {
                        studentName: '',
                        studentIdentifier: '',
                        sessionType: '',
                        studyPlan: '',
                        studentNotes: '',
                        status: 'approved',
                        advisorNotes: '',
                    },
                    openReviewModal(item) {
                        this.reviewAction = item.reviewUrl;
                        this.reviewData = {
                            studentName: item.studentName,
                            studentIdentifier: item.studentIdentifier,
                            sessionType: item.sessionType,
                            studyPlan: item.studyPlan,
                            studentNotes: item.studentNotes || '',
                            status: item.status || 'approved',
                            advisorNotes: item.advisorNotes || '',
                        };
                        this.reviewModalOpen = true;
                    },
                };
            }
        </script>
    @endpush
</x-app-layout>
