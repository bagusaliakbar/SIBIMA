<x-app-layout>
    @section('title', 'Kelola Survei Kepuasan')

    <div
        class="space-y-6"
        x-data="{
            addModalOpen: false,
            editModalOpen: false,
            bulkScaleModalOpen: false,
            editAction: '',
            addScaleRows: @js($defaultScale),
            editForm: {
                section_title: '',
                question_text: '',
                sort_order: 1,
                is_active: true,
                scale_options: @js($defaultScale)
            },
            bulkScaleRows: @js($defaultScale),
            openEdit(item) {
                this.editAction = '{{ url('/tracer-study/kelola-survei') }}/' + item.id;
                const opts = Array.isArray(item.scale_options) && item.scale_options.length
                    ? item.scale_options.map(o => ({ score: o.score, label: o.label }))
                    : @js($defaultScale);
                this.editForm = {
                    section_title: item.section_title || '',
                    question_text: item.question_text || '',
                    sort_order: item.sort_order ?? 1,
                    is_active: Boolean(item.is_active),
                    scale_options: opts
                };
                this.editModalOpen = true;
            },
            addOptionRow(target) {
                const nextScore = target.length ? Math.max(...target.map(r => Number(r.score) || 0)) + 1 : 5;
                target.push({ score: Math.min(10, nextScore), label: '' });
            },
            removeOptionRow(target, idx) {
                if (target.length > 2) {
                    target.splice(idx, 1);
                }
            }
        }"
    >
        @if(session('success'))
            <div class="rounded-2xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60 px-4 py-3 text-sm text-emerald-800 dark:text-emerald-200 flex items-center gap-2.5">
                <svg class="w-5 h-5 shrink-0 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if($errors->any())
            <div class="rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800/60 px-4 py-3 text-xs text-rose-800 dark:text-rose-200">
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- 2-Tier Header & Category Switcher --}}
        <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
            <div class="px-5 py-5 sm:px-6 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60 mb-1.5">
                        Instrumen Dinamis
                    </span>
                    <h1 class="text-base sm:text-xl font-bold text-slate-800 dark:text-slate-100 tracking-tight">Kelola Survei Kepuasan</h1>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                        Atur bagian, pernyataan/pertanyaan, dan bobot poin skala penilaian untuk setiap kategori survei.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                    <form action="{{ route('tracer-study.manage-surveys.toggle-reminder') }}" method="POST" class="inline">
                        @csrf
                        <button type="submit"
                                class="h-10 px-4 rounded-xl border text-xs font-semibold inline-flex items-center gap-2 cursor-pointer {{ $reminderEnabled ? 'bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60' : 'bg-slate-100 hover:bg-slate-200 text-slate-700 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700' }}">
                            <span class="w-2 h-2 rounded-full {{ $reminderEnabled ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                            <span>Himbauan Dosen: {{ $reminderEnabled ? 'Aktif' : 'Nonaktif' }}</span>
                        </button>
                    </form>
                    <form action="{{ route('tracer-study.manage-surveys.toggle-mahasiswa-reminder') }}" method="POST" class="inline">
                        @csrf
                        <button type="submit"
                                class="h-10 px-4 rounded-xl border text-xs font-semibold inline-flex items-center gap-2 cursor-pointer {{ $mahasiswaReminderEnabled ? 'bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60' : 'bg-slate-100 hover:bg-slate-200 text-slate-700 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700' }}">
                            <span class="w-2 h-2 rounded-full {{ $mahasiswaReminderEnabled ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                            <span>Himbauan Mahasiswa: {{ $mahasiswaReminderEnabled ? 'Aktif' : 'Nonaktif' }}</span>
                        </button>
                    </form>
                    <button type="button" @click="bulkScaleModalOpen = true"
                            class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-1.5 cursor-pointer">
                        <svg class="w-4 h-4 text-indigo-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/></svg>
                        <span>Atur Poin Skala Massal</span>
                    </button>
                    <button type="button" @click="addModalOpen = true"
                            class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm inline-flex items-center gap-1.5 cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                        <span>Tambah Pertanyaan</span>
                    </button>
                </div>
            </div>

            <div class="px-5 py-3.5 sm:px-6 border-t border-slate-100 dark:border-slate-800 bg-slate-50/60 dark:bg-slate-800/40 flex flex-wrap items-center gap-2">
                @foreach($categories as $catKey => $meta)
                    @php $isActiveCat = $selectedCategory === $catKey; @endphp
                    <a href="{{ route('tracer-study.manage-surveys.index', ['category' => $catKey]) }}"
                       class="h-9 px-3.5 rounded-xl text-xs font-semibold inline-flex items-center gap-2 transition-colors {{ $isActiveCat ? 'bg-orange-600 text-white shadow-sm' : 'bg-white hover:bg-slate-100 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700' }}">
                        <span>{{ $meta['number'] }}. {{ $meta['target_label'] }}</span>
                        <span class="px-1.5 py-0.5 rounded-md text-[10px] font-bold {{ $isActiveCat ? 'bg-white/20 text-white' : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300' }}">
                            {{ $categoryCounts[$catKey] ?? 0 }}
                        </span>
                    </a>
                @endforeach
            </div>
        </section>

        {{-- Questions Grouped by Section --}}
        @forelse($sections as $sectionTitle => $items)
            <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between gap-3">
                    <h2 class="text-xs sm:text-sm font-bold text-slate-800 dark:text-slate-100">{{ $sectionTitle }}</h2>
                    <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">{{ $items->count() }} butir</span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="bg-slate-50/80 dark:bg-slate-800/60 border-b border-slate-200 dark:border-slate-800 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                <th class="px-4 py-3 w-14 text-center">Urut</th>
                                <th class="px-4 py-3">Pernyataan / Pertanyaan</th>
                                <th class="px-4 py-3">Opsi &amp; Poin Penilaian</th>
                                <th class="px-4 py-3 text-center">Status</th>
                                <th class="px-5 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @foreach($items as $item)
                                <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-800/40">
                                    <td class="px-4 py-3.5 text-center font-bold text-slate-600 dark:text-slate-300">{{ $item->sort_order }}</td>
                                    <td class="px-4 py-3.5 font-medium text-slate-800 dark:text-slate-100 leading-relaxed">{{ $item->question_text }}</td>
                                    <td class="px-4 py-3.5">
                                        <div class="flex flex-wrap gap-1">
                                            @foreach($item->effectiveScaleOptions() as $opt)
                                                <span class="px-2 py-0.5 rounded-md bg-slate-100 dark:bg-slate-800 text-[11px] text-slate-700 dark:text-slate-300 border border-slate-200/80 dark:border-slate-700">
                                                    {{ $opt['score'] }}: {{ $opt['label'] }}
                                                </span>
                                            @endforeach
                                        </div>
                                    </td>
                                    <td class="px-4 py-3.5 text-center">
                                        @if($item->is_active)
                                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60">Aktif</span>
                                        @else
                                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-600 border border-slate-200 dark:bg-slate-800 dark:text-slate-400 dark:border-slate-700">Nonaktif</span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-1.5">
                                            <button type="button" @click='openEdit(@json($item))' class="h-8 px-3 rounded-lg bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 font-semibold cursor-pointer">
                                                Edit
                                            </button>
                                            <form action="{{ route('tracer-study.manage-surveys.toggle', $item) }}" method="POST" class="inline">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="h-8 px-3 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60 font-semibold cursor-pointer">
                                                    {{ $item->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                                </button>
                                            </form>
                                            <form action="{{ route('tracer-study.manage-surveys.destroy', $item) }}" method="POST" class="inline" onsubmit="return confirm('Hapus pertanyaan ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="h-8 px-3 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60 font-semibold cursor-pointer">
                                                    Hapus
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @empty
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-8 text-center text-xs text-slate-500 dark:text-slate-400">
                Belum ada pertanyaan pada kategori ini. Klik <strong>Tambah Pertanyaan</strong> untuk membuat butir baru.
            </div>
        @endforelse

        {{-- Modal Tambah Pertanyaan --}}
        <div x-show="addModalOpen" x-cloak class="fixed inset-0 !mt-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm">
            <div @click.away="addModalOpen = false" class="w-full max-w-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-xl overflow-hidden max-h-[90vh] flex flex-col">
                <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between">
                    <h3 class="text-base font-bold text-slate-800 dark:text-slate-100">Tambah Pertanyaan Survei</h3>
                    <button type="button" @click="addModalOpen = false" class="text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 cursor-pointer">&times;</button>
                </div>
                <form action="{{ route('tracer-study.manage-surveys.store') }}" method="POST" class="p-6 overflow-y-auto space-y-4">
                    @csrf
                    <input type="hidden" name="category" value="{{ $selectedCategory }}">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Bagian / Kelompok Aspek *</label>
                        <input type="text" name="section_title" list="section-suggestions" required value="{{ $existingSectionTitles[0] ?? 'KUALITAS LAYANAN MANAJEMEN FAKULTAS' }}" class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-800 dark:text-slate-100">
                        <datalist id="section-suggestions">
                            @foreach($existingSectionTitles as $st)
                                <option value="{{ $st }}"></option>
                            @endforeach
                        </datalist>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Pernyataan / Pertanyaan *</label>
                        <textarea name="question_text" rows="3" required class="w-full p-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-800 dark:text-slate-100"></textarea>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Nomor Urut</label>
                        <input type="number" name="sort_order" value="{{ $questions->count() + 1 }}" min="0" class="w-32 h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-800 dark:text-slate-100">
                    </div>

                    <div class="space-y-2">
                        <div class="flex items-center justify-between">
                            <label class="text-xs font-semibold text-slate-700 dark:text-slate-300">Poin &amp; Label Skala Penilaian</label>
                            <button type="button" @click="addOptionRow(addScaleRows)" class="text-xs font-semibold text-orange-600 hover:underline cursor-pointer">+ Tambah Poin</button>
                        </div>
                        <template x-for="(row, idx) in addScaleRows" :key="idx">
                            <div class="flex items-center gap-2">
                                <input type="number" name="scale_scores[]" x-model="row.score" min="1" max="10" required class="w-20 h-9 px-2.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-800 dark:text-slate-100">
                                <input type="text" name="scale_labels[]" x-model="row.label" placeholder="Label penilaian" required class="flex-1 h-9 px-3 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-800 dark:text-slate-100">
                                <button type="button" @click="removeOptionRow(addScaleRows, idx)" x-show="addScaleRows.length > 2" class="h-9 px-2.5 rounded-lg text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-950/40 text-xs font-bold cursor-pointer">&times;</button>
                            </div>
                        </template>
                    </div>

                    <div class="pt-3 border-t border-slate-100 dark:border-slate-800 flex justify-end gap-2">
                        <button type="button" @click="addModalOpen = false" class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold cursor-pointer">Batal</button>
                        <button type="submit" class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold cursor-pointer">Simpan Pertanyaan</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Modal Edit Pertanyaan --}}
        <div x-show="editModalOpen" x-cloak class="fixed inset-0 !mt-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm">
            <div @click.away="editModalOpen = false" class="w-full max-w-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-xl overflow-hidden max-h-[90vh] flex flex-col">
                <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between">
                    <h3 class="text-base font-bold text-slate-800 dark:text-slate-100">Edit Pertanyaan &amp; Poin</h3>
                    <button type="button" @click="editModalOpen = false" class="text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 cursor-pointer">&times;</button>
                </div>
                <form :action="editAction" method="POST" class="p-6 overflow-y-auto space-y-4">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Bagian / Kelompok Aspek *</label>
                        <input type="text" name="section_title" x-model="editForm.section_title" required class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-800 dark:text-slate-100">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Pernyataan / Pertanyaan *</label>
                        <textarea name="question_text" x-model="editForm.question_text" rows="3" required class="w-full p-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-800 dark:text-slate-100"></textarea>
                    </div>
                    <div class="flex items-center gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Urutan</label>
                            <input type="number" name="sort_order" x-model="editForm.sort_order" min="0" class="w-28 h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-800 dark:text-slate-100">
                        </div>
                        <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700 dark:text-slate-300 mt-5 cursor-pointer">
                            <input type="checkbox" name="is_active" value="1" x-model="editForm.is_active" class="rounded border-slate-300 text-orange-600 focus:ring-orange-500">
                            <span>Pertanyaan Aktif</span>
                        </label>
                    </div>

                    <div class="space-y-2">
                        <div class="flex items-center justify-between">
                            <label class="text-xs font-semibold text-slate-700 dark:text-slate-300">Poin &amp; Label Skala Penilaian</label>
                            <button type="button" @click="addOptionRow(editForm.scale_options)" class="text-xs font-semibold text-orange-600 hover:underline cursor-pointer">+ Tambah Poin</button>
                        </div>
                        <template x-for="(row, idx) in editForm.scale_options" :key="idx">
                            <div class="flex items-center gap-2">
                                <input type="number" name="scale_scores[]" x-model="row.score" min="1" max="10" required class="w-20 h-9 px-2.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-800 dark:text-slate-100">
                                <input type="text" name="scale_labels[]" x-model="row.label" required class="flex-1 h-9 px-3 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-800 dark:text-slate-100">
                                <button type="button" @click="removeOptionRow(editForm.scale_options, idx)" x-show="editForm.scale_options.length > 2" class="h-9 px-2.5 rounded-lg text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-950/40 text-xs font-bold cursor-pointer">&times;</button>
                            </div>
                        </template>
                    </div>

                    <div class="pt-3 border-t border-slate-100 dark:border-slate-800 flex justify-end gap-2">
                        <button type="button" @click="editModalOpen = false" class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold cursor-pointer">Batal</button>
                        <button type="submit" class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold cursor-pointer">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Modal Atur Poin Skala Massal --}}
        <div x-show="bulkScaleModalOpen" x-cloak class="fixed inset-0 !mt-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm">
            <div @click.away="bulkScaleModalOpen = false" class="w-full max-w-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-xl overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between">
                    <h3 class="text-base font-bold text-slate-800 dark:text-slate-100">Atur Poin Skala Massal ({{ $categories[$selectedCategory]['target_label'] }})</h3>
                    <button type="button" @click="bulkScaleModalOpen = false" class="text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 cursor-pointer">&times;</button>
                </div>
                <form action="{{ route('tracer-study.manage-surveys.bulk-scale') }}" method="POST" class="p-6 space-y-4">
                    @csrf
                    <input type="hidden" name="category" value="{{ $selectedCategory }}">
                    <p class="text-xs text-slate-500 dark:text-slate-400">Mengubah bobot poin &amp; label opsi ini akan diterapkan ke seluruh pertanyaan pada kategori <strong>{{ $categories[$selectedCategory]['target_label'] }}</strong>.</p>
                    <div class="space-y-2">
                        <div class="flex items-center justify-between">
                            <label class="text-xs font-semibold text-slate-700 dark:text-slate-300">Daftar Poin &amp; Label</label>
                            <button type="button" @click="addOptionRow(bulkScaleRows)" class="text-xs font-semibold text-orange-600 hover:underline cursor-pointer">+ Tambah Poin</button>
                        </div>
                        <template x-for="(row, idx) in bulkScaleRows" :key="idx">
                            <div class="flex items-center gap-2">
                                <input type="number" name="scale_scores[]" x-model="row.score" min="1" max="10" required class="w-20 h-9 px-2.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-800 dark:text-slate-100">
                                <input type="text" name="scale_labels[]" x-model="row.label" required class="flex-1 h-9 px-3 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-800 dark:text-slate-100">
                                <button type="button" @click="removeOptionRow(bulkScaleRows, idx)" x-show="bulkScaleRows.length > 2" class="h-9 px-2.5 rounded-lg text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-950/40 text-xs font-bold cursor-pointer">&times;</button>
                            </div>
                        </template>
                    </div>
                    <div class="pt-3 border-t border-slate-100 dark:border-slate-800 flex justify-end gap-2">
                        <button type="button" @click="bulkScaleModalOpen = false" class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold cursor-pointer">Batal</button>
                        <button type="submit" class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold cursor-pointer">Terapkan ke Semua</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
