<x-app-layout>
    <x-slot name="header">
        <div class="w-full flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <x-breadcrumb :items="[
                    ['label' => 'Portal Modul', 'route' => route('portal.index')],
                    ['label' => 'Bimbingan Capstone Project', 'route' => route('capstone.index')],
                    ['label' => 'Plot Dosen Capstone', 'route' => null],
                ]" />
                <h1 class="text-xl sm:text-2xl font-bold text-slate-800 dark:text-slate-100 tracking-tight">
                    Plot Dosen Capstone
                </h1>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                    Tentukan dosen yang diizinkan mengakses modul Bimbingan Capstone Project. Dosen yang belum diplot tidak dapat membuka modul ini.
                </p>
            </div>
        </div>
    </x-slot>

    <div class="w-full pb-12 space-y-6">
        @if(session('success'))
            <div class="p-4 rounded-2xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60 flex items-center gap-3">
                <span class="w-8 h-8 rounded-full bg-emerald-100 dark:bg-emerald-900/60 text-emerald-700 dark:text-emerald-300 flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" /></svg>
                </span>
                <p class="text-xs sm:text-sm font-semibold text-emerald-800 dark:text-emerald-200">{{ session('success') }}</p>
            </div>
        @endif

        @if($errors->any())
            <div class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800/60 space-y-1">
                <p class="text-xs font-bold text-rose-800 dark:text-rose-200">Mohon periksa kembali isian:</p>
                <ul class="list-disc list-inside text-xs text-rose-700 dark:text-rose-300 space-y-0.5">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- KPI Summary --}}
        <section class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 sm:p-5 shadow-sm flex items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Total Dosen Aktif</p>
                    <p class="text-2xl font-bold text-slate-800 dark:text-slate-100 mt-1 tabular-nums">{{ $stats['total_dosen'] }}</p>
                </div>
                <span class="w-10 h-10 rounded-xl bg-slate-50 dark:bg-slate-800/70 border border-slate-200 dark:border-slate-700 text-slate-500 dark:text-slate-400 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                </span>
            </div>

            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 sm:p-5 shadow-sm flex items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Dosen Capstone Terplot</p>
                    <p class="text-2xl font-bold text-emerald-600 dark:text-emerald-400 mt-1 tabular-nums">{{ $stats['plotted_count'] }}</p>
                </div>
                <span class="w-10 h-10 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                </span>
            </div>

            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 sm:p-5 shadow-sm flex items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Belum Diplot</p>
                    <p class="text-2xl font-bold text-amber-600 dark:text-amber-400 mt-1 tabular-nums">{{ $stats['unplotted_count'] }}</p>
                </div>
                <span class="w-10 h-10 rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800/60 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" /></svg>
                </span>
            </div>
        </section>

        {{-- Form Tambah Plot Dosen --}}
        <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 sm:p-6 shadow-sm space-y-4">
            <div class="pb-3 border-b border-slate-100 dark:border-slate-800">
                <h2 class="text-base font-bold text-slate-800 dark:text-slate-100">Tambah Dosen Pengampu / Pembimbing Capstone</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Hanya dosen yang ditambahkan ke daftar ini (serta Kaprodi/Admin) yang dapat membuka modul Capstone Project.</p>
            </div>

            <form method="POST" action="{{ route('capstone.lecturers.store') }}" class="grid grid-cols-1 lg:grid-cols-12 gap-3 items-end">
                @csrf
                <div class="lg:col-span-4">
                    <label for="dosen_id" class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1.5">
                        Pilih Dosen <span class="text-rose-600">*</span>
                    </label>
                    <select id="dosen_id" name="dosen_id" required
                            class="w-full h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs sm:text-sm text-slate-800 dark:text-slate-100 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20">
                        <option value="">-- Pilih Dosen --</option>
                        @foreach($availableLecturers as $lect)
                            <option value="{{ $lect->id }}" @selected((int) old('dosen_id') === (int) $lect->id)>
                                {{ $lect->name }}{{ $lect->identifier ? ' (' . $lect->identifier . ')' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="lg:col-span-3">
                    <label for="course_key" class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1.5">
                        Mata Kuliah Pengampu
                    </label>
                    <select id="course_key" name="course_key"
                            class="w-full h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs sm:text-sm text-slate-800 dark:text-slate-100 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20">
                        <option value="">-- Pilih Mata Kuliah --</option>
                        @foreach($courses as $cKey => $cLabel)
                            <option value="{{ $cKey }}" @selected(old('course_key') === $cKey)>{{ $cLabel }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="lg:col-span-3">
                    <label for="notes" class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1.5">
                        Catatan / Keterangan (Opsional)
                    </label>
                    <input id="notes" type="text" name="notes" value="{{ old('notes') }}" maxlength="255"
                           placeholder="Contoh: Kelas A / Koordinator"
                           class="w-full h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs sm:text-sm text-slate-800 dark:text-slate-100 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20" />
                </div>

                <div class="lg:col-span-2">
                    <button type="submit"
                            class="w-full h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 dark:bg-orange-600 dark:hover:bg-orange-500 text-white text-xs font-semibold shadow-sm inline-flex items-center justify-center gap-1.5 cursor-pointer transition-colors">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" /></svg>
                        <span>Plot Dosen</span>
                    </button>
                </div>
            </form>
        </section>

        {{-- Tabel Dosen Terplot --}}
        <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
            <div class="p-4 sm:px-6 sm:py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-bold text-slate-800 dark:text-slate-100">Daftar Dosen Capstone Terplot</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Menampilkan {{ $plotted->count() }} dosen yang saat ini memiliki akses ke modul Capstone Project.</p>
                </div>

                <form method="GET" action="{{ route('capstone.lecturers.index') }}" class="flex items-center gap-2 w-full sm:w-auto">
                    <div class="relative flex-1 sm:w-64">
                        <svg class="w-4 h-4 text-slate-400 pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
                        <input type="text" name="search" value="{{ $search }}" placeholder="Cari nama, NIDN, email..."
                               class="w-full h-10 pl-10 pr-9 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 placeholder:text-slate-400 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20" />
                        @if($search !== '')
                            <button type="button" onclick="this.previousElementSibling.value=''; this.form.submit();" aria-label="Hapus pencarian"
                                    class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 cursor-pointer">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                            </button>
                        @endif
                    </div>
                    <button type="submit" class="h-10 px-3.5 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold cursor-pointer">
                        Cari
                    </button>
                </form>
            </div>

            <div class="overflow-x-auto border-t border-slate-100 dark:border-slate-800">
                <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-left text-xs">
                    <thead class="bg-slate-50/70 dark:bg-slate-800/50">
                        <tr>
                            <th class="px-5 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Dosen</th>
                            <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Mata Kuliah Pengampu</th>
                            <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Email</th>
                            <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Catatan</th>
                            <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Diplot Oleh</th>
                            <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 text-center">Status</th>
                            <th class="px-5 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($plotted as $item)
                            <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-800/30">
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    <p class="font-bold text-slate-800 dark:text-slate-100">{{ $item->dosen?->name ?? '-' }}</p>
                                    <p class="text-[11px] font-mono text-slate-500 dark:text-slate-400">{{ $item->dosen?->identifier ?? '-' }}</p>
                                </td>
                                <td class="px-4 py-3.5 whitespace-nowrap">
                                    <form method="POST" action="{{ route('capstone.lecturers.update', $item) }}" class="flex items-center gap-1.5">
                                        @csrf
                                        @method('PATCH')
                                        <select name="course_key" onchange="this.form.submit()" aria-label="Mata Kuliah Pengampu {{ $item->dosen?->name }}"
                                                class="h-8 px-2.5 rounded-lg border text-[11px] font-semibold cursor-pointer {{ $item->course_key ? 'border-blue-200 bg-blue-50/70 text-blue-800 dark:border-blue-800/60 dark:bg-blue-950/40 dark:text-blue-200' : 'border-amber-200 bg-amber-50/70 text-amber-800 dark:border-amber-800/60 dark:bg-amber-950/40 dark:text-amber-300' }}">
                                            <option value="">Belum ditetapkan</option>
                                            @foreach($courses as $cKey => $cLabel)
                                                <option value="{{ $cKey }}" @selected($item->course_key === $cKey)>{{ $cLabel }}</option>
                                            @endforeach
                                        </select>
                                    </form>
                                </td>
                                <td class="px-4 py-3.5 whitespace-nowrap text-slate-600 dark:text-slate-300">
                                    {{ $item->dosen?->email ?? '-' }}
                                </td>
                                <td class="px-4 py-3.5 text-slate-600 dark:text-slate-300 max-w-xs">
                                    {{ $item->notes ?: '-' }}
                                </td>
                                <td class="px-4 py-3.5 whitespace-nowrap">
                                    <p class="font-medium text-slate-700 dark:text-slate-200">{{ $item->assigner?->name ?? '-' }}</p>
                                    <p class="text-[11px] text-slate-500 dark:text-slate-400">{{ $item->created_at?->locale('id')->translatedFormat('d M Y H:i') ?? '-' }}</p>
                                </td>
                                <td class="px-4 py-3.5 text-center whitespace-nowrap">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60">
                                        Akses Aktif
                                    </span>
                                </td>
                                <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                    <form method="POST" action="{{ route('capstone.lecturers.destroy', $item) }}" class="inline"
                                          data-confirm="Cabut akses modul Capstone Project untuk {{ $item->dosen?->name ?? 'dosen ini' }}?"
                                          data-confirm-title="Hapus Plot Dosen Capstone"
                                          data-confirm-type="danger"
                                          data-confirm-button="Ya, Cabut Akses">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                class="h-8 px-3 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 dark:bg-rose-950/40 dark:hover:bg-rose-900/50 dark:text-rose-300 dark:border-rose-800/60 text-xs font-semibold cursor-pointer transition-colors">
                                            Hapus Plot
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-6 py-10 text-center">
                                    <p class="text-sm font-bold text-slate-800 dark:text-slate-100">Belum Ada Dosen yang Diplot</p>
                                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Pilih dosen pada formulir di atas untuk memberikan akses ke modul Capstone Project.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-app-layout>
