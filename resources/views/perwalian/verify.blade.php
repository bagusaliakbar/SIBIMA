<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi Kartu Kendali Perwalian - SIBIMA</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased bg-slate-50 text-slate-800 min-h-screen flex items-center justify-center p-4">
    <main class="w-full max-w-lg bg-white border border-slate-200 rounded-2xl shadow-sm p-6 sm:p-8 space-y-5">
        <div class="flex items-center gap-3 pb-4 border-b border-slate-100">
            <img src="{{ asset('logo_unsub.png') }}" alt="Logo UNSUB" class="w-10 h-10 object-contain">
            <div>
                <h1 class="text-base font-bold text-slate-900">Verifikasi Kartu Kendali Perwalian</h1>
                <p class="text-xs text-slate-500">SIBIMA &middot; Fakultas Ilmu Komputer Universitas Subang</p>
            </div>
        </div>

        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 flex items-center gap-3">
            <span class="w-9 h-9 rounded-full bg-emerald-100 text-emerald-700 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" /></svg>
            </span>
            <div>
                <p class="text-sm font-bold text-emerald-900">Dokumen Perwalian Sah &amp; Terdaftar</p>
                <p class="text-xs text-emerald-700">Tercatat pada {{ ($session->reviewed_at ?? $session->created_at)?->locale('id')->translatedFormat('d M Y H:i') ?? '-' }} WIB</p>
            </div>
        </div>

        <dl class="divide-y divide-slate-100 text-xs sm:text-sm">
            <div class="py-2.5 flex justify-between gap-4">
                <dt class="text-slate-500">Mahasiswa</dt>
                <dd class="font-bold text-slate-800 text-right">{{ $session->student?->name ?? '-' }} ({{ $session->student?->identifier ?? '-' }})</dd>
            </div>
            <div class="py-2.5 flex justify-between gap-4">
                <dt class="text-slate-500">Program Studi</dt>
                <dd class="font-semibold text-slate-800 text-right">{{ $session->student?->study_program ?? '-' }}</dd>
            </div>
            <div class="py-2.5 flex justify-between gap-4">
                <dt class="text-slate-500">Dosen PA</dt>
                <dd class="font-bold text-slate-800 text-right">{{ $session->advisor?->name ?? '-' }}</dd>
            </div>
            <div class="py-2.5 flex justify-between gap-4">
                <dt class="text-slate-500">Periode Akademik</dt>
                <dd class="font-semibold text-slate-800 text-right">{{ $session->academicPeriod?->name ?? '-' }}</dd>
            </div>
            <div class="py-2.5 flex justify-between gap-4">
                <dt class="text-slate-500">Jenis Perwalian</dt>
                <dd class="font-semibold text-slate-800 text-right">{{ $session->session_type_label }}</dd>
            </div>
        </dl>
    </main>
</body>
</html>
