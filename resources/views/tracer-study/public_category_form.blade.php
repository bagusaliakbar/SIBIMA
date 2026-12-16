<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $meta['title'] }} - Fasilkom UNSUB</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-50 text-slate-800 min-h-screen py-8 px-4">
    <div class="max-w-3xl mx-auto space-y-6">
        <div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm flex items-center gap-4">
            <img src="{{ asset('logo_unsub.png') }}" alt="Logo UNSUB" class="w-12 h-12 object-contain shrink-0">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-orange-600">Fasilkom Universitas Subang &middot; {{ $meta['target_label'] }}</p>
                <h1 class="text-lg sm:text-xl font-bold text-slate-800">{{ $meta['title'] }}</h1>
                <p class="text-xs text-slate-500 mt-0.5">{{ $meta['description'] }}</p>
            </div>
        </div>

        @if(session('success'))
            <div class="rounded-2xl bg-emerald-50 border border-emerald-200 px-5 py-4 text-sm text-emerald-800 font-medium">
                {{ session('success') }}
            </div>
        @endif

        @if($errors->any())
            <div class="rounded-2xl bg-rose-50 border border-rose-200 px-5 py-4 text-xs text-rose-800">
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('tracer-study.satisfaction.public.submit', $category) }}" method="POST" class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm space-y-6">
            @csrf

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Lengkap *</label>
                    <input type="text" name="respondent_name" value="{{ old('respondent_name') }}" required class="w-full h-10 px-3 rounded-xl border border-slate-200 text-xs">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">{{ $category === 'tendik' ? 'NIP / Jabatan' : 'Instansi / Perusahaan' }} *</label>
                    <input type="text" name="respondent_unit" value="{{ old('respondent_unit') }}" required class="w-full h-10 px-3 rounded-xl border border-slate-200 text-xs">
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">No. Identitas / Kontak (Opsional)</label>
                    <input type="text" name="respondent_identifier" value="{{ old('respondent_identifier') }}" class="w-full h-10 px-3 rounded-xl border border-slate-200 text-xs">
                </div>
            </div>

            <div class="space-y-3">
                <h2 class="text-sm font-bold text-slate-800 border-b border-slate-100 pb-2">Penilaian Kualitas Layanan Manajemen</h2>
                @foreach(\App\Models\SatisfactionSurvey::ASPECTS as $col => $label)
                    <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <span class="text-xs font-semibold text-slate-800">{{ $label }} *</span>
                        <select name="{{ $col }}" required class="h-9 px-3 rounded-lg border border-slate-200 bg-white text-xs text-slate-700">
                            @foreach(\App\Models\SatisfactionSurvey::RATING_LABELS as $score => $ratingLabel)
                                <option value="{{ $score }}" @selected((int) old($col, 4) === $score)>{{ $score }} - {{ $ratingLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                @endforeach
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Saran / Masukan</label>
                <textarea name="feedback" rows="3" class="w-full p-3 rounded-xl border border-slate-200 text-xs">{{ old('feedback') }}</textarea>
            </div>

            <div class="flex justify-end">
                <button type="submit" class="h-11 px-6 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm cursor-pointer">
                    Kirim Penilaian Survei
                </button>
            </div>
        </form>
    </div>
</body>
</html>
