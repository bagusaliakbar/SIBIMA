@php
    $roleBadgeClasses = [
        \App\Models\CapstoneStudentPlot::SLOT_PROJECT_MANAGER => 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60',
        \App\Models\CapstoneStudentPlot::SLOT_ANALYST => 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60',
        \App\Models\CapstoneStudentPlot::SLOT_PROGRAMMER => 'bg-blue-50 text-blue-800 border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60',
        \App\Models\CapstoneStudentPlot::SLOT_UIUX => 'bg-rose-50 text-rose-800 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60',
        \App\Models\CapstoneStudentPlot::SLOT_ADDITIONAL => 'bg-slate-100 text-slate-700 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700',
    ];
    $groupNumbers = $groups->keys()->all();
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="w-full flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <x-breadcrumb :items="[
                    ['label' => 'Portal Modul', 'route' => route('portal.index')],
                    ['label' => 'Bimbingan Capstone Project', 'route' => $isMahasiswa ? route('capstone.role-interest.index') : route('capstone.index')],
                    ['label' => 'Kelompok Capstone', 'route' => null],
                ]" />
                <h1 class="text-xl sm:text-2xl font-bold text-slate-800 dark:text-slate-100 tracking-tight">
                    Kelompok Capstone
                </h1>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                    @if($isMahasiswa)
                        Informasi kelompok Capstone Project dan anggota tim Anda yang telah diplot oleh Kaprodi.
                    @else
                        Daftar pembagian kelompok Capstone Project beserta peran masing-masing anggota yang telah diplot oleh Kaprodi.
                    @endif
                </p>
            </div>
        </div>
    </x-slot>

    <div x-data="capstoneGroupsPage()" class="w-full pb-12 space-y-6">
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

        {{-- Highlight Card for Mahasiswa (Hanya menampilkan kelompok sendiri) --}}
        @if($isMahasiswa)
            @if($periods->isNotEmpty())
                <form method="GET" action="{{ route('capstone.groups.index') }}" class="flex flex-wrap items-center justify-between gap-3 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl px-4 py-3 shadow-sm">
                    <div class="flex items-center gap-2">
                        <label for="student_group_period_id" class="text-xs font-semibold text-slate-600 dark:text-slate-300">Periode Akademik:</label>
                        <select
                            id="student_group_period_id"
                            name="period_id"
                            onchange="this.form.submit()"
                            class="h-10 min-w-[200px] pl-3.5 pr-9 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-200 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20"
                        >
                            @foreach($periods as $p)
                                <option value="{{ $p->id }}" @selected((int) $selectedPeriodId === (int) $p->id)>
                                    {{ $p->name }}{{ $p->is_active ? ' (Aktif)' : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </form>
            @endif

            @if($myPlot)
                <section class="bg-white dark:bg-slate-900 border border-orange-200 dark:border-orange-800/60 rounded-2xl shadow-sm overflow-hidden">
                    <div class="px-5 py-4 bg-orange-50/70 dark:bg-orange-950/30 border-b border-orange-200/70 dark:border-orange-800/50 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <span class="w-10 h-10 rounded-xl bg-orange-600 text-white flex items-center justify-center shrink-0 shadow-sm">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                            </span>
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <h2 class="text-base font-bold text-slate-800 dark:text-slate-100">
                                        Kelompok Anda — Kelompok {{ $myPlot->group_number }}
                                    </h2>
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold border {{ $roleBadgeClasses[$myPlot->role_slot] ?? $roleBadgeClasses['additional'] }}">
                                        Peran Anda: {{ $myPlot->role_slot_label }}
                                    </span>
                                </div>
                                <p class="text-xs text-slate-600 dark:text-slate-300 mt-0.5">
                                    Periode {{ $selectedPeriod?->name ?? '-' }} &middot; {{ $myGroupPlots->count() }} anggota terdaftar.
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="p-4 sm:p-5 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
                        @foreach($myGroupPlots as $memberPlot)
                            @php
                                $isSelf = (int) $memberPlot->student_id === (int) $user->id;
                                $interest = $interestsByStudent->get($memberPlot->student_id);
                                $rawPhone = $interest?->whatsapp ?: $memberPlot->student?->phone_number;
                                $waNumber = $rawPhone ? \App\Helpers\PhoneHelper::formatForWhatsApp($rawPhone) : null;
                            @endphp
                            <div class="p-3.5 rounded-xl border {{ $isSelf ? 'border-orange-300 dark:border-orange-700 bg-orange-50/40 dark:bg-orange-950/20' : 'border-slate-200 dark:border-slate-800 bg-slate-50/60 dark:bg-slate-800/40' }} flex items-start justify-between gap-2.5">
                                <div class="min-w-0">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-semibold border {{ $roleBadgeClasses[$memberPlot->role_slot] ?? $roleBadgeClasses['additional'] }}">
                                        {{ $memberPlot->role_slot_label }}
                                    </span>
                                    <p class="text-xs font-bold text-slate-800 dark:text-slate-100 mt-1.5 break-words">
                                        {{ $memberPlot->student?->name ?? '-' }}
                                        @if($isSelf)
                                            <span class="text-[10px] font-semibold text-orange-600 dark:text-orange-400">(Anda)</span>
                                        @endif
                                    </p>
                                    <p class="text-[11px] font-mono text-slate-500 dark:text-slate-400">
                                        {{ $memberPlot->student?->identifier ?? '-' }}
                                    </p>
                                </div>

                                @if($waNumber && ! $isSelf)
                                    <a
                                        href="https://wa.me/{{ $waNumber }}"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        title="Hubungi via WhatsApp ({{ $rawPhone }})"
                                        aria-label="Hubungi {{ $memberPlot->student?->name ?? 'anggota' }} via WhatsApp"
                                        class="w-8 h-8 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 dark:bg-emerald-950/40 dark:hover:bg-emerald-900/50 dark:text-emerald-300 dark:border-emerald-800/60 flex items-center justify-center shrink-0 transition-colors"
                                    >
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" /></svg>
                                    </a>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </section>

                {{-- Project & Environment Tech Stack Card (Opsi A: Khusus Project Manager) --}}
                <section
                    x-data="capstoneTechForm()"
                    class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden"
                >
                    <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div>
                            <h2 class="text-base font-bold text-slate-800 dark:text-slate-100">Project &amp; Environment Tech Stack Tim</h2>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                                @if($canEditGroupProject)
                                    Sebagai <strong>{{ $pmPlot ? 'Project Manager' : 'anggota kelompok' }}</strong>, lengkapi judul project dan tech stack yang akan digunakan tim Anda.
                                @elseif($myGroupProject && ! in_array($myGroupProject->status, [\App\Models\CapstoneProject::STATUS_PENDING, \App\Models\CapstoneProject::STATUS_REVISION], true))
                                    Data project telah disetujui dan terkunci untuk menjaga konsistensi bimbingan.
                                @else
                                    Pengisian dan perubahan data project dilakukan oleh Project Manager kelompok.
                                @endif
                            </p>
                        </div>

                        @if($myGroupProject)
                            @php $projBadge = $myGroupProject->status_badge; @endphp
                            <x-status-badge :type="$projBadge['type']" :label="$projBadge['label']" />
                        @endif
                    </div>

                    @if($myGroupProject && $myGroupProject->status === \App\Models\CapstoneProject::STATUS_REVISION && $myGroupProject->review_notes)
                        <div class="mx-5 mt-5 p-3.5 rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800/60 text-xs text-amber-900 dark:text-amber-200 space-y-1">
                            <p class="font-bold">Catatan Revisi dari Kaprodi / Dosen:</p>
                            <p class="leading-relaxed">{{ $myGroupProject->review_notes }}</p>
                        </div>
                    @endif

                    @if($myGroupProject && ! $myGroupProject->is_legacy && $plottedLecturers->isNotEmpty())
                        @php
                            $myProjValidations = $myGroupProject->validations->keyBy('validator_id');
                            $myProjPlottedIds = $plottedLecturers->pluck('dosen_id')->all();
                            $myProjApprovedCount = $myGroupProject->validations
                                ->whereIn('validator_id', $myProjPlottedIds)
                                ->where('decision', \App\Models\CapstoneProjectValidation::DECISION_APPROVED)
                                ->count();
                            $myProjTotalPlotted = count($myProjPlottedIds);
                        @endphp
                        <div class="mx-5 mt-5 p-4 rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-200 dark:border-slate-700/80 space-y-2.5">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <p class="text-xs font-bold text-slate-800 dark:text-slate-100">Progress Validasi Dosen Capstone</p>
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold tabular-nums border {{ $myProjApprovedCount >= $myProjTotalPlotted ? 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60' : 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60' }}">
                                    {{ $myProjApprovedCount }}/{{ $myProjTotalPlotted }} Dosen
                                </span>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2">
                                @foreach($plottedLecturers as $pl)
                                    @php
                                        $v = $myProjValidations->get($pl->dosen_id);
                                        $vBadge = match ($v?->decision) {
                                            'approved' => ['label' => 'Disetujui', 'cls' => 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60'],
                                            'revision' => ['label' => 'Revisi', 'cls' => 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60'],
                                            'rejected' => ['label' => 'Ditolak', 'cls' => 'bg-rose-50 text-rose-800 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60'],
                                            default => ['label' => 'Menunggu', 'cls' => 'bg-slate-100 text-slate-600 border-slate-200 dark:bg-slate-800 dark:text-slate-400 dark:border-slate-700'],
                                        };
                                    @endphp
                                    <div class="px-3 py-2 rounded-lg bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-700/80 flex items-center justify-between gap-2">
                                        <span class="text-[11px] font-semibold text-slate-700 dark:text-slate-200 truncate">{{ $pl->dosen?->name ?? '-' }}</span>
                                        <span class="px-2 py-0.5 rounded-md text-[10px] font-semibold border {{ $vBadge['cls'] }} shrink-0">{{ $vBadge['label'] }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @if($canEditGroupProject)
                        <form method="POST" action="{{ route('capstone.groups.project.save') }}" class="p-5 sm:p-6 space-y-5">
                            @csrf
                            <input type="hidden" name="academic_period_id" value="{{ $selectedPeriodId }}" />

                            <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
                                <div class="lg:col-span-8">
                                    <label for="project_title" class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1.5">
                                        Nama / Judul Project <span class="text-rose-600">*</span>
                                    </label>
                                    <input
                                        id="project_title"
                                        type="text"
                                        name="title"
                                        value="{{ old('title', $myGroupProject?->title) }}"
                                        required
                                        maxlength="255"
                                        placeholder="Contoh: Sistem Informasi Monitoring Inventaris Laboratorium Berbasis Web"
                                        class="w-full h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs sm:text-sm text-slate-800 dark:text-slate-100 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20"
                                    />
                                </div>

                                <div class="lg:col-span-4">
                                    <label for="project_category" class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1.5">
                                        Kategori / Platform <span class="text-rose-600">*</span>
                                    </label>
                                    <select
                                        id="project_category"
                                        name="category"
                                        required
                                        class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs sm:text-sm text-slate-800 dark:text-slate-100 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20"
                                    >
                                        <option value="">-- Pilih Kategori --</option>
                                        @foreach($categories as $cat)
                                            <option value="{{ $cat }}" @selected(old('category', $myGroupProject?->category) === $cat)>{{ $cat }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div>
                                <label for="project_description" class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1.5">
                                    Deskripsi Singkat Masalah &amp; Solusi (Opsional)
                                </label>
                                <textarea
                                    id="project_description"
                                    name="description"
                                    rows="3"
                                    maxlength="5000"
                                    placeholder="Jelaskan secara singkat latar belakang masalah dan solusi yang akan dibangun tim..."
                                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs sm:text-sm text-slate-800 dark:text-slate-100 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20"
                                >{{ old('description', $myGroupProject?->description) }}</textarea>
                            </div>

                            {{-- Environment & Tech Stack --}}
                            @php
                                $techFields = [
                                    [
                                        'key' => 'languages',
                                        'input' => 'tech_languages',
                                        'label' => 'Bahasa Pemrograman',
                                        'required' => true,
                                        'placeholder' => 'Contoh: PHP, JavaScript',
                                        'search_placeholder' => 'Cari bahasa...',
                                    ],
                                    [
                                        'key' => 'frameworks',
                                        'input' => 'tech_frameworks',
                                        'label' => 'Framework / Library',
                                        'required' => true,
                                        'placeholder' => 'Contoh: Laravel, Tailwind CSS',
                                        'search_placeholder' => 'Cari framework...',
                                    ],
                                    [
                                        'key' => 'databases',
                                        'input' => 'tech_databases',
                                        'label' => 'Database',
                                        'required' => true,
                                        'placeholder' => 'Contoh: MySQL',
                                        'search_placeholder' => 'Cari database...',
                                    ],
                                    [
                                        'key' => 'tools',
                                        'input' => 'tech_tools',
                                        'label' => 'Tools & Deployment (Opsional)',
                                        'required' => false,
                                        'placeholder' => 'Contoh: GitHub, Figma, Docker',
                                        'search_placeholder' => 'Cari tools...',
                                    ],
                                ];
                            @endphp
                            <div class="p-4 sm:p-5 rounded-2xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-200 dark:border-slate-700/80 space-y-4">
                                <div>
                                    <h3 class="text-xs sm:text-sm font-bold text-slate-800 dark:text-slate-100">Environment &amp; Tech Stack</h3>
                                    <p class="text-[11px] text-slate-500 dark:text-slate-400">Cari atau klik chip preset untuk menambahkan cepat, atau ketik manual dipisahkan koma.</p>
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    @foreach($techFields as $tf)
                                        <div class="flex flex-col">
                                            <label for="{{ $tf['input'] }}" class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1.5">
                                                {{ $tf['label'] }} @if($tf['required'])<span class="text-rose-600">*</span>@endif
                                            </label>
                                            <input
                                                id="{{ $tf['input'] }}"
                                                type="text"
                                                name="{{ $tf['input'] }}"
                                                x-model="{{ $tf['key'] }}"
                                                @if($tf['required']) required @endif
                                                maxlength="255"
                                                placeholder="{{ $tf['placeholder'] }}"
                                                class="w-full h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20"
                                            />

                                            <div class="mt-2 flex items-center gap-2">
                                                <div class="relative flex-1">
                                                    <svg class="w-3.5 h-3.5 text-slate-400 pointer-events-none absolute left-2.5 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
                                                    <input
                                                        type="text"
                                                        x-model="search.{{ $tf['key'] }}"
                                                        placeholder="{{ $tf['search_placeholder'] }}"
                                                        aria-label="{{ $tf['search_placeholder'] }}"
                                                        class="w-full h-8 pl-8 pr-7 rounded-lg border border-slate-200 dark:border-slate-700 bg-white/90 dark:bg-slate-900/90 text-[11px] text-slate-700 dark:text-slate-200 placeholder:text-slate-400 focus:border-orange-500 focus:ring-1 focus:ring-orange-500/20"
                                                    />
                                                    <button
                                                        type="button"
                                                        x-show="search.{{ $tf['key'] }}.length > 0"
                                                        x-cloak
                                                        @click="search.{{ $tf['key'] }} = ''"
                                                        aria-label="Hapus filter"
                                                        class="absolute inset-y-0 right-0 pr-2 flex items-center text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 cursor-pointer"
                                                    >
                                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                                                    </button>
                                                </div>
                                                <button
                                                    type="button"
                                                    x-show="search.{{ $tf['key'] }}.trim().length === 0 && totalPresets('{{ $tf['key'] }}') > 10"
                                                    @click="expanded.{{ $tf['key'] }} = !expanded.{{ $tf['key'] }}"
                                                    class="h-8 px-2.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 hover:bg-slate-50 dark:hover:bg-slate-800 text-[11px] font-semibold text-slate-600 dark:text-slate-300 shrink-0 cursor-pointer transition-colors"
                                                    x-text="expanded.{{ $tf['key'] }} ? 'Ringkas' : '+ Semua (' + totalPresets('{{ $tf['key'] }}') + ')'"
                                                ></button>
                                            </div>

                                            <div
                                                class="mt-2 flex flex-wrap gap-1.5"
                                                :class="(expanded.{{ $tf['key'] }} || search.{{ $tf['key'] }}.trim().length > 0) ? 'max-h-40 overflow-y-auto pr-1' : ''"
                                            >
                                                <template x-for="preset in visiblePresets('{{ $tf['key'] }}')" :key="preset">
                                                    <button
                                                        type="button"
                                                        @click="toggleChip('{{ $tf['key'] }}', preset)"
                                                        :class="hasChip('{{ $tf['key'] }}', preset) ? 'bg-orange-600 text-white border-orange-600' : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 border-slate-200 dark:border-slate-700 hover:border-orange-300 dark:hover:border-orange-700'"
                                                        class="inline-flex items-center gap-1.5 px-2 py-1 rounded-md border text-[11px] font-semibold transition-colors cursor-pointer"
                                                    >
                                                        <template x-if="presetIcon(preset)">
                                                            <span
                                                                class="inline-flex items-center justify-center shrink-0"
                                                                :class="hasChip('{{ $tf['key'] }}', preset) ? 'w-4 h-4 rounded bg-white/95 p-0.5' : 'w-3.5 h-3.5'"
                                                            >
                                                                <img
                                                                    :src="presetIcon(preset).icon"
                                                                    :alt="preset"
                                                                    loading="lazy"
                                                                    decoding="async"
                                                                    onerror="this.parentElement.style.display='none'"
                                                                    class="w-full h-full object-contain"
                                                                    :class="!hasChip('{{ $tf['key'] }}', preset) && presetIcon(preset).invert_dark ? 'dark:invert' : ''"
                                                                />
                                                            </span>
                                                        </template>
                                                        <span x-text="preset"></span>
                                                    </button>
                                                </template>
                                            </div>
                                            <p
                                                x-show="search.{{ $tf['key'] }}.trim().length > 0 && visiblePresets('{{ $tf['key'] }}').length === 0"
                                                x-cloak
                                                class="mt-1.5 text-[11px] text-slate-500 dark:text-slate-400"
                                            >
                                                Tidak ditemukan di preset — Anda tetap bisa mengetik manual di kolom atas.
                                            </p>
                                        </div>
                                    @endforeach
                                </div>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label for="project_repo_url" class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1.5">
                                        Link Repository (GitHub/GitLab, Opsional)
                                    </label>
                                    <input
                                        id="project_repo_url"
                                        type="url"
                                        name="repo_url"
                                        value="{{ old('repo_url', $myGroupProject?->repo_url) }}"
                                        placeholder="https://github.com/..."
                                        class="w-full h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20"
                                    />
                                </div>
                                <div>
                                    <label for="project_prototype_url" class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1.5">
                                        Link Prototype / Figma (Opsional)
                                    </label>
                                    <input
                                        id="project_prototype_url"
                                        type="url"
                                        name="prototype_url"
                                        value="{{ old('prototype_url', $myGroupProject?->prototype_url) }}"
                                        placeholder="https://www.figma.com/..."
                                        class="w-full h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20"
                                    />
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                                <p class="text-[11px] text-slate-500 dark:text-slate-400">
                                    Anggota tim disinkronkan otomatis dari hasil plot Kelompok {{ $myPlot->group_number }}.
                                </p>
                                <button
                                    type="submit"
                                    class="h-10 px-5 rounded-xl bg-orange-600 hover:bg-orange-700 dark:bg-orange-600 dark:hover:bg-orange-500 text-white text-xs sm:text-sm font-semibold shadow-sm inline-flex items-center gap-2 cursor-pointer transition-colors"
                                >
                                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
                                    <span>{{ $myGroupProject ? 'Perbarui Project Tim' : 'Simpan Project Tim' }}</span>
                                </button>
                            </div>
                        </form>
                    @elseif($myGroupProject)
                        <div class="p-5 sm:p-6 space-y-4">
                            <div class="space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    @if($myGroupProject->category)
                                        <span class="px-2 py-0.5 rounded-md text-[10px] font-semibold bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300 border border-slate-200 dark:border-slate-700">{{ $myGroupProject->category }}</span>
                                    @endif
                                    @php
                                        $gpSupervisorLabel = $myGroupProject->supervisor?->name
                                            ?: ($plottedLecturers->isNotEmpty()
                                                ? $plottedLecturers->pluck('dosen.name')->filter()->implode(', ')
                                                : null);
                                    @endphp
                                    @if($gpSupervisorLabel)
                                        <span class="text-[11px] text-slate-500 dark:text-slate-400">Pembimbing: <strong class="text-slate-700 dark:text-slate-200">{{ $gpSupervisorLabel }}</strong></span>
                                    @endif
                                    @if($myGroupProject->reviewer)
                                        <span class="text-[11px] text-slate-500 dark:text-slate-400">&middot; Divalidasi oleh <strong class="text-slate-700 dark:text-slate-200">{{ $myGroupProject->reviewer->name }}</strong></span>
                                    @endif
                                </div>
                                <h3 class="text-base font-bold text-slate-800 dark:text-slate-100 leading-snug">{{ $myGroupProject->title }}</h3>
                                @if($myGroupProject->description)
                                    <p class="text-xs text-slate-600 dark:text-slate-300 leading-relaxed whitespace-pre-line">{{ $myGroupProject->description }}</p>
                                @endif
                            </div>

                            @if($myGroupProject->has_tech_stack)
                                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                                    <div class="p-3 rounded-xl bg-blue-50/60 dark:bg-blue-950/30 border border-blue-200/70 dark:border-blue-800/50">
                                        <p class="text-[10px] font-bold uppercase tracking-wider text-blue-700 dark:text-blue-300">Bahasa</p>
                                        <x-capstone-tech-pills :value="$myGroupProject->tech_languages" />
                                    </div>
                                    <div class="p-3 rounded-xl bg-amber-50/60 dark:bg-amber-950/30 border border-amber-200/70 dark:border-amber-800/50">
                                        <p class="text-[10px] font-bold uppercase tracking-wider text-amber-700 dark:text-amber-300">Framework</p>
                                        <x-capstone-tech-pills :value="$myGroupProject->tech_frameworks" />
                                    </div>
                                    <div class="p-3 rounded-xl bg-emerald-50/60 dark:bg-emerald-950/30 border border-emerald-200/70 dark:border-emerald-800/50">
                                        <p class="text-[10px] font-bold uppercase tracking-wider text-emerald-700 dark:text-emerald-300">Database</p>
                                        <x-capstone-tech-pills :value="$myGroupProject->tech_databases" />
                                    </div>
                                    <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700">
                                        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Tools / Deploy</p>
                                        <x-capstone-tech-pills :value="$myGroupProject->tech_tools" />
                                    </div>
                                </div>
                            @endif

                            @if($myGroupProject->repo_url || $myGroupProject->prototype_url)
                                <div class="flex flex-wrap items-center gap-2.5 pt-1">
                                    @if($myGroupProject->repo_url)
                                        <a href="{{ $myGroupProject->repo_url }}" target="_blank" rel="noopener noreferrer" class="h-9 px-3.5 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center">
                                            Repository
                                        </a>
                                    @endif
                                    @if($myGroupProject->prototype_url)
                                        <a href="{{ $myGroupProject->prototype_url }}" target="_blank" rel="noopener noreferrer" class="h-9 px-3.5 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center">
                                            Prototype / Figma
                                        </a>
                                    @endif
                                </div>
                            @endif
                        </div>
                    @else
                        <div class="p-6 flex items-start gap-3">
                            <span class="w-9 h-9 rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800/60 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                            </span>
                            <div class="space-y-1">
                                <p class="text-xs sm:text-sm font-bold text-slate-800 dark:text-slate-100">Menunggu Input dari Project Manager</p>
                                <p class="text-xs text-slate-600 dark:text-slate-400 leading-relaxed">
                                    Project Manager kelompok Anda
                                    @if($pmPlot?->student)
                                        (<strong>{{ $pmPlot->student->name }}</strong>)
                                    @endif
                                    belum mengisi nama project dan environment tech stack. Silakan berkoordinasi dengan tim Anda.
                                </p>
                            </div>
                        </div>
                    @endif
                </section>
            @else
                <section class="p-4 sm:p-5 rounded-2xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800/60 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div class="flex items-start gap-3">
                        <span class="w-9 h-9 rounded-xl bg-amber-100 dark:bg-amber-900/60 text-amber-700 dark:text-amber-300 flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                        </span>
                        <div>
                            <p class="text-sm font-bold text-amber-900 dark:text-amber-200">Anda Belum Terplot ke Kelompok Capstone</p>
                            <p class="text-xs text-amber-800 dark:text-amber-300 mt-0.5">
                                @if($hasFilledInterest)
                                    Data survei minat peran Anda sudah tercatat. Silakan menunggu Dosen Pembimbing melakukan pembagian kelompok Capstone Project.
                                @else
                                    Anda belum terdaftar pada kelompok mana pun untuk periode ini. Pastikan Anda sudah mengisi formulir Minat Peran Mahasiswa.
                                @endif
                            </p>
                        </div>
                    </div>

                    @if(! $hasFilledInterest)
                        <a
                            href="{{ route('capstone.role-interest.index') }}"
                            class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm inline-flex items-center justify-center gap-1.5 shrink-0 transition-colors"
                        >
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                            <span>Isi Minat Peran</span>
                        </a>
                    @endif
                </section>
            @endif
        @else
        {{-- KPI Cards (Dosen / Kaprodi / Admin) --}}
        <section class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 sm:p-5 shadow-sm flex items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Total Kelompok</p>
                    <p class="text-2xl font-bold text-slate-800 dark:text-slate-100 mt-1 tabular-nums">{{ $stats['total_groups'] }}</p>
                </div>
                <span class="w-10 h-10 rounded-xl bg-slate-50 dark:bg-slate-800/70 border border-slate-200 dark:border-slate-700 text-slate-500 dark:text-slate-400 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" /></svg>
                </span>
            </div>

            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 sm:p-5 shadow-sm flex items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Total Mahasiswa Terplot</p>
                    <p class="text-2xl font-bold text-emerald-600 dark:text-emerald-400 mt-1 tabular-nums">{{ $stats['total_students'] }}</p>
                </div>
                <span class="w-10 h-10 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                </span>
            </div>

            @if($isMahasiswa)
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 sm:p-5 shadow-sm flex items-start justify-between gap-3">
                    <div>
                        <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Kelompok Anda</p>
                        <p class="text-2xl font-bold {{ $stats['my_group_number'] ? 'text-orange-600 dark:text-orange-400' : 'text-slate-400 dark:text-slate-500' }} mt-1 tabular-nums">
                            {{ $stats['my_group_number'] ? 'Kelompok ' . $stats['my_group_number'] : 'Belum Diplot' }}
                        </p>
                    </div>
                    <span class="w-10 h-10 rounded-xl bg-orange-50 dark:bg-orange-950/40 border border-orange-200 dark:border-orange-800/60 text-orange-600 dark:text-orange-400 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z" /></svg>
                    </span>
                </div>
            @else
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 sm:p-5 shadow-sm flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Periode Aktif</p>
                        <p class="text-base sm:text-lg font-bold text-slate-800 dark:text-slate-100 mt-1.5 truncate">
                            {{ $selectedPeriod?->name ?? '-' }}
                        </p>
                    </div>
                    <span class="w-10 h-10 rounded-xl bg-blue-50 dark:bg-blue-950/40 border border-blue-200 dark:border-blue-800/60 text-blue-600 dark:text-blue-400 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
                    </span>
                </div>
            @endif
        </section>

        {{-- 2-Tier Groups List Card --}}
        <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
            {{-- Tier 1 --}}
            <div class="p-4 sm:px-6 sm:py-4 flex flex-col md:flex-row md:items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-bold text-slate-800 dark:text-slate-100">Daftar Kelompok Capstone</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                        Menampilkan {{ $groups->count() }} kelompok yang telah diplot untuk periode {{ $selectedPeriod?->name ?? '-' }}.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <div class="inline-flex p-1 rounded-xl bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700" role="group" aria-label="Pilih tampilan">
                        <button
                            type="button"
                            @click="viewMode = 'cards'"
                            :class="viewMode === 'cards' ? 'bg-white dark:bg-slate-900 text-slate-800 dark:text-slate-100 shadow-xs' : 'text-slate-500 dark:text-slate-400 hover:text-slate-700 dark:hover:text-slate-200'"
                            class="h-8 px-3 rounded-lg text-xs font-semibold inline-flex items-center gap-1.5 transition-colors cursor-pointer"
                        >
                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" /></svg>
                            <span>Kartu</span>
                        </button>
                        <button
                            type="button"
                            @click="viewMode = 'matrix'"
                            :class="viewMode === 'matrix' ? 'bg-white dark:bg-slate-900 text-slate-800 dark:text-slate-100 shadow-xs' : 'text-slate-500 dark:text-slate-400 hover:text-slate-700 dark:hover:text-slate-200'"
                            class="h-8 px-3 rounded-lg text-xs font-semibold inline-flex items-center gap-1.5 transition-colors cursor-pointer"
                        >
                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M3 14h18m-9-4v8m-7 0h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z" /></svg>
                            <span>Matriks</span>
                        </button>
                    </div>

                    @if($isManager)
                        <a
                            href="{{ route('capstone.student-plots.index', array_filter(['period_id' => $selectedPeriodId], fn ($v) => $v !== null)) }}"
                            class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm inline-flex items-center gap-1.5 transition-colors"
                        >
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" /></svg>
                            <span>Kelola Plot</span>
                        </a>
                    @endif
                </div>
            </div>

            {{-- Tier 2 Toolbar --}}
            <form method="GET" action="{{ route('capstone.groups.index') }}" class="px-4 sm:px-6 py-3.5 border-t border-b border-slate-200 dark:border-slate-800 bg-slate-50/60 dark:bg-slate-800/40 flex flex-wrap items-center gap-2.5">
                <div class="relative w-full sm:w-64 lg:w-72">
                    <svg class="w-4 h-4 text-slate-400 pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
                    <input
                        type="text"
                        name="search"
                        value="{{ $search }}"
                        placeholder="Cari kelompok, nama, atau NPM..."
                        class="w-full h-10 pl-10 pr-9 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 placeholder:text-slate-400 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20"
                    />
                    @if($search !== '')
                        <button
                            type="button"
                            onclick="this.previousElementSibling.value=''; this.form.submit();"
                            aria-label="Hapus pencarian"
                            class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 cursor-pointer"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                        </button>
                    @endif
                </div>

                <select
                    name="period_id"
                    onchange="this.form.submit()"
                    class="w-full sm:w-auto min-w-[200px] h-10 pl-3.5 pr-9 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-200 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20"
                >
                    @foreach($periods as $p)
                        <option value="{{ $p->id }}" @selected((int) $selectedPeriodId === (int) $p->id)>
                            {{ $p->name }}{{ $p->is_active ? ' (Aktif)' : '' }}
                        </option>
                    @endforeach
                </select>

                <button type="submit" class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm cursor-pointer">
                    Filter
                </button>

                @if($search !== '')
                    <a href="{{ route('capstone.groups.index', array_filter(['period_id' => $selectedPeriodId], fn ($v) => $v !== null)) }}" class="h-10 px-3.5 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center">
                        Reset
                    </a>
                @endif
            </form>

            @if($groups->isEmpty())
                <div class="px-6 py-14 text-center space-y-2">
                    <span class="w-12 h-12 rounded-2xl bg-slate-100 dark:bg-slate-800 text-slate-400 dark:text-slate-500 inline-flex items-center justify-center mx-auto">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                    </span>
                    <p class="text-sm font-bold text-slate-700 dark:text-slate-200">
                        {{ $search !== '' ? 'Kelompok tidak ditemukan' : 'Belum ada kelompok Capstone yang diplot' }}
                    </p>
                    <p class="text-xs text-slate-500 dark:text-slate-400 max-w-md mx-auto">
                        {{ $search !== '' ? 'Coba ubah kata kunci pencarian atau reset filter untuk melihat seluruh kelompok.' : 'Pembagian kelompok Capstone Project untuk periode ini akan ditampilkan di sini setelah diplot oleh Kaprodi.' }}
                    </p>
                </div>
            @else
                {{-- Cards View --}}
                <div x-show="viewMode === 'cards'" class="p-4 sm:p-6 grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
                    @foreach($groups as $groupNumber => $groupPlots)
                        @php $isMyGroup = $myPlot && (int) $myPlot->group_number === (int) $groupNumber; @endphp
                        <article class="rounded-2xl border {{ $isMyGroup ? 'border-orange-300 dark:border-orange-700 ring-2 ring-orange-500/15' : 'border-slate-200 dark:border-slate-800' }} bg-white dark:bg-slate-900 overflow-hidden flex flex-col">
                            <div class="px-4 py-3 {{ $isMyGroup ? 'bg-orange-50/70 dark:bg-orange-950/30 border-b border-orange-200/70 dark:border-orange-800/50' : 'bg-slate-50/70 dark:bg-slate-800/50 border-b border-slate-100 dark:border-slate-800' }} flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2 min-w-0">
                                    <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100">
                                        Kelompok {{ $groupNumber }}
                                    </h3>
                                    @if($isMyGroup)
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-orange-600 text-white">
                                            Kelompok Anda
                                        </span>
                                    @endif
                                </div>
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-700 tabular-nums shrink-0">
                                    {{ $groupPlots->count() }} anggota
                                </span>
                            </div>

                            <ul class="divide-y divide-slate-100 dark:divide-slate-800 flex-1">
                                @foreach($groupPlots as $plot)
                                    @php
                                        $isSelf = (int) $plot->student_id === (int) $user->id;
                                        $interest = $interestsByStudent->get($plot->student_id);
                                        $rawPhone = $interest?->whatsapp ?: $plot->student?->phone_number;
                                        $waNumber = $rawPhone ? \App\Helpers\PhoneHelper::formatForWhatsApp($rawPhone) : null;
                                    @endphp
                                    <li class="px-4 py-3 flex items-center justify-between gap-3 {{ $isSelf ? 'bg-orange-50/30 dark:bg-orange-950/15' : '' }}">
                                        <div class="min-w-0">
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-semibold border {{ $roleBadgeClasses[$plot->role_slot] ?? $roleBadgeClasses['additional'] }}">
                                                {{ $plot->role_slot_label }}
                                            </span>
                                            <p class="text-xs font-bold text-slate-800 dark:text-slate-100 mt-1 break-words">
                                                {{ $plot->student?->name ?? '-' }}
                                                @if($isSelf)
                                                    <span class="text-[10px] font-semibold text-orange-600 dark:text-orange-400">(Anda)</span>
                                                @endif
                                            </p>
                                            <p class="text-[11px] font-mono text-slate-500 dark:text-slate-400">
                                                {{ $plot->student?->identifier ?? '-' }}
                                            </p>
                                        </div>

                                        @if($waNumber && ! $isSelf)
                                            <a
                                                href="https://wa.me/{{ $waNumber }}"
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                title="Hubungi via WhatsApp ({{ $rawPhone }})"
                                                aria-label="Hubungi {{ $plot->student?->name ?? 'mahasiswa' }} via WhatsApp"
                                                class="w-8 h-8 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 dark:bg-emerald-950/40 dark:hover:bg-emerald-900/50 dark:text-emerald-300 dark:border-emerald-800/60 flex items-center justify-center shrink-0 transition-colors"
                                            >
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" /></svg>
                                            </a>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                            @php $groupProject = $projectsByGroup->get($groupNumber); @endphp
                            @if($groupProject)
                                <div class="px-4 py-3 bg-slate-50/70 dark:bg-slate-800/40 border-t border-slate-100 dark:border-slate-800 space-y-2">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Project Tim</span>
                                        @php $gpBadge = $groupProject->status_badge; @endphp
                                        <x-status-badge :type="$gpBadge['type']" :label="$gpBadge['label']" />
                                    </div>
                                    <p class="text-xs font-semibold text-slate-800 dark:text-slate-100 line-clamp-2 leading-snug">{{ $groupProject->title }}</p>
                                    @if($groupProject->has_tech_stack)
                                        <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate">
                                            {{ collect([$groupProject->tech_languages, $groupProject->tech_frameworks, $groupProject->tech_databases])->filter()->implode(' · ') }}
                                        </p>
                                    @endif
                                    @php
                                        $gpValidationsByUser = $groupProject->validations->keyBy('validator_id');
                                        $gpPlottedIds = $plottedLecturers->pluck('dosen_id')->all();
                                        $gpApprovedCount = $groupProject->validations
                                            ->whereIn('validator_id', $gpPlottedIds)
                                            ->where('decision', \App\Models\CapstoneProjectValidation::DECISION_APPROVED)
                                            ->count();
                                        $gpTotalPlotted = count($gpPlottedIds);
                                        $myValidation = $gpValidationsByUser->get($user->id);
                                        $showValidateBtn = $canValidateProject
                                            && ! in_array($groupProject->status, [\App\Models\CapstoneProject::STATUS_ACTIVE, \App\Models\CapstoneProject::STATUS_COMPLETED], true)
                                            && ($isManager || $myValidation?->decision !== \App\Models\CapstoneProjectValidation::DECISION_APPROVED);
                                    @endphp
                                    @if(! $groupProject->is_legacy && $gpTotalPlotted > 0)
                                        <div class="space-y-1.5 pt-0.5">
                                            <div class="flex items-center justify-between gap-2 text-[10px]">
                                                <span class="font-semibold text-slate-500 dark:text-slate-400">Validasi Dosen</span>
                                                <span class="px-1.5 py-0.5 rounded-full font-bold tabular-nums border {{ $gpApprovedCount >= $gpTotalPlotted ? 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60' : 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60' }}">
                                                    {{ $gpApprovedCount }}/{{ $gpTotalPlotted }} Dosen
                                                </span>
                                            </div>
                                            <div class="space-y-1">
                                                @foreach($plottedLecturers as $pl)
                                                    @php
                                                        $v = $gpValidationsByUser->get($pl->dosen_id);
                                                        $vBadge = match ($v?->decision) {
                                                            'approved' => ['label' => 'Disetujui', 'cls' => 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60'],
                                                            'revision' => ['label' => 'Revisi', 'cls' => 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60'],
                                                            'rejected' => ['label' => 'Ditolak', 'cls' => 'bg-rose-50 text-rose-800 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60'],
                                                            default => ['label' => 'Menunggu', 'cls' => 'bg-slate-100 text-slate-600 border-slate-200 dark:bg-slate-800 dark:text-slate-400 dark:border-slate-700'],
                                                        };
                                                    @endphp
                                                    <div class="flex items-center justify-between gap-2 text-[10px]">
                                                        <span class="text-slate-600 dark:text-slate-300 truncate">{{ $pl->dosen?->name ?? '-' }}</span>
                                                        <span class="px-1.5 py-0.5 rounded font-semibold border {{ $vBadge['cls'] }} shrink-0">{{ $vBadge['label'] }}</span>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    @elseif($groupProject->reviewer)
                                        <p class="text-[10px] text-slate-500 dark:text-slate-400">
                                            Divalidasi: <strong class="text-slate-700 dark:text-slate-200">{{ $groupProject->reviewer->name }}</strong>
                                        </p>
                                    @endif
                                    @if($canValidateProject)
                                        <div class="pt-1 flex flex-wrap items-center gap-2">
                                            @if($showValidateBtn)
                                                <button
                                                    type="button"
                                                    @click="openValidateModal({{ (int) $groupNumber }})"
                                                    class="h-8 px-3 rounded-lg bg-orange-600 hover:bg-orange-700 text-white text-[11px] font-semibold inline-flex items-center gap-1 cursor-pointer transition-colors"
                                                >
                                                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                                    <span>Validasi</span>
                                                </button>
                                            @elseif(! $isManager && $myValidation?->decision === \App\Models\CapstoneProjectValidation::DECISION_APPROVED)
                                                <span class="h-8 px-2.5 rounded-lg bg-emerald-50 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60 text-[10px] font-semibold inline-flex items-center gap-1">
                                                    <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" /></svg>
                                                    <span>Anda sudah menyetujui</span>
                                                </span>
                                            @endif
                                            <a
                                                href="{{ route('capstone.projects.show', $groupProject) }}"
                                                class="h-8 px-3 rounded-lg bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-[11px] font-semibold inline-flex items-center transition-colors"
                                            >
                                                Detail
                                            </a>
                                        </div>
                                    @endif
                                </div>
                            @endif
                        </article>
                    @endforeach
                </div>

                {{-- Matrix View (Read-only) --}}
                <div x-show="viewMode === 'matrix'" x-cloak class="overflow-x-auto">
                    <table class="min-w-full border-collapse text-left text-xs">
                        <thead>
                            <tr class="bg-slate-50/90 dark:bg-slate-800/70">
                                <th class="sticky left-0 z-20 min-w-[200px] w-[200px] px-4 py-3.5 border-b border-r border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                    Peran / Posisi
                                </th>
                                @foreach($groupNumbers as $g)
                                    @php $isMyGroup = $myPlot && (int) $myPlot->group_number === (int) $g; @endphp
                                    <th class="min-w-[200px] px-3.5 py-3 border-b border-r last:border-r-0 border-slate-200 dark:border-slate-700 text-center {{ $isMyGroup ? 'bg-orange-50/70 dark:bg-orange-950/30' : '' }}">
                                        <span class="text-xs font-bold text-slate-800 dark:text-slate-100">Kelompok {{ $g }}</span>
                                        @if($isMyGroup)
                                            <span class="ml-1 inline-flex items-center px-1.5 py-0.5 rounded-full text-[9px] font-bold bg-orange-600 text-white">Anda</span>
                                        @endif
                                    </th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                            @foreach($roleSlots as $slotKey => $slotLabel)
                                @php $isAdditional = $slotKey === \App\Models\CapstoneStudentPlot::SLOT_ADDITIONAL; @endphp
                                <tr class="{{ $isAdditional ? 'bg-slate-50/40 dark:bg-slate-800/20' : 'bg-white dark:bg-slate-900' }}">
                                    <th scope="row" class="sticky left-0 z-10 px-4 py-3.5 border-r border-slate-200 dark:border-slate-700 {{ $isAdditional ? 'bg-slate-50 dark:bg-slate-800/80' : 'bg-white dark:bg-slate-900' }}">
                                        <p class="text-xs font-bold {{ $isAdditional ? 'text-slate-500 dark:text-slate-400' : 'text-slate-800 dark:text-slate-100' }}">
                                            {{ $slotLabel }}
                                        </p>
                                    </th>
                                    @foreach($groupNumbers as $g)
                                        @php
                                            $plot = $matrix[$g][$slotKey] ?? null;
                                            $isSelf = $plot && (int) $plot->student_id === (int) $user->id;
                                        @endphp
                                        <td class="p-3 border-r last:border-r-0 border-slate-200 dark:border-slate-800 align-middle {{ $isSelf ? 'bg-orange-50/50 dark:bg-orange-950/20' : '' }}">
                                            @if($plot)
                                                <p class="font-bold text-slate-800 dark:text-slate-100 leading-snug">
                                                    {{ $plot->student?->name ?? '-' }}
                                                    @if($isSelf)
                                                        <span class="text-[10px] font-semibold text-orange-600 dark:text-orange-400">(Anda)</span>
                                                    @endif
                                                </p>
                                                <p class="text-[11px] font-mono text-slate-500 dark:text-slate-400 mt-0.5">
                                                    {{ $plot->student?->identifier ?? '-' }}
                                                </p>
                                            @else
                                                <span class="text-slate-300 dark:text-slate-600">-</span>
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
        @endif

        {{-- Modal: Validasi Project & Tech Stack (Dosen Capstone Terplot / Kaprodi / Admin) --}}
        @if(! $isMahasiswa && $canValidateProject)
            <div
                x-show="showValidateModal && activeProject"
                x-cloak
                @keydown.escape.window="showValidateModal = false"
                class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs"
                role="dialog"
                aria-modal="true"
                aria-labelledby="validate-modal-title"
            >
                <div @click.outside="showValidateModal = false" class="w-full max-w-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-xl overflow-hidden">
                    <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between gap-3">
                        <div>
                            <h3 id="validate-modal-title" class="text-base font-bold text-slate-800 dark:text-slate-100">
                                Validasi Project &amp; Tech Stack
                            </h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5" x-text="activeProject ? activeProject.team_name : ''"></p>
                        </div>
                        <button
                            type="button"
                            @click="showValidateModal = false"
                            aria-label="Tutup modal"
                            class="w-8 h-8 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 dark:hover:text-slate-200 dark:hover:bg-slate-800 flex items-center justify-center cursor-pointer"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                        </button>
                    </div>

                    <form method="POST" :action="activeProject ? activeProject.review_url : '#'" class="p-5 space-y-4">
                        @csrf
                        <template x-if="activeProject">
                            <div class="space-y-3">
                                <div>
                                    <p class="text-xs font-bold text-slate-800 dark:text-slate-100" x-text="activeProject.title"></p>
                                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5" x-text="activeProject.category || '-'"></p>
                                </div>
                                <div class="grid grid-cols-2 gap-2 text-[11px]">
                                    <div class="p-2.5 rounded-xl bg-blue-50/60 dark:bg-blue-950/30 border border-blue-200/70 dark:border-blue-800/50">
                                        <p class="text-[10px] font-bold uppercase text-blue-700 dark:text-blue-300">Bahasa</p>
                                        <p class="font-semibold text-slate-800 dark:text-slate-100 mt-0.5" x-text="activeProject.tech_languages || '-'"></p>
                                    </div>
                                    <div class="p-2.5 rounded-xl bg-amber-50/60 dark:bg-amber-950/30 border border-amber-200/70 dark:border-amber-800/50">
                                        <p class="text-[10px] font-bold uppercase text-amber-700 dark:text-amber-300">Framework</p>
                                        <p class="font-semibold text-slate-800 dark:text-slate-100 mt-0.5" x-text="activeProject.tech_frameworks || '-'"></p>
                                    </div>
                                    <div class="p-2.5 rounded-xl bg-emerald-50/60 dark:bg-emerald-950/30 border border-emerald-200/70 dark:border-emerald-800/50">
                                        <p class="text-[10px] font-bold uppercase text-emerald-700 dark:text-emerald-300">Database</p>
                                        <p class="font-semibold text-slate-800 dark:text-slate-100 mt-0.5" x-text="activeProject.tech_databases || '-'"></p>
                                    </div>
                                    <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700">
                                        <p class="text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400">Tools</p>
                                        <p class="font-semibold text-slate-800 dark:text-slate-100 mt-0.5" x-text="activeProject.tech_tools || '-'"></p>
                                    </div>
                                </div>
                            </div>
                        </template>

                        <div>
                            <label for="val_status" class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1.5">Keputusan Validasi Anda</label>
                            <select
                                id="val_status"
                                name="status"
                                x-model="validateStatus"
                                required
                                class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100"
                            >
                                <option value="active">Setujui Project &amp; Tech Stack</option>
                                <option value="revision">Minta Revisi</option>
                                <option value="rejected">Tolak</option>
                                @if($isManager)
                                    <option value="completed">Selesai</option>
                                @endif
                            </select>
                        </div>

                        @if($isManager && $plottedLecturers->isNotEmpty())
                            <div class="bg-slate-50/70 dark:bg-slate-800/40 border border-slate-200 dark:border-slate-700/80 rounded-xl p-3 space-y-2">
                                <input type="hidden" name="validate_all_lecturers" value="0">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-xs font-semibold text-slate-700 dark:text-slate-200">Validasi Atas Nama Dosen Pembimbing</span>
                                    <button
                                        type="button"
                                        @click="toggleAllValidators()"
                                        class="text-[11px] font-semibold text-orange-600 hover:text-orange-700 dark:text-orange-400 dark:hover:text-orange-300 cursor-pointer"
                                        x-text="selectedValidatorIds.length === allPlottedDosenIds.length ? 'Hapus Pilihan' : 'Pilih Semua'"
                                    ></button>
                                </div>
                                <div class="space-y-1.5">
                                    @foreach($plottedLecturers as $pl)
                                        @php $plIdStr = (string) (int) $pl->dosen_id; @endphp
                                        <label class="flex items-center justify-between gap-2 px-2.5 py-2 rounded-lg bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-700/70 cursor-pointer hover:border-orange-300 dark:hover:border-orange-700 transition-colors">
                                            <span class="inline-flex items-center gap-2 min-w-0">
                                                <input
                                                    type="checkbox"
                                                    name="validator_ids[]"
                                                    value="{{ (int) $pl->dosen_id }}"
                                                    x-model="selectedValidatorIds"
                                                    class="rounded border-slate-300 dark:border-slate-600 text-orange-600 focus:ring-orange-500 shrink-0"
                                                >
                                                <span class="text-xs font-medium text-slate-700 dark:text-slate-200 truncate">{{ $pl->dosen?->name ?? '-' }}</span>
                                            </span>
                                            <span
                                                class="px-1.5 py-0.5 rounded text-[10px] font-semibold border shrink-0"
                                                :class="validatorBadgeClass(activeProject?.validations?.['{{ $plIdStr }}'])"
                                                x-text="validatorBadgeLabel(activeProject?.validations?.['{{ $plIdStr }}'])"
                                            ></span>
                                        </label>
                                    @endforeach
                                </div>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400 leading-snug">
                                    Mencentang seluruh dosen pembimbing akan langsung mengaktifkan project saat disetujui.
                                </p>
                            </div>
                        @endif

                        <div>
                            <label for="val_notes" class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1.5">Catatan Validasi / Tech Stack</label>
                            <textarea
                                id="val_notes"
                                name="review_notes"
                                x-model="validateNotes"
                                rows="3"
                                placeholder="Tuliskan catatan persetujuan atau revisi tech stack..."
                                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100"
                            ></textarea>
                        </div>

                        <div class="pt-2 flex items-center justify-end gap-2">
                            <button type="button" @click="showValidateModal = false" class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold cursor-pointer">
                                Batal
                            </button>
                            <button type="submit" class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm cursor-pointer">
                                Simpan Validasi
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    </div>

    @php
        $groupProjectsPayload = $projectsByGroup->map(function ($p) {
            return [
                'id' => (int) $p->id,
                'team_name' => (string) $p->team_name,
                'title' => (string) $p->title,
                'category' => (string) ($p->category ?? ''),
                'tech_languages' => (string) ($p->tech_languages ?? ''),
                'tech_frameworks' => (string) ($p->tech_frameworks ?? ''),
                'tech_databases' => (string) ($p->tech_databases ?? ''),
                'tech_tools' => (string) ($p->tech_tools ?? ''),
                'status' => (string) $p->status,
                'review_notes' => (string) ($p->review_notes ?? ''),
                'review_url' => route('capstone.projects.review', $p),
                'validations' => $p->validations->mapWithKeys(fn ($v) => [(string) (int) $v->validator_id => (string) $v->decision])->all(),
            ];
        });
        $allPlottedDosenIdStrings = $plottedLecturers->pluck('dosen_id')->map(fn ($id) => (string) (int) $id)->values()->all();
    @endphp

    <script>
        window.__capstoneGroupProjects = @js($groupProjectsPayload);
        window.__capstonePlottedDosenIds = @js($allPlottedDosenIdStrings);

        function capstoneGroupsPage() {
            return {
                viewMode: 'cards',
                showValidateModal: false,
                activeProject: null,
                validateStatus: 'active',
                validateNotes: '',
                allPlottedDosenIds: Array.isArray(window.__capstonePlottedDosenIds) ? [...window.__capstonePlottedDosenIds] : [],
                selectedValidatorIds: [],

                openValidateModal(groupNumber) {
                    const map = window.__capstoneGroupProjects || {};
                    const proj = map[groupNumber] || map[String(groupNumber)] || null;
                    if (!proj) return;
                    this.activeProject = proj;
                    this.validateStatus = proj.status === 'pending' ? 'active' : proj.status;
                    this.validateNotes = proj.review_notes || '';
                    this.selectedValidatorIds = [...this.allPlottedDosenIds];
                    this.showValidateModal = true;
                },

                toggleAllValidators() {
                    if (this.selectedValidatorIds.length === this.allPlottedDosenIds.length) {
                        this.selectedValidatorIds = [];
                    } else {
                        this.selectedValidatorIds = [...this.allPlottedDosenIds];
                    }
                },

                validatorBadgeLabel(decision) {
                    switch (decision) {
                        case 'approved': return 'Disetujui';
                        case 'revision': return 'Revisi';
                        case 'rejected': return 'Ditolak';
                        default: return 'Menunggu';
                    }
                },

                validatorBadgeClass(decision) {
                    switch (decision) {
                        case 'approved':
                            return 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60';
                        case 'revision':
                            return 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60';
                        case 'rejected':
                            return 'bg-rose-50 text-rose-800 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60';
                        default:
                            return 'bg-slate-100 text-slate-600 border-slate-200 dark:bg-slate-800 dark:text-slate-400 dark:border-slate-700';
                    }
                },
            };
        }
    </script>

    @if($isMahasiswa && $canEditGroupProject)
        <script>
            window.__capstoneTechInitial = @js([
                'languages' => (string) old('tech_languages', $myGroupProject?->tech_languages ?? ''),
                'frameworks' => (string) old('tech_frameworks', $myGroupProject?->tech_frameworks ?? ''),
                'databases' => (string) old('tech_databases', $myGroupProject?->tech_databases ?? ''),
                'tools' => (string) old('tech_tools', $myGroupProject?->tech_tools ?? ''),
            ]);
            window.__capstoneTechPresets = @js($techPresets);
            window.__capstoneTechIcons = @js(\App\Models\CapstoneProject::techStackPresetIconMap($techPresets));

            function capstoneTechForm() {
                const init = window.__capstoneTechInitial || {};
                return {
                    languages: init.languages || '',
                    frameworks: init.frameworks || '',
                    databases: init.databases || '',
                    tools: init.tools || '',
                    presets: window.__capstoneTechPresets || {},
                    icons: window.__capstoneTechIcons || {},
                    search: {
                        languages: '',
                        frameworks: '',
                        databases: '',
                        tools: '',
                    },
                    expanded: {
                        languages: false,
                        frameworks: false,
                        databases: false,
                        tools: false,
                    },

                    presetIcon(name) {
                        return this.icons[name] || null;
                    },

                    splitChips(val) {
                        return String(val || '')
                            .split(',')
                            .map((s) => s.trim())
                            .filter(Boolean);
                    },

                    hasChip(field, chip) {
                        const target = String(chip).toLowerCase();
                        return this.splitChips(this[field]).some((s) => s.toLowerCase() === target);
                    },

                    toggleChip(field, chip) {
                        const items = this.splitChips(this[field]);
                        const target = String(chip).toLowerCase();
                        const idx = items.findIndex((s) => s.toLowerCase() === target);
                        if (idx >= 0) {
                            items.splice(idx, 1);
                        } else {
                            items.push(chip);
                        }
                        this[field] = items.join(', ');
                    },

                    totalPresets(field) {
                        return Array.isArray(this.presets[field]) ? this.presets[field].length : 0;
                    },

                    visiblePresets(field) {
                        const list = Array.isArray(this.presets[field]) ? this.presets[field] : [];
                        const q = String(this.search[field] || '').trim().toLowerCase();
                        if (q.length > 0) {
                            return list.filter((item) => String(item).toLowerCase().includes(q));
                        }
                        if (this.expanded[field]) {
                            return list;
                        }
                        const selectedSet = new Set(this.splitChips(this[field]).map((s) => s.toLowerCase()));
                        return list.filter((item, idx) => idx < 10 || selectedSet.has(String(item).toLowerCase()));
                    },
                };
            }
        </script>
    @endif
</x-app-layout>
