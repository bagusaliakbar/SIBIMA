<x-app-layout>
    <x-slot name="header">
        <div class="w-full flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <x-breadcrumb :items="[
                    ['label' => 'Portal Modul', 'route' => route('portal.index')],
                    ['label' => 'Bimbingan Capstone Project', 'route' => route('capstone.index')],
                    ['label' => $isManager ? ($isLegacyDefault ? 'Input Data Lama' : 'Tambah Tim') : 'Ajukan Proyek Tim', 'route' => null],
                ]" />
                <h1 class="text-xl sm:text-2xl font-bold text-slate-800 dark:text-slate-100 tracking-tight mt-1">
                    {{ $isManager ? ($isLegacyDefault ? 'Input Data Lama Capstone Project (Semester > 6)' : 'Tambah Tim Capstone Project') : 'Ajukan Tim Capstone Project' }}
                </h1>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                    @if($isManager)
                        Seluruh mahasiswa yang dimasukkan ke tim ini (termasuk Semester &gt; 6) otomatis mendapatkan akses ke modul Capstone Project.
                    @else
                        Anda tercatat sebagai Ketua Tim. Pilih hingga 3 rekan satu tim sesama mahasiswa Semester 6.
                    @endif
                </p>
            </div>
            <a href="{{ route('capstone.index') }}"
               class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-2 shrink-0">
                <span>&larr; Kembali</span>
            </a>
        </div>
    </x-slot>

    @php
        $oldMemberIds = collect(old('member_ids', []))->map(fn ($id) => (int) $id)->values()->all();
    @endphp

    <div class="max-w-4xl mx-auto pb-12"
         x-data="{
            students: @js($studentOptions),
            search: '',
            selectedIds: @js($oldMemberIds),
            leaderId: @js(old('leader_id') ? (int) old('leader_id') : null),
            isManager: @json($isManager),
            maxSelect: @json($isManager ? 10 : 3),
            get filteredStudents() {
                const q = this.search.trim().toLowerCase();
                if (!q) return this.students.slice(0, 30);
                return this.students.filter(s =>
                    (s.name + ' ' + s.identifier + ' ' + (s.semester ? 'sem ' + s.semester : '')).toLowerCase().includes(q)
                ).slice(0, 30);
            },
            isSelected(id) {
                return this.selectedIds.includes(id);
            },
            toggle(id) {
                if (this.isSelected(id)) {
                    this.selectedIds = this.selectedIds.filter(i => i !== id);
                    if (this.leaderId === id) {
                        this.leaderId = this.selectedIds.length ? this.selectedIds[0] : null;
                    }
                } else {
                    if (this.selectedIds.length >= this.maxSelect) return;
                    this.selectedIds.push(id);
                    if (!this.leaderId && this.isManager) this.leaderId = id;
                }
            },
            findStudent(id) {
                return this.students.find(s => s.id === id);
            }
         }">
        @if($errors->any())
            <div class="mb-5 p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800/60 text-xs text-rose-800 dark:text-rose-200 space-y-1">
                @foreach($errors->all() as $err)
                    <p>&bull; {{ $err }}</p>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('capstone.projects.store') }}" class="space-y-6">
            @csrf

            {{-- Identitas Proyek --}}
            <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 sm:p-6 shadow-sm space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 dark:border-slate-800 pb-3">
                    <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100">Informasi Tim &amp; Proyek</h2>
                    @if($isManager)
                        <label class="inline-flex items-center gap-2 text-xs font-semibold text-teal-700 dark:text-teal-300 bg-teal-50 dark:bg-teal-950/40 border border-teal-200 dark:border-teal-800/60 px-3 py-1.5 rounded-lg cursor-pointer">
                            <input type="checkbox" name="is_legacy" value="1" @checked(old('is_legacy', $isLegacyDefault)) class="rounded border-teal-400 text-teal-600 focus:ring-teal-500">
                            <span>Tandai sebagai Data Lama (Sem &gt; 6)</span>
                        </label>
                    @endif
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1.5">Nama Tim <span class="text-rose-600">*</span></label>
                        <input type="text" name="team_name" value="{{ old('team_name') }}" required placeholder="Mis. Tim Inovasi A"
                               class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3.5">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1.5">Periode Akademik</label>
                        <select name="academic_period_id" class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3">
                            <option value="">-- Otomatis Periode Aktif --</option>
                            @foreach($periods as $p)
                                <option value="{{ $p->id }}" @selected((string) old('academic_period_id', $isLegacyDefault ? '' : ($activePeriod?->id ?? '')) === (string) $p->id)>{{ $p->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1.5">Judul Proyek Capstone <span class="text-rose-600">*</span></label>
                        <input type="text" name="title" value="{{ old('title') }}" required placeholder="Judul lengkap sistem / produk yang dikembangkan"
                               class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3.5">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1.5">Kategori / Bidang</label>
                        <select name="category" class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3">
                            <option value="">-- Pilih Kategori --</option>
                            @foreach(\App\Models\CapstoneProject::CATEGORIES as $cat)
                                <option value="{{ $cat }}" @selected(old('category') === $cat)>{{ $cat }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1.5">Mitra / Objek Studi (Opsional)</label>
                        <input type="text" name="partner_name" value="{{ old('partner_name') }}" placeholder="Nama instansi, UMKM, atau laboratorium"
                               class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3.5">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1.5">Deskripsi Singkat &amp; Ruang Lingkup</label>
                        <textarea name="description" rows="3" placeholder="Jelaskan masalah, solusi, dan target luaran proyek..."
                                  class="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 p-3.5">{{ old('description') }}</textarea>
                    </div>
                </div>
            </section>

            {{-- Anggota Tim --}}
            <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 sm:p-6 shadow-sm space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 pb-3">
                    <div>
                        <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100">Anggota Tim</h2>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">
                            {{ $isManager ? 'Pilih 1 atau lebih mahasiswa (termasuk Semester > 6 untuk data lama).' : 'Anda otomatis sebagai Ketua Tim. Tambahkan 0–3 rekan sesama Semester 6.' }}
                        </p>
                    </div>
                    <span class="px-2.5 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 text-[11px] font-bold text-slate-700 dark:text-slate-200 tabular-nums"
                          x-text="selectedIds.length + ' dipilih'"></span>
                </div>

                @if(! $isManager)
                    <div class="p-3 rounded-xl bg-orange-50/70 dark:bg-orange-950/30 border border-orange-200/70 dark:border-orange-800/60 flex items-center gap-2.5 text-xs">
                        <span class="px-2 py-0.5 rounded-md bg-orange-600 text-white text-[10px] font-bold">Ketua</span>
                        <span class="font-bold text-slate-800 dark:text-slate-100">{{ $user->name }}</span>
                        <span class="font-mono text-slate-500 dark:text-slate-400">{{ $user->identifier }}</span>
                    </div>
                @endif

                {{-- Selected chips --}}
                <div x-show="selectedIds.length > 0" class="flex flex-wrap gap-2">
                    <template x-for="id in selectedIds" :key="id">
                        <div class="inline-flex items-center gap-2 pl-3 pr-2 py-1.5 rounded-xl bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs">
                            <input type="hidden" name="member_ids[]" :value="id">
                            <span class="font-semibold text-slate-800 dark:text-slate-100" x-text="findStudent(id)?.name || ('ID ' + id)"></span>
                            <template x-if="isManager">
                                <button type="button" @click="leaderId = id"
                                        :class="leaderId === id ? 'bg-orange-600 text-white' : 'bg-white dark:bg-slate-700 text-slate-600 dark:text-slate-300'"
                                        class="px-1.5 py-0.5 rounded text-[10px] font-bold cursor-pointer">
                                    Ketua
                                </button>
                            </template>
                            <button type="button" @click="toggle(id)" aria-label="Hapus anggota" class="text-slate-400 hover:text-rose-600 cursor-pointer">&times;</button>
                        </div>
                    </template>
                </div>
                <template x-if="isManager && leaderId">
                    <input type="hidden" name="leader_id" :value="leaderId">
                </template>

                {{-- Searchable list --}}
                <div class="space-y-2">
                    <input type="search" x-model="search" placeholder="Cari nama atau NIM mahasiswa..."
                           class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3.5">
                    <div class="max-h-56 overflow-y-auto rounded-xl border border-slate-200 dark:border-slate-700 divide-y divide-slate-100 dark:divide-slate-800">
                        <template x-for="s in filteredStudents" :key="s.id">
                            <button type="button" @click="toggle(s.id)"
                                    class="w-full px-3.5 py-2.5 text-left flex items-center justify-between gap-3 text-xs hover:bg-slate-50 dark:hover:bg-slate-800/60 transition-colors cursor-pointer">
                                <div class="min-w-0">
                                    <p class="font-semibold text-slate-800 dark:text-slate-100 truncate" x-text="s.name"></p>
                                    <p class="text-[11px] text-slate-500 dark:text-slate-400 font-mono" x-text="s.identifier + (s.semester ? ' · Semester ' + s.semester : '')"></p>
                                </div>
                                <span :class="isSelected(s.id) ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300' : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300'"
                                      class="px-2.5 py-1 rounded-lg text-[10px] font-bold shrink-0"
                                      x-text="isSelected(s.id) ? 'Terpilih' : 'Pilih'"></span>
                            </button>
                        </template>
                        <div x-show="filteredStudents.length === 0" class="p-4 text-center text-xs text-slate-500 dark:text-slate-400">
                            Mahasiswa tidak ditemukan.
                        </div>
                    </div>
                </div>
            </section>

            {{-- Pengaturan Kaprodi (Pembimbing, Status, Nilai) --}}
            @if($isManager)
                <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 sm:p-6 shadow-sm space-y-4">
                    <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100 border-b border-slate-100 dark:border-slate-800 pb-3">Pembimbing, Status &amp; Nilai (Opsional untuk Data Lama)</h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1.5">Dosen Pembimbing</label>
                            <select name="supervisor_id" class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3">
                                <option value="">-- Pilih Dosen Pembimbing --</option>
                                @foreach($supervisors as $sup)
                                    <option value="{{ $sup->id }}" @selected((string) old('supervisor_id') === (string) $sup->id)>{{ $sup->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1.5">Status Proyek</label>
                            <select name="status" class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3">
                                @foreach(\App\Models\CapstoneProject::STATUSES as $k => $lbl)
                                    <option value="{{ $k }}" @selected(old('status', $isLegacyDefault ? 'completed' : 'active') === $k)>{{ $lbl }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1.5">Nilai Akhir Tim (0–100, Opsional)</label>
                            <input type="number" name="final_score" value="{{ old('final_score') }}" step="0.01" min="0" max="100" placeholder="Mis. 86.5"
                                   class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3.5 tabular-nums">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1.5">Tanggal Presentasi / Demo</label>
                            <input type="date" name="presentation_date" value="{{ old('presentation_date') }}"
                                   class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3.5">
                        </div>
                    </div>
                </section>
            @endif

            {{-- Tautan Luaran --}}
            <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 sm:p-6 shadow-sm space-y-4">
                <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100 border-b border-slate-100 dark:border-slate-800 pb-3">Tautan Berkas &amp; Luaran (Opsional)</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1.5">Link Proposal</label>
                        <input type="url" name="proposal_url" value="{{ old('proposal_url') }}" placeholder="https://drive.google.com/..."
                               class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3.5">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1.5">Link Repository / Source Code</label>
                        <input type="url" name="repo_url" value="{{ old('repo_url') }}" placeholder="https://github.com/..."
                               class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3.5">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1.5">Link Prototype / Demo</label>
                        <input type="url" name="prototype_url" value="{{ old('prototype_url') }}" placeholder="https://..."
                               class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3.5">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1.5">Link Laporan Akhir</label>
                        <input type="url" name="final_report_url" value="{{ old('final_report_url') }}" placeholder="https://drive.google.com/..."
                               class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3.5">
                    </div>
                </div>
            </section>

            <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-3">
                <a href="{{ route('capstone.index') }}"
                   class="h-11 px-5 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center justify-center">
                    Batal
                </a>
                <button type="submit"
                        class="h-11 px-6 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm inline-flex items-center justify-center gap-2 cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
                    <span>{{ $isManager ? 'Simpan Data Capstone' : 'Kirim Pengajuan Tim' }}</span>
                </button>
            </div>
        </form>
    </div>
</x-app-layout>
