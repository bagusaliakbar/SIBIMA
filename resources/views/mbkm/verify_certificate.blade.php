<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi Sertifikat MBKM — SIBIMA</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full bg-slate-50 text-slate-800 antialiased py-10 px-4">
    <div class="max-w-3xl mx-auto space-y-6">
        <div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm">
            @if($isValid && $registration)
                <div class="flex flex-wrap items-start justify-between gap-4 border-b border-slate-100 pb-4">
                    <div class="flex items-center gap-3">
                        <span class="w-11 h-11 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-700 flex items-center justify-center shrink-0">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                        </span>
                        <div>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-800 border border-emerald-200">
                                SERTIFIKAT SAH &amp; TERVERIFIKASI
                            </span>
                            <h1 class="text-lg font-bold text-slate-900 mt-1">Sertifikat Penyelesaian MBKM</h1>
                            <p class="text-xs text-slate-500">Nomor: <strong class="font-mono text-slate-700">{{ $certificateNumber }}</strong></p>
                        </div>
                    </div>
                    <span class="text-[11px] font-mono text-slate-500 bg-slate-100 px-2.5 py-1 rounded-lg">
                        {{ $token }}
                    </span>
                </div>

                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 mt-5 text-xs">
                    <div class="p-3.5 rounded-xl bg-slate-50/70 border border-slate-100">
                        <dt class="text-[11px] text-slate-500">Nama Mahasiswa &amp; NPM</dt>
                        <dd class="font-bold text-slate-900 mt-0.5">{{ $registration->student?->name ?? '-' }} ({{ $registration->student?->identifier ?? '-' }})</dd>
                    </div>
                    <div class="p-3.5 rounded-xl bg-slate-50/70 border border-slate-100">
                        <dt class="text-[11px] text-slate-500">Program BKP &amp; Periode</dt>
                        <dd class="font-bold text-slate-900 mt-0.5">{{ $registration->program_label }} &middot; {{ $registration->academicPeriod?->name ?? '-' }}</dd>
                    </div>
                    <div class="p-3.5 rounded-xl bg-slate-50/70 border border-slate-100 sm:col-span-2">
                        <dt class="text-[11px] text-slate-500">Judul Kegiatan &amp; Mitra</dt>
                        <dd class="font-bold text-slate-900 mt-0.5">{{ $registration->activity_title }}</dd>
                        <dd class="text-slate-600 mt-0.5">{{ $registration->partner?->name ?? $registration->partner_name ?? '-' }}</dd>
                    </div>
                    <div class="p-3.5 rounded-xl bg-slate-50/70 border border-slate-100">
                        <dt class="text-[11px] text-slate-500">Total Jam &amp; SKS Konversi</dt>
                        <dd class="font-bold text-slate-900 mt-0.5 tabular-nums">{{ number_format((float) $totalHours, 1) }} Jam &middot; {{ $totalSks }} SKS</dd>
                    </div>
                    <div class="p-3.5 rounded-xl bg-slate-50/70 border border-slate-100">
                        <dt class="text-[11px] text-slate-500">Nilai Akhir &amp; Predikat</dt>
                        <dd class="font-bold text-emerald-700 mt-0.5">
                            @if($registration->final_score !== null)
                                {{ number_format((float) $registration->final_score, 1) }} ({{ $registration->final_grade ?? '-' }}) &middot; {{ $predicate }}
                            @else
                                Menunggu Penilaian Akhir
                            @endif
                        </dd>
                    </div>
                </dl>

                @if($registration->conversions->isNotEmpty())
                    <div class="mt-6">
                        <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-2">Rincian Konversi Mata Kuliah ({{ $totalSks }} SKS)</h2>
                        <div class="overflow-x-auto border border-slate-200 rounded-xl">
                            <table class="min-w-full divide-y divide-slate-200 text-xs text-left">
                                <thead class="bg-slate-50 text-slate-500 uppercase text-[11px]">
                                    <tr>
                                        <th class="px-4 py-2.5">Kode</th>
                                        <th class="px-4 py-2.5">Mata Kuliah</th>
                                        <th class="px-4 py-2.5 text-center">SKS</th>
                                        <th class="px-4 py-2.5 text-center">Nilai</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @foreach($registration->conversions as $conv)
                                        <tr>
                                            <td class="px-4 py-2 font-mono">{{ $conv->course_code }}</td>
                                            <td class="px-4 py-2 font-semibold text-slate-800">{{ $conv->course_name }}</td>
                                            <td class="px-4 py-2 text-center tabular-nums">{{ (int) $conv->sks }}</td>
                                            <td class="px-4 py-2 text-center font-bold">{{ $conv->letter_grade ?: '-' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif
            @else
                <div class="flex items-center gap-3 text-rose-700">
                    <span class="w-11 h-11 rounded-2xl bg-rose-50 border border-rose-200 flex items-center justify-center shrink-0">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                    </span>
                    <div>
                        <h1 class="text-base font-bold">Sertifikat Tidak Valid / Tidak Ditemukan</h1>
                        <p class="text-xs text-slate-600 mt-0.5">Kode verifikasi <span class="font-mono">{{ $token }}</span> tidak terdaftar pada sistem SIBIMA.</p>
                    </div>
                </div>
            @endif
        </div>
        <p class="text-center text-[11px] text-slate-400">
            SIBIMA &middot; Fakultas Ilmu Komputer Universitas Subang
        </p>
    </div>
</body>
</html>
