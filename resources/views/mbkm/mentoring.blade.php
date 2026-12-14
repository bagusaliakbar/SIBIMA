<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-xl sm:text-2xl font-bold text-slate-800 dark:text-slate-100">
                    Bimbingan MBKM
                </h1>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                    @if($user->role === 'mahasiswa')
                        Konsultasi progres kegiatan, laporan akhir, dan konversi SKS bersama Pembimbing 1 &amp; Pembimbing 2.
                    @elseif($user->role === 'dosen')
                        Daftar catatan bimbingan mahasiswa bimbingan MBKM Anda untuk direview dan diberi arahan.
                    @elseif($user->role === 'mitra')
                        Catatan bimbingan dan pendampingan peserta MBKM dari instansi mitra.
                    @else
                        Pemantauan aktivitas bimbingan MBKM lintas pembimbing dosen prodi dan mitra.
                    @endif
                </p>
            </div>
        </div>
    </x-slot>

    <div class="space-y-6 pb-12"
         x-data="{
            createModalOpen: false,
            reviewModalOpen: false,
            reviewActionUrl: '',
            reviewMeta: { student: '', topic: '', slotLabel: '', notes: '', status: 'approved', feedback: '' },
            openReview(session) {
                this.reviewActionUrl = session.reviewUrl;
                this.reviewMeta = {
                    student: session.student,
                    topic: session.topic,
                    slotLabel: session.slotLabel,
                    notes: session.notes,
                    status: session.status === 'revision' ? 'revision' : 'approved',
                    feedback: session.feedback || ''
                };
                this.reviewModalOpen = true;
            }
         }">

        @if(session('success'))
            <div class="p-4 rounded-2xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60 flex items-center gap-3">
                <span class="w-8 h-8 rounded-full bg-emerald-100 dark:bg-emerald-900/60 text-emerald-700 dark:text-emerald-300 flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" /></svg>
                </span>
                <p class="text-xs sm:text-sm font-semibold text-emerald-800 dark:text-emerald-200">{{ session('success') }}</p>
            </div>
        @endif

        @if(session('error'))
            <div class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800/60 flex items-center gap-3">
                <span class="w-8 h-8 rounded-full bg-rose-100 dark:bg-rose-900/60 text-rose-700 dark:text-rose-300 flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                </span>
                <p class="text-xs sm:text-sm font-semibold text-rose-800 dark:text-rose-200">{{ session('error') }}</p>
            </div>
        @endif

        @if($errors->any())
            <div class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800/60 text-xs text-rose-800 dark:text-rose-200">
                <ul class="list-disc list-inside space-y-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- KPI Summary --}}
        <section class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm">
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Total Sesi Bimbingan</p>
                <p class="text-2xl font-extrabold text-slate-800 dark:text-slate-100 mt-1 tabular-nums">{{ $stats['total'] }}</p>
            </div>
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm">
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Menunggu Review</p>
                <p class="text-2xl font-extrabold text-amber-600 dark:text-amber-400 mt-1 tabular-nums">{{ $stats['pending'] }}</p>
            </div>
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm">
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Disetujui</p>
                <p class="text-2xl font-extrabold text-emerald-600 dark:text-emerald-400 mt-1 tabular-nums">{{ $stats['approved'] }}</p>
            </div>
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm">
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Perlu Revisi</p>
                <p class="text-2xl font-extrabold text-rose-600 dark:text-rose-400 mt-1 tabular-nums">{{ $stats['revision'] }}</p>
            </div>
        </section>

        {{-- 2-Tier Management Table Card --}}
        <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
            {{-- Tier 1 Header --}}
            <div class="px-5 py-4 sm:px-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-100 dark:border-slate-800">
                <div>
                    <h2 class="text-base font-bold text-slate-800 dark:text-slate-100">Riwayat &amp; Antrean Bimbingan MBKM</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        Catat konsultasi berkala, arahan pembimbing, dan cetak Kartu Bimbingan MBKM resmi.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    @if($user->role === 'mahasiswa')
                        @if($eligibleRegistrations->isNotEmpty())
                            <a href="{{ route('mbkm.mentoring.pdf', $eligibleRegistrations->first()) }}" target="_blank"
                               class="h-10 px-3.5 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-2 transition-colors">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" /></svg>
                                <span>Cetak Kartu Bimbingan</span>
                            </a>
                            <button type="button" @click="createModalOpen = true"
                                    class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm inline-flex items-center gap-2 transition-colors cursor-pointer">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" /></svg>
                                <span>Ajukan Bimbingan</span>
                            </button>
                        @else
                            <a href="{{ route('mbkm.create') }}"
                               class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm inline-flex items-center gap-2 transition-colors">
                                <span>Daftar MBKM Terlebih Dahulu</span>
                            </a>
                        @endif
                    @endif
                </div>
            </div>

            {{-- Tier 2 Toolbar --}}
            <div class="px-5 py-3.5 sm:px-6 bg-slate-50/60 dark:bg-slate-800/40 border-b border-slate-100 dark:border-slate-800">
                <form method="GET" action="{{ route('mbkm.mentoring.index') }}" class="flex flex-wrap items-center gap-2.5">
                    <select name="period_id" onchange="this.form.submit()"
                            class="h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-200 px-3">
                        <option value="all" @selected($selectedPeriodId === null)>Semua Periode</option>
                        @foreach($periods as $p)
                            <option value="{{ $p->id }}" @selected((int) $selectedPeriodId === (int) $p->id)>{{ $p->name }}</option>
                        @endforeach
                    </select>

                    <select name="status" onchange="this.form.submit()"
                            class="h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-200 px-3">
                        <option value="all" @selected($statusFilter === 'all')>Semua Status</option>
                        @foreach(\App\Models\MbkmMentoringSession::STATUSES as $k => $lbl)
                            <option value="{{ $k }}" @selected($statusFilter === $k)>{{ $lbl }}</option>
                        @endforeach
                    </select>

                    <div class="relative flex-1 min-w-[200px] max-w-sm">
                        <input type="text" name="search" value="{{ $search }}" placeholder="Cari topik, catatan, atau nama mahasiswa..."
                               class="w-full h-10 pl-3.5 pr-9 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100">
                    </div>

                    <button type="submit"
                            class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold cursor-pointer">
                        Filter
                    </button>

                    @if($search !== '' || $statusFilter !== 'all')
                        <a href="{{ route('mbkm.mentoring.index') }}"
                           class="h-10 px-3.5 rounded-xl bg-white hover:bg-slate-50 text-slate-600 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-300 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center">
                            Reset
                        </a>
                    @endif
                </form>
            </div>

            {{-- Table --}}
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="border-b border-slate-200 dark:border-slate-800 bg-slate-50/80 dark:bg-slate-800/60 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                            <th class="py-3 px-4">Tanggal</th>
                            @if($user->role !== 'mahasiswa')
                                <th class="py-3 px-4">Mahasiswa</th>
                            @endif
                            <th class="py-3 px-4">Topik &amp; Catatan</th>
                            <th class="py-3 px-4">Pembimbing</th>
                            <th class="py-3 px-4">Status</th>
                            <th class="py-3 px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($sessions as $item)
                            @php
                                $sBadge = $item->status_badge;
                                $reg = $item->registration;
                                $slotLabel = \App\Models\MbkmMentoringSession::SUPERVISOR_SLOTS[$item->supervisor_slot] ?? 'Pembimbing';
                                $canReviewItem = $isManager
                                    || ($user->role === 'dosen' && ((int) $reg?->supervisor_id === (int) $user->id || (int) $reg?->supervisor2_id === (int) $user->id))
                                    || ($user->role === 'mitra' && ((int) $reg?->supervisor2_id === (int) $user->id || (int) $reg?->mitra_user_id === (int) $user->id));
                                $canDeleteItem = $isManager || ($user->role === 'mahasiswa' && (int) $item->student_id === (int) $user->id && $item->status === \App\Models\MbkmMentoringSession::STATUS_PENDING);
                            @endphp
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/30 transition-colors">
                                <td class="py-3.5 px-4 whitespace-nowrap align-top">
                                    <p class="font-bold text-slate-800 dark:text-slate-100 tabular-nums">{{ $item->session_date?->format('d M Y') ?? '-' }}</p>
                                    <span class="inline-block mt-1 px-2 py-0.5 rounded-md text-[10px] font-semibold bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300">
                                        {{ \App\Models\MbkmMentoringSession::DELIVERY_MODES[$item->delivery_mode] ?? $item->delivery_mode }}
                                    </span>
                                </td>

                                @if($user->role !== 'mahasiswa')
                                    <td class="py-3.5 px-4 align-top">
                                        <p class="font-bold text-slate-800 dark:text-slate-100">{{ $item->student?->name ?? '-' }}</p>
                                        <p class="text-[11px] text-slate-500 dark:text-slate-400 tabular-nums">{{ $item->student?->identifier ?? '-' }}</p>
                                        <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">{{ $reg?->partner_name ?? '-' }}</p>
                                    </td>
                                @endif

                                <td class="py-3.5 px-4 align-top max-w-md">
                                    <div class="flex flex-wrap items-center gap-1.5 mb-1">
                                        <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-blue-50 text-blue-800 border border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60">
                                            {{ $item->category_label }}
                                        </span>
                                        <span class="text-[11px] text-slate-500 dark:text-slate-400 truncate">{{ $reg?->activity_title ?? '' }}</span>
                                    </div>
                                    <p class="font-bold text-slate-800 dark:text-slate-100">{{ $item->topic }}</p>
                                    <p class="text-slate-600 dark:text-slate-300 mt-1 whitespace-pre-line leading-relaxed">{{ $item->student_notes }}</p>
                                    @if($item->attachment_url)
                                        <a href="{{ $item->attachment_url }}" target="_blank" rel="noopener noreferrer"
                                           class="inline-flex items-center gap-1 mt-1.5 text-[11px] font-semibold text-blue-600 hover:text-blue-700 dark:text-blue-400">
                                            <span>Lihat Lampiran &nearr;</span>
                                        </a>
                                    @endif
                                    @if($item->supervisor_feedback)
                                        <div class="mt-2 p-2.5 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/80 dark:border-slate-700/80">
                                            <p class="text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400">Arahan Pembimbing ({{ $item->reviewer?->name ?? 'Pembimbing' }})</p>
                                            <p class="text-slate-700 dark:text-slate-200 mt-0.5 whitespace-pre-line">{{ $item->supervisor_feedback }}</p>
                                        </div>
                                    @endif
                                </td>

                                <td class="py-3.5 px-4 align-top">
                                    <p class="font-semibold text-slate-800 dark:text-slate-100">{{ $item->supervisor?->name ?? 'Belum ditetapkan' }}</p>
                                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">{{ $slotLabel }}</p>
                                </td>

                                <td class="py-3.5 px-4 align-top whitespace-nowrap">
                                    <x-status-badge :type="$sBadge['type']" :label="$sBadge['label']" />
                                    @if($item->reviewed_at)
                                        <p class="text-[10px] text-slate-400 dark:text-slate-500 mt-1 tabular-nums">{{ $item->reviewed_at->format('d/m/Y H:i') }}</p>
                                    @endif
                                </td>

                                <td class="py-3.5 px-4 align-top text-right whitespace-nowrap">
                                    <div class="inline-flex items-center justify-end gap-1.5">
                                        @if($canReviewItem)
                                            @php
                                                $reviewPayload = [
                                                    'reviewUrl' => route('mbkm.mentoring.review', $item),
                                                    'student' => $item->student?->name ?? '-',
                                                    'topic' => $item->topic,
                                                    'slotLabel' => $slotLabel,
                                                    'notes' => $item->student_notes,
                                                    'status' => $item->status,
                                                    'feedback' => $item->supervisor_feedback ?? '',
                                                ];
                                            @endphp
                                            <button type="button"
                                                    @click="openReview({{ \Illuminate\Support\Js::from($reviewPayload) }})"
                                                    class="h-8 px-3 rounded-lg bg-orange-600 hover:bg-orange-700 text-white text-[11px] font-semibold cursor-pointer">
                                                Review
                                            </button>
                                        @endif

                                        @if($reg)
                                            <a href="{{ route('mbkm.mentoring.pdf', $reg) }}" target="_blank" title="Cetak Kartu Bimbingan PDF"
                                               class="h-8 px-2.5 rounded-lg bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-[11px] font-semibold inline-flex items-center">
                                                PDF
                                            </a>
                                        @endif

                                        @if($canDeleteItem)
                                            <form method="POST" action="{{ route('mbkm.mentoring.destroy', $item) }}" onsubmit="return confirm('Hapus catatan bimbingan ini?');" class="inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                        class="h-8 px-2.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 dark:bg-rose-950/40 dark:hover:bg-rose-900/50 dark:text-rose-300 dark:border-rose-800/60 text-[11px] font-semibold cursor-pointer">
                                                    Hapus
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $user->role !== 'mahasiswa' ? 6 : 5 }}" class="py-10 px-6 text-center text-slate-500 dark:text-slate-400">
                                    Belum ada catatan bimbingan MBKM yang tercatat.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($sessions->hasPages())
                <div class="px-5 py-3.5 border-t border-slate-100 dark:border-slate-800">
                    {{ $sessions->links() }}
                </div>
            @endif
        </section>

        {{-- Create Mentoring Modal (Mahasiswa) --}}
        @if($user->role === 'mahasiswa' && $eligibleRegistrations->isNotEmpty())
            <div x-show="createModalOpen" x-cloak @click.self="createModalOpen = false" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs overflow-y-auto" role="dialog" aria-modal="true">
                <div class="w-full max-w-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-xl overflow-hidden my-6">
                    <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between">
                        <div>
                            <h3 class="text-base font-bold text-slate-800 dark:text-slate-100">Ajukan Catatan Bimbingan MBKM</h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400">Sesi bimbingan akan dikirim ke Pembimbing 1 atau Pembimbing 2 untuk direview.</p>
                        </div>
                        <button type="button" @click="createModalOpen = false" class="w-8 h-8 rounded-lg flex items-center justify-center text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 cursor-pointer">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                        </button>
                    </div>

                    <form method="POST" action="{{ route('mbkm.mentoring.store') }}" class="p-6 space-y-4">
                        @csrf
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Kegiatan MBKM <span class="text-rose-600">*</span></label>
                            <select name="mbkm_registration_id" required class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3">
                                @foreach($eligibleRegistrations as $regOpt)
                                    <option value="{{ $regOpt->id }}">{{ $regOpt->program_label }} &mdash; {{ $regOpt->partner_name }} ({{ $regOpt->academicPeriod?->name ?? '-' }})</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Pembimbing Tujuan <span class="text-rose-600">*</span></label>
                                <select name="supervisor_slot" required class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3">
                                    @foreach(\App\Models\MbkmMentoringSession::SUPERVISOR_SLOTS as $k => $lbl)
                                        <option value="{{ $k }}">{{ $lbl }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Tanggal Bimbingan <span class="text-rose-600">*</span></label>
                                <x-date-picker name="session_date" :value="old('session_date', now()->toDateString())" required />
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Kategori Pembahasan <span class="text-rose-600">*</span></label>
                                <select name="category" required class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3">
                                    @foreach(\App\Models\MbkmMentoringSession::CATEGORIES as $k => $lbl)
                                        <option value="{{ $k }}">{{ $lbl }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Metode Pelaksanaan <span class="text-rose-600">*</span></label>
                                <select name="delivery_mode" required class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3">
                                    @foreach(\App\Models\MbkmMentoringSession::DELIVERY_MODES as $k => $lbl)
                                        <option value="{{ $k }}">{{ $lbl }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Topik Bimbingan <span class="text-rose-600">*</span></label>
                            <input type="text" name="topic" value="{{ old('topic') }}" required maxlength="200" placeholder="Misal: Konsultasi struktur Bab 2 Laporan Akhir &amp; konversi SKS"
                                   class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3.5">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Ringkasan Progres / Pertanyaan <span class="text-rose-600">*</span></label>
                            <textarea name="student_notes" rows="3" required placeholder="Jelaskan progres kegiatan, kendala yang dihadapi, atau hal yang dikonsultasikan..."
                                      class="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 p-3.5">{{ old('student_notes') }}</textarea>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Tautan Lampiran / Draft Google Drive (Opsional)</label>
                            <input type="url" name="attachment_url" value="{{ old('attachment_url') }}" placeholder="https://drive.google.com/..."
                                   class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3.5">
                        </div>

                        <div class="pt-3 border-t border-slate-200 dark:border-slate-800 flex justify-end gap-2.5">
                            <button type="button" @click="createModalOpen = false" class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold cursor-pointer">Batal</button>
                            <button type="submit" class="h-10 px-5 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm cursor-pointer">Kirim Catatan Bimbingan</button>
                        </div>
                    </form>
                </div>
            </div>
        @endif

        {{-- Review Mentoring Modal (Dosen / Mitra / Kaprodi / Admin) --}}
        <div x-show="reviewModalOpen" x-cloak @click.self="reviewModalOpen = false" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs" role="dialog" aria-modal="true">
            <div class="w-full max-w-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-xl overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between">
                    <div>
                        <h3 class="text-base font-bold text-slate-800 dark:text-slate-100">Review Bimbingan MBKM</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400" x-text="reviewMeta.student + ' · ' + reviewMeta.slotLabel"></p>
                    </div>
                    <button type="button" @click="reviewModalOpen = false" class="w-8 h-8 rounded-lg flex items-center justify-center text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                    </button>
                </div>

                <form method="POST" :action="reviewActionUrl" class="p-6 space-y-4">
                    @csrf
                    <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700 text-xs space-y-1">
                        <p class="font-bold text-slate-800 dark:text-slate-100" x-text="reviewMeta.topic"></p>
                        <p class="text-slate-600 dark:text-slate-300 whitespace-pre-line" x-text="reviewMeta.notes"></p>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Keputusan Review</label>
                        <select name="status" x-model="reviewMeta.status" required class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3">
                            <option value="approved">Disetujui</option>
                            <option value="revision">Perlu Revisi</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Arahan / Feedback Pembimbing</label>
                        <textarea name="supervisor_feedback" x-model="reviewMeta.feedback" rows="3" placeholder="Tuliskan catatan arahan atau perbaikan untuk mahasiswa..."
                                  class="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 p-3.5"></textarea>
                    </div>

                    <div class="pt-3 border-t border-slate-200 dark:border-slate-800 flex justify-end gap-2.5">
                        <button type="button" @click="reviewModalOpen = false" class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold cursor-pointer">Batal</button>
                        <button type="submit" class="h-10 px-5 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm cursor-pointer">Simpan Review</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
