<x-app-layout>
    @section('title', 'Survei Kepuasan Pengguna Lulusan (LKPS)')

    <div class="space-y-6" x-data="{ copied: false }">
        @if(session('success'))
            <div class="rounded-2xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60 px-4 py-3 text-sm text-emerald-800 dark:text-emerald-200">
                {{ session('success') }}
            </div>
        @endif

        <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
            <div class="px-5 py-5 sm:px-6 flex flex-col lg:flex-row lg:items-center justify-between gap-4 border-b border-slate-100 dark:border-slate-800">
                <div>
                    <h1 class="text-base sm:text-xl font-bold text-slate-800 dark:text-slate-100">Rekapitulasi Kepuasan Pengguna Lulusan (Tabel 8.e.2 LKPS)</h1>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                        Total {{ number_format($totalSurveys) }} penilaian dari perusahaan/instansi pengguna lulusan.
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2.5">
                    <button type="button"
                            @click="navigator.clipboard.writeText(@js($publicEmployerUrl)); copied = true; setTimeout(() => copied = false, 2000)"
                            class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold cursor-pointer">
                        <span x-text="copied ? 'Tautan Publik Disalin!' : 'Salin Link Form Pengguna'"></span>
                    </button>
                    @if($canManage)
                        <a href="{{ route('tracer-study.index') }}" class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center">
                            Kembali ke Tracer Study
                        </a>
                    @elseif($user->role === 'mahasiswa')
                        <a href="{{ route('tracer-study.questionnaire') }}" class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center">
                            Isi Tracer Study
                        </a>
                    @endif
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50/80 dark:bg-slate-800/60 border-b border-slate-200 dark:border-slate-800 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                            <th class="px-5 py-3">Aspek Penilaian Kemampuan</th>
                            <th class="px-4 py-3 text-center">Sangat Baik (%)</th>
                            <th class="px-4 py-3 text-center">Baik (%)</th>
                            <th class="px-4 py-3 text-center">Cukup (%)</th>
                            <th class="px-4 py-3 text-center">Kurang (%)</th>
                            <th class="px-4 py-3 text-center">Rata-rata (1-4)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @foreach($lkpsTable as $row)
                            <tr>
                                <td class="px-5 py-3 font-semibold text-slate-800 dark:text-slate-100">{{ $row['label'] }}</td>
                                <td class="px-4 py-3 text-center text-emerald-700 dark:text-emerald-400 font-semibold">{{ $row['pct_4'] }}%</td>
                                <td class="px-4 py-3 text-center text-blue-700 dark:text-blue-400 font-semibold">{{ $row['pct_3'] }}%</td>
                                <td class="px-4 py-3 text-center text-amber-700 dark:text-amber-400">{{ $row['pct_2'] }}%</td>
                                <td class="px-4 py-3 text-center text-rose-700 dark:text-rose-400">{{ $row['pct_1'] }}%</td>
                                <td class="px-4 py-3 text-center font-bold text-slate-800 dark:text-slate-100">{{ number_format($row['avg'], 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800">
                <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100">Daftar Penilaian Pengguna Lulusan</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50/80 dark:bg-slate-800/60 border-b border-slate-200 dark:border-slate-800 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                            <th class="px-5 py-3">Perusahaan / Penilai</th>
                            <th class="px-5 py-3">Alumni yang Dinilai</th>
                            <th class="px-5 py-3 text-center">Skor Rata-rata</th>
                            <th class="px-5 py-3">Masukan / Saran</th>
                            @if($canManage)
                                <th class="px-5 py-3 text-right">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($surveys as $survey)
                            <tr>
                                <td class="px-5 py-3.5">
                                    <div class="font-bold text-slate-800 dark:text-slate-100">{{ $survey->company_name }}</div>
                                    <div class="text-slate-500 dark:text-slate-400">{{ $survey->respondent_name }} ({{ $survey->respondent_position }})</div>
                                </td>
                                <td class="px-5 py-3.5">
                                    <div class="font-semibold text-slate-800 dark:text-slate-200">{{ $survey->alumni_name }}</div>
                                    <div class="text-slate-500 dark:text-slate-400">{{ $survey->study_program ?? '-' }} @if($survey->graduation_year) &middot; {{ $survey->graduation_year }} @endif</div>
                                </td>
                                <td class="px-5 py-3.5 text-center font-bold text-indigo-700 dark:text-indigo-400">
                                    {{ number_format($survey->averageScore(), 2) }} / 4.00
                                </td>
                                <td class="px-5 py-3.5 text-slate-600 dark:text-slate-300">{{ $survey->feedback ?: '-' }}</td>
                                @if($canManage)
                                    <td class="px-5 py-3.5 text-right">
                                        <form action="{{ route('tracer-study.employer-surveys.destroy', $survey) }}" method="POST" onsubmit="return confirm('Hapus penilaian ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="h-8 px-3 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60 font-semibold cursor-pointer">Hapus</button>
                                        </form>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $canManage ? 5 : 4 }}" class="px-5 py-10 text-center text-slate-500 dark:text-slate-400">
                                    Belum ada penilaian pengguna lulusan yang masuk.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($surveys->hasPages())
                <div class="px-5 py-4 border-t border-slate-100 dark:border-slate-800">{{ $surveys->links() }}</div>
            @endif
        </section>
    </div>
</x-app-layout>
