<x-app-layout>
    <x-slot name="header">
        <h2 class="text-[1.1rem] font-bold text-slate-800 dark:text-slate-100 tracking-tight">
            Percakapan dengan {{ $user->name }}
        </h2>
    </x-slot>

    <div class="w-full h-[calc(100dvh-12rem)] sm:h-[calc(100vh-14rem)] min-h-[480px] sm:min-h-[500px]">
        <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-xl shadow-slate-200/50 dark:shadow-none border border-slate-100 dark:border-slate-700 overflow-hidden h-full flex flex-col md:flex-row">
            
            <!-- Sidebar Contacts (Hidden on very small screens, visible on md+) -->
            <div class="hidden md:flex w-80 border-r border-slate-100 dark:border-slate-700 flex-col h-full bg-slate-50/50 dark:bg-slate-900/30 shrink-0">
                <div class="p-4 border-b border-slate-100 dark:border-slate-700 bg-white dark:bg-slate-800">
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3">
                            <svg class="w-4 h-4 text-slate-400 dark:text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                        </span>
                        <input type="text" id="contact-search-show" class="w-full pl-10 pr-4 py-2 border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 text-sm focus:outline-none focus:ring-1 focus:ring-orange-500 focus:border-orange-500 transition-colors placeholder:text-slate-400 dark:placeholder:text-slate-600" placeholder="Cari kontak...">
                    </div>
                </div>
                
                <div class="flex-1 overflow-y-auto">
                    <ul id="contact-list-show" class="divide-y divide-slate-100 dark:divide-slate-700">
                        @foreach($users as $u)
                            <li class="contact-item-show" data-name="{{ strtolower($u->name) }}" data-role="{{ strtolower(($u->chat_context_label ?? '') . ' ' . $u->role) }}">
                                <a href="{{ route('chat.show', $u->id) }}" class="flex items-center px-4 py-3 transition-colors group {{ $u->id === $user->id ? 'bg-orange-50/50 dark:bg-orange-900/20 border-r-2 border-orange-500' : 'hover:bg-white dark:hover:bg-slate-800' }}">
                                    <div class="relative w-10 h-10 shrink-0">
                                        <div class="w-10 h-10 rounded-full overflow-hidden flex items-center justify-center border border-orange-200 dark:border-orange-800 shadow-sm bg-orange-50 dark:bg-orange-900/10">
                                            <img src="{{ $u->avatar_url }}" alt="{{ $u->name }}" class="w-full h-full object-cover">
                                        </div>
                                        @if($u->is_online)
                                            <span class="absolute bottom-0 right-0 w-2.5 h-2.5 bg-emerald-500 border border-white dark:border-slate-800 rounded-full" title="Online"></span>
                                        @else
                                            <span class="absolute bottom-0 right-0 w-2.5 h-2.5 bg-slate-300 dark:bg-slate-600 border border-white dark:border-slate-800 rounded-full" title="Offline"></span>
                                        @endif
                                        @if(isset($unreadCounts[$u->id]) && $unreadCounts[$u->id] > 0 && $u->id !== $user->id)
                                            <span class="absolute -top-1 -right-1 w-3.5 h-3.5 bg-red-500 border-2 border-white dark:border-slate-800 rounded-full"></span>
                                        @endif
                                    </div>
                                    <div class="ml-3 flex-1 min-w-0">
                                        <div class="flex justify-between items-baseline">
                                            <p class="text-sm font-semibold truncate transition-colors {{ $u->id === $user->id ? 'text-orange-700 dark:text-orange-400' : 'text-slate-800 dark:text-slate-100 group-hover:text-orange-600 dark:group-hover:text-orange-400' }}">{{ $u->name }}</p>
                                        </div>
                                        <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate" title="{{ $u->chat_context_label ?: ucfirst($u->role) }}">{{ $u->chat_context_label ?: ucfirst($u->role) }}</p>
                                    </div>
                                    @if(isset($unreadCounts[$u->id]) && $unreadCounts[$u->id] > 0 && $u->id !== $user->id)
                                        <div class="ml-2">
                                            <span class="inline-flex items-center justify-center px-2 py-0.5 rounded-full text-[11px] font-bold bg-red-100 dark:bg-red-900/30 text-red-600 dark:text-red-400">
                                                {{ $unreadCounts[$u->id] }}
                                            </span>
                                        </div>
                                    @endif
                                </a>
                            </li>
                        @endforeach
                    </ul>
                    <p id="no-contacts-msg-show" class="hidden text-center text-sm text-slate-500 dark:text-slate-400 py-8 px-4">Tidak ada kontak yang cocok.</p>
                </div>
            </div>

            <!-- Chat Area -->
            <div class="flex-1 flex flex-col h-full bg-[#e5ddd5] dark:bg-slate-900 relative">
                <!-- Chat Header -->
                <div class="h-16 border-b border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 flex items-center px-4 shrink-0 shadow-sm z-10">
                    <a href="{{ route('chat.index') }}" class="md:hidden mr-3 text-slate-500 dark:text-slate-400 hover:text-slate-700 dark:hover:text-slate-200">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path></svg>
                    </a>
                    <div class="relative w-10 h-10 shrink-0">
                        <div class="w-10 h-10 rounded-full overflow-hidden flex items-center justify-center border border-orange-200 dark:border-orange-800 shadow-sm bg-orange-50 dark:bg-orange-900/10">
                            <img src="{{ $user->avatar_url }}" alt="{{ $user->name }}" class="w-full h-full object-cover">
                        </div>
                        @if($user->is_online)
                            <span id="header-online-indicator" class="absolute bottom-0 right-0 w-3 h-3 bg-emerald-500 border-2 border-white dark:border-slate-800 rounded-full shadow-xs" title="Online"></span>
                        @else
                            <span id="header-online-indicator" class="absolute bottom-0 right-0 w-3 h-3 bg-slate-300 dark:bg-slate-600 border-2 border-white dark:border-slate-800 rounded-full shadow-xs" title="Offline"></span>
                        @endif
                    </div>
                    <div class="ml-3">
                        <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100 flex items-center gap-2">
                            <span>{{ $user->name }}</span>
                        </h3>
                        @php
                            $activeContactLabel = $users->firstWhere('id', $user->id)?->chat_context_label ?: ucfirst($user->role);
                        @endphp
                        <div class="flex items-center gap-1.5 text-[11px]">
                            <span class="text-slate-500 dark:text-slate-400 font-medium">{{ $activeContactLabel }}</span>
                            <span class="text-slate-300 dark:text-slate-600">•</span>
                            <div id="header-online-text">
                                @if($user->is_online)
                                    <span class="text-emerald-600 dark:text-emerald-400 font-bold flex items-center gap-1">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                                        Online
                                    </span>
                                @else
                                    <span class="text-slate-500 dark:text-slate-400">Offline</span>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Chat Messages -->
                <div class="flex-1 overflow-y-auto p-4 space-y-4" id="chat-messages" style="background-image: url('data:image/svg+xml,%3Csvg width=\'60\' height=\'60\' viewBox=\'0 0 60 60\' xmlns=\'http://www.w3.org/2000/svg\'%3E%3Cg fill=\'none\' fill-rule=\'evenodd\'%3E%3Cg fill=\'#9C92AC\' fill-opacity=\'0.05\'%3E%3Cpath d=\'M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z\'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E');">
                    
                    <div class="text-center my-4">
                        <span class="bg-blue-100 dark:bg-blue-900/30 text-blue-800 dark:text-blue-300 text-[11px] font-bold px-3 py-1 rounded-full shadow-sm border border-blue-200 dark:border-blue-800/50">
                            Percakapan diamankan dengan enkripsi end-to-end
                        </span>
                    </div>

                    @forelse($messages as $message)
                        @if($message->sender_id === Auth::id())
                            <!-- Sent Message (Right) -->
                            <div class="flex justify-end" id="msg-box-{{ $message->id }}">
                                <div class="bg-[#d9fdd3] dark:bg-emerald-900/30 text-slate-800 dark:text-slate-100 p-2.5 rounded-lg rounded-tr-none max-w-[85%] md:max-w-[70%] shadow-sm relative border border-emerald-200/50 dark:border-emerald-800/50">
                                    <p class="text-sm leading-relaxed pr-10 whitespace-pre-wrap">{{ $message->message }}</p>
                                    <div class="absolute bottom-1 right-2 flex items-center space-x-1">
                                        <span class="text-[11px] text-slate-500 dark:text-slate-400">{{ $message->created_at->format('H:i') }}</span>
                                        @if($message->is_read)
                                            <!-- Double Blue Checkmark -->
                                            <span id="check-msg-{{ $message->id }}" class="inline-flex text-blue-500 font-bold" title="Dibaca">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg>
                                                <svg class="w-3.5 h-3.5 -ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg>
                                            </span>
                                        @else
                                            <!-- Double Grey Checkmark -->
                                            <span id="check-msg-{{ $message->id }}" class="inline-flex text-slate-500 dark:text-slate-400" title="Terkirim">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg>
                                                <svg class="w-3.5 h-3.5 -ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg>
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @else
                            <!-- Received Message (Left) -->
                            <div class="flex justify-start">
                                <div class="bg-white dark:bg-slate-800 text-slate-800 dark:text-slate-100 p-2.5 rounded-lg rounded-tl-none max-w-[85%] md:max-w-[70%] shadow-sm relative border border-slate-100 dark:border-slate-700">
                                    <p class="text-sm leading-relaxed pr-8 whitespace-pre-wrap">{{ $message->message }}</p>
                                    <span class="absolute bottom-1 right-2 text-[11px] text-slate-500 dark:text-slate-400">{{ $message->created_at->format('H:i') }}</span>
                                </div>
                            </div>
                        @endif
                    @empty
                        <div class="text-center mt-10">
                            <p class="text-sm text-slate-500 dark:text-slate-400 bg-white/60 dark:bg-slate-800/60 inline-block px-4 py-2 rounded-full border border-slate-100 dark:border-slate-700">Belum ada pesan. Mulai sapa {{ $user->name }}!</p>
                        </div>
                    @endforelse
                </div>

                @php
                    $hasPerwalianLabel = str_contains($activeContactLabel, 'Perwalian');
                    $hasMbkmLabel = str_contains($activeContactLabel, 'MBKM');
                    $hasThesisLabel = str_contains($activeContactLabel, 'Tugas Akhir');

                    $defaultTemplateTab = 'all';
                    if ($hasPerwalianLabel && !$hasMbkmLabel && !$hasThesisLabel) {
                        $defaultTemplateTab = 'perwalian';
                    } elseif ($hasMbkmLabel && !$hasThesisLabel) {
                        $defaultTemplateTab = 'mbkm';
                    } elseif ($hasThesisLabel && !$hasPerwalianLabel && !$hasMbkmLabel) {
                        $defaultTemplateTab = 'skripsi';
                    }

                    $isMahasiswaChat = auth()->user()->role === 'mahasiswa';
                    $quickTemplates = $isMahasiswaChat ? [
                        [
                            'category' => 'perwalian',
                            'badge' => 'Perwalian',
                            'accent' => 'blue',
                            'title' => 'Konsultasi Perwalian & KRS',
                            'preview' => 'Yth. Bapak/Ibu, mohon izin berkonsultasi terkait rencana KRS...',
                            'text' => 'Yth. Bapak/Ibu, mohon izin berkonsultasi terkait rencana KRS dan perkembangan studi semester ini.',
                        ],
                        [
                            'category' => 'perwalian',
                            'badge' => 'Perwalian',
                            'accent' => 'blue',
                            'title' => 'Konfirmasi Jadwal Perwalian',
                            'preview' => 'Yth. Bapak/Ibu, saya telah mengisi catatan perwalian...',
                            'text' => 'Yth. Bapak/Ibu, saya telah mengisi catatan perwalian di SIBIMA. Mohon berkenan meninjau dan menyetujui jadwal perwalian saya.',
                        ],
                        [
                            'category' => 'mbkm',
                            'badge' => 'MBKM',
                            'accent' => 'emerald',
                            'title' => 'Review Logbook MBKM',
                            'preview' => 'Yth. Bapak/Ibu, saya telah memperbarui logbook kegiatan MBKM...',
                            'text' => 'Yth. Bapak/Ibu, saya telah memperbarui logbook kegiatan MBKM minggu ini. Mohon berkenan memeriksa dan memvalidasinya.',
                        ],
                        [
                            'category' => 'mbkm',
                            'badge' => 'MBKM',
                            'accent' => 'emerald',
                            'title' => 'Bimbingan & Seminar MBKM',
                            'preview' => 'Yth. Bapak/Ibu, mohon arahan terkait progres laporan akhir...',
                            'text' => 'Yth. Bapak/Ibu, mohon arahan terkait progres kegiatan, persiapan seminar, dan laporan akhir MBKM saya.',
                        ],
                        [
                            'category' => 'skripsi',
                            'badge' => 'Tugas Akhir',
                            'accent' => 'orange',
                            'title' => 'Konfirmasi Bimbingan TA',
                            'preview' => 'Yth. Bapak/Ibu, mohon izin mengonfirmasi permohonan bimbingan...',
                            'text' => 'Yth. Bapak/Ibu, mohon izin mengonfirmasi permohonan bimbingan Tugas Akhir yang telah saya ajukan.',
                        ],
                        [
                            'category' => 'skripsi',
                            'badge' => 'Tugas Akhir',
                            'accent' => 'orange',
                            'title' => 'Update Revisi Tugas Akhir',
                            'preview' => 'Yth. Bapak/Ibu, draf revisi Tugas Akhir telah saya perbarui...',
                            'text' => 'Yth. Bapak/Ibu, draf revisi Tugas Akhir telah saya perbarui. Mohon berkenan meninjau kembali.',
                        ],
                        [
                            'category' => 'umum',
                            'badge' => 'Umum',
                            'accent' => 'slate',
                            'title' => 'Jadwal Tatap Muka',
                            'preview' => 'Yth. Bapak/Ibu, apakah ada waktu luang minggu ini...',
                            'text' => 'Yth. Bapak/Ibu, apakah ada waktu luang minggu ini untuk jadwal bimbingan tatap muka?',
                        ],
                        [
                            'category' => 'umum',
                            'badge' => 'Umum',
                            'accent' => 'slate',
                            'title' => 'Ucapan Terima Kasih',
                            'preview' => 'Yth. Bapak/Ibu, terima kasih atas bimbingan dan arahan...',
                            'text' => 'Yth. Bapak/Ibu, terima kasih atas bimbingan dan arahan yang telah diberikan.',
                        ],
                    ] : [
                        [
                            'category' => 'perwalian',
                            'badge' => 'Perwalian',
                            'accent' => 'blue',
                            'title' => 'Persetujuan Perwalian & KRS',
                            'preview' => 'Catatan perwalian dan rencana KRS Anda sudah saya tinjau...',
                            'text' => 'Catatan perwalian dan rencana KRS Anda sudah saya tinjau. Silakan lanjutkan proses pengisian KRS sesuai arahan di Kartu Kendali.',
                        ],
                        [
                            'category' => 'perwalian',
                            'badge' => 'Perwalian',
                            'accent' => 'blue',
                            'title' => 'Undangan Jadwal Perwalian',
                            'preview' => 'Silakan hadiri sesi perwalian akademik sesuai jadwal...',
                            'text' => 'Silakan hadiri sesi perwalian akademik sesuai jadwal yang telah ditetapkan dan lakukan presensi PIN tepat waktu.',
                        ],
                        [
                            'category' => 'mbkm',
                            'badge' => 'MBKM',
                            'accent' => 'emerald',
                            'title' => 'Validasi Logbook MBKM',
                            'preview' => 'Logbook kegiatan MBKM Anda sudah saya periksa...',
                            'text' => 'Logbook kegiatan MBKM Anda sudah saya periksa. Silakan lengkapi dokumentasi kegiatan serta catatan harian secara berkala.',
                        ],
                        [
                            'category' => 'mbkm',
                            'badge' => 'MBKM',
                            'accent' => 'emerald',
                            'title' => 'Arahan Bimbingan & Seminar MBKM',
                            'preview' => 'Silakan siapkan slide presentasi dan laporan kemajuan...',
                            'text' => 'Silakan siapkan slide presentasi dan laporan kemajuan MBKM Anda untuk dibahas pada sesi bimbingan/seminar berikutnya.',
                        ],
                        [
                            'category' => 'skripsi',
                            'badge' => 'Tugas Akhir',
                            'accent' => 'orange',
                            'title' => 'Bimbingan TA Disetujui',
                            'preview' => 'Baik, permohonan bimbingan Tugas Akhir disetujui...',
                            'text' => 'Baik, permohonan bimbingan Tugas Akhir disetujui. Silakan siapkan draf dan bahan diskusi.',
                        ],
                        [
                            'category' => 'skripsi',
                            'badge' => 'Tugas Akhir',
                            'accent' => 'orange',
                            'title' => 'Cek Revisi & Lanjut Tahap',
                            'preview' => 'Draf sudah saya periksa. Silakan cek catatan revisi...',
                            'text' => 'Draf sudah saya periksa. Silakan cek catatan revisi lengkap yang telah saya tambahkan di Logbook untuk melanjutkan ke tahap berikutnya.',
                        ],
                        [
                            'category' => 'umum',
                            'badge' => 'Umum',
                            'accent' => 'slate',
                            'title' => 'Jadwal Tatap Muka',
                            'preview' => 'Silakan temui saya di ruang dosen FASILKOM pada jam kerja...',
                            'text' => 'Silakan temui saya di ruang dosen FASILKOM pada jam operasional kerja untuk konsultasi.',
                        ],
                        [
                            'category' => 'umum',
                            'badge' => 'Umum',
                            'accent' => 'slate',
                            'title' => 'Tindak Lanjut Arahan',
                            'preview' => 'Progres sudah baik. Silakan tindak lanjuti arahan...',
                            'text' => 'Progres sudah baik. Silakan tindak lanjuti arahan yang telah diberikan dan kabari jika ada kendala.',
                        ],
                    ];
                @endphp

                <!-- Chat Input Section with Expandable Quick Templates Drawer -->
                <div class="bg-slate-50 dark:bg-slate-800 border-t border-slate-200 dark:border-slate-700 shrink-0" x-data="{ showTemplates: false, templateTab: '{{ $defaultTemplateTab }}' }">

                    <!-- Expandable Quick Templates Drawer (Inline, Never Clipped) -->
                    <div x-show="showTemplates" 
                         x-cloak 
                         x-transition:enter="transition ease-out duration-200"
                         x-transition:enter-start="opacity-0 max-h-0"
                         x-transition:enter-end="opacity-100 max-h-80"
                         x-transition:leave="transition ease-in duration-150"
                         x-transition:leave-start="opacity-100 max-h-80"
                         x-transition:leave-end="opacity-0 max-h-0"
                         class="border-b border-slate-200 dark:border-slate-700/80 bg-white dark:bg-slate-900 overflow-hidden">
                        
                        <div class="px-4 py-2.5 bg-gradient-to-r from-orange-500 to-amber-500 text-white flex justify-between items-center shadow-sm">
                            <div class="flex items-center gap-2">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
                                <span class="text-xs font-bold uppercase tracking-wider">Pilih Templat Pesan Cepat</span>
                            </div>
                            <button type="button" @click="showTemplates = false" aria-label="Tutup daftar template pesan" class="text-white/80 hover:text-white p-1 rounded-lg hover:bg-white/10 transition-colors cursor-pointer">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                            </button>
                        </div>

                        <div class="px-3 pt-2.5 pb-1.5 border-b border-slate-100 dark:border-slate-800 flex flex-wrap items-center gap-1.5">
                            @foreach([
                                ['key' => 'all', 'label' => 'Semua'],
                                ['key' => 'perwalian', 'label' => 'Perwalian'],
                                ['key' => 'mbkm', 'label' => 'MBKM'],
                                ['key' => 'skripsi', 'label' => 'Tugas Akhir'],
                            ] as $tab)
                                <button type="button"
                                    @click="templateTab = '{{ $tab['key'] }}'"
                                    :class="templateTab === '{{ $tab['key'] }}' ? 'bg-orange-600 text-white border-orange-600' : 'bg-slate-50 dark:bg-slate-800 text-slate-600 dark:text-slate-300 border-slate-200 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-700'"
                                    class="h-7 px-2.5 rounded-lg border text-[11px] font-semibold transition-colors cursor-pointer">
                                    {{ $tab['label'] }}
                                </button>
                            @endforeach
                        </div>

                        <div class="p-3 max-h-56 overflow-y-auto custom-scrollbar grid grid-cols-1 sm:grid-cols-2 gap-2">
                            @foreach($quickTemplates as $tpl)
                                @php
                                    $tplAccent = match ($tpl['accent']) {
                                        'blue' => [
                                            'icon' => 'bg-blue-50 dark:bg-blue-950/50 text-blue-600 dark:text-blue-400',
                                            'badge' => 'bg-blue-50 text-blue-700 border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60',
                                        ],
                                        'emerald' => [
                                            'icon' => 'bg-emerald-50 dark:bg-emerald-950/50 text-emerald-600 dark:text-emerald-400',
                                            'badge' => 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60',
                                        ],
                                        'orange' => [
                                            'icon' => 'bg-orange-50 dark:bg-orange-950/50 text-orange-600 dark:text-orange-400',
                                            'badge' => 'bg-orange-50 text-orange-700 border-orange-200 dark:bg-orange-950/40 dark:text-orange-300 dark:border-orange-800/60',
                                        ],
                                        default => [
                                            'icon' => 'bg-slate-100 dark:bg-slate-700 text-slate-600 dark:text-slate-300',
                                            'badge' => 'bg-slate-100 text-slate-700 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700',
                                        ],
                                    };
                                @endphp
                                <button type="button"
                                    x-show="templateTab === 'all' || templateTab === '{{ $tpl['category'] }}' || '{{ $tpl['category'] }}' === 'umum'"
                                    @click="useTemplate({{ \Illuminate\Support\Js::from($tpl['text']) }}); showTemplates = false"
                                    class="text-left p-2.5 rounded-xl bg-slate-50 dark:bg-slate-800/80 hover:bg-orange-50 dark:hover:bg-orange-950/40 border border-slate-200/70 dark:border-slate-700/60 hover:border-orange-200 dark:hover:border-orange-500/30 transition-all flex items-start gap-2.5 group cursor-pointer">
                                    <span class="w-7 h-7 rounded-lg {{ $tplAccent['icon'] }} flex items-center justify-center shrink-0">
                                        @if($tpl['category'] === 'perwalian')
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                                        @elseif($tpl['category'] === 'mbkm')
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path></svg>
                                        @elseif($tpl['category'] === 'skripsi')
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                                        @else
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"></path></svg>
                                        @endif
                                    </span>
                                    <div class="min-w-0 flex-1">
                                        <div class="flex items-center justify-between gap-2">
                                            <p class="text-xs font-bold text-slate-800 dark:text-slate-200 group-hover:text-orange-600 dark:group-hover:text-orange-400 truncate">{{ $tpl['title'] }}</p>
                                            <span class="px-1.5 py-0.5 rounded text-[10px] font-semibold border shrink-0 {{ $tplAccent['badge'] }}">{{ $tpl['badge'] }}</span>
                                        </div>
                                        <p class="text-[11px] text-slate-500 dark:text-slate-400 line-clamp-1 mt-0.5">{{ $tpl['preview'] }}</p>
                                    </div>
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <!-- Chat Form Input -->
                    <div class="p-3">
                        <form action="{{ route('chat.store', $user->id) }}" method="POST" id="chat-form" onsubmit="return false;" class="flex items-end space-x-2">
                            @csrf
                            
                            <!-- Toggle Button Templat Cepat -->
                            <button type="button" @click="showTemplates = !showTemplates" 
                                class="h-11 px-3 rounded-xl bg-orange-50 dark:bg-orange-950/50 hover:bg-orange-100 dark:hover:bg-orange-900/40 text-orange-600 dark:text-orange-400 border border-orange-200 dark:border-orange-500/30 flex items-center gap-1.5 transition-all text-xs font-bold shrink-0 shadow-2xs hover:scale-[1.02] active:scale-[0.98]"
                                title="Pilih Templat Pesan Cepat">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
                                <span class="hidden sm:inline">Templat</span>
                            </button>

                            <div class="flex-1 bg-white dark:bg-slate-900 rounded-xl border border-slate-300 dark:border-slate-700 shadow-sm overflow-hidden focus-within:border-orange-500 focus-within:ring-2 focus-within:ring-orange-500/20 transition-all">
                                <textarea 
                                    name="message" 
                                    id="message-input" 
                                    rows="1" 
                                    class="w-full border-0 focus:ring-0 resize-none py-3 px-4 text-sm max-h-32 min-h-[44px] bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 placeholder:text-slate-400 dark:placeholder:text-slate-600" 
                                    placeholder="Ketik pesan..."
                                    required
                                    oninput="this.style.height = ''; this.style.height = Math.min(this.scrollHeight, 128) + 'px'"></textarea>
                            </div>

                            <button type="submit" aria-label="Kirim pesan" title="Kirim pesan" class="h-11 w-11 rounded-xl bg-gradient-to-r from-orange-600 to-orange-500 text-white flex items-center justify-center hover:from-orange-500 hover:to-orange-600 transition-all shadow-md shadow-orange-500/20 shrink-0 hover:scale-[1.02] active:scale-[0.98]">
                                <svg class="w-5 h-5 ml-0.5" fill="currentColor" viewBox="0 0 20 20"><path d="M10.894 2.553a1 1 0 00-1.788 0l-7 14a1 1 0 001.169 1.409l5-1.429A1 1 0 009 15.571V11a1 1 0 112 0v4.571a1 1 0 00.725.962l5 1.428a1 1 0 001.17-1.408l-7-14z"></path></svg>
                            </button>
                        </form>
                    </div>
                </div>

            </div>
        </div>
    </div>

    <!-- Script for Real-time Chat and AJAX Submission -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const chatMessages = document.getElementById('chat-messages');
            const messageInput = document.getElementById('message-input');
            const chatForm = document.getElementById('chat-form');
            const userId = {{ Auth::id() }};
            const partnerId = {{ $user->id }};
            
            // Auto scroll to bottom
            function scrollToBottom() {
                chatMessages.scrollTop = chatMessages.scrollHeight;
            }
            scrollToBottom();

            // Quick Template Handler
            window.useTemplate = function(text) {
                if (!messageInput) return;
                messageInput.value = text;
                messageInput.style.height = '';
                messageInput.style.height = Math.min(messageInput.scrollHeight, 128) + 'px';
                messageInput.focus();
            };

            // Listen for new messages
            if (window.Echo) {
                window.Echo.private(`chat.${userId}`)
                    .listen('MessageSent', (e) => {
                        if (e.message.sender_id === partnerId) {
                            appendMessage(e.message, 'left');
                        }
                    });
            } else {
                console.warn('Echo is not defined. Real-time chat updates are disabled.');
            }

            function escapeChatHtml(value) {
                return String(value ?? '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#39;');
            }

            // Function to append message to UI with strict deduplication
            function appendMessage(message, side) {
                const safeId = message && message.id !== undefined && message.id !== null
                    ? String(message.id).replace(/[^0-9]/g, '')
                    : '';

                if (safeId && document.getElementById('msg-box-' + safeId)) {
                    return; // Prevent duplicate rendering of the same message
                }

                const time = escapeChatHtml(new Date(message.created_at).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }));
                const safeBody = escapeChatHtml(message.message);
                let html = '';
                const msgIdAttr = safeId ? `id="msg-box-${safeId}"` : '';
                
                if (side === 'right') {
                    const checkColor = message.is_read ? 'text-blue-500 font-bold' : 'text-slate-500 dark:text-slate-400';
                    const checkIdAttr = safeId ? `id="check-msg-${safeId}"` : '';
                    html = `
                        <div class="flex justify-end" ${msgIdAttr}>
                            <div class="bg-[#d9fdd3] dark:bg-emerald-900/30 text-slate-800 dark:text-slate-100 p-2.5 rounded-lg rounded-tr-none max-w-[85%] md:max-w-[70%] shadow-sm relative border border-emerald-200/50 dark:border-emerald-800/50">
                                <p class="text-sm leading-relaxed pr-10 whitespace-pre-wrap">${safeBody}</p>
                                <div class="absolute bottom-1 right-2 flex items-center space-x-1">
                                    <span class="text-[11px] text-slate-500 dark:text-slate-400">${time}</span>
                                    <span ${checkIdAttr} class="inline-flex ${checkColor}">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg>
                                        <svg class="w-3.5 h-3.5 -ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg>
                                    </span>
                                </div>
                            </div>
                        </div>
                    `;
                } else {
                    html = `
                        <div class="flex justify-start" ${msgIdAttr}>
                            <div class="bg-white dark:bg-slate-800 text-slate-800 dark:text-slate-100 p-2.5 rounded-lg rounded-tl-none max-w-[85%] md:max-w-[70%] shadow-sm relative border border-slate-100 dark:border-slate-700">
                                <p class="text-sm leading-relaxed pr-8 whitespace-pre-wrap">${safeBody}</p>
                                <span class="absolute bottom-1 right-2 text-[11px] text-slate-500 dark:text-slate-400">${time}</span>
                            </div>
                        </div>
                    `;
                }
                
                chatMessages.insertAdjacentHTML('beforeend', html);
                scrollToBottom();
            }

            let isSending = false;
            function sendMessageAjax() {
                const text = messageInput.value.trim();
                if (!text || isSending) return;

                isSending = true;
                messageInput.value = '';
                messageInput.style.height = '';

                const tokenElement = chatForm.querySelector('input[name="_token"]');
                const token = tokenElement ? tokenElement.value : '';

                if (window.axios) {
                    window.axios.post(chatForm.action, {
                        message: text
                    }, {
                        headers: {
                            'X-CSRF-TOKEN': token
                        }
                    })
                    .then(response => {
                        if (response.data.success) {
                            appendMessage(response.data.message, 'right');
                        }
                    })
                    .catch(error => {
                        console.error('Error sending message:', error);
                        messageInput.value = text;
                        window.sibimaToast('Gagal mengirim pesan. Silakan coba lagi.', 'error', 'Gagal Mengirim');
                    })
                    .finally(() => {
                        isSending = false;
                    });
                } else {
                    const formData = new FormData();
                    formData.append('message', text);
                    formData.append('_token', token);

                    fetch(chatForm.action, {
                        method: 'POST',
                        body: formData,
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    })
                    .then(res => res.json())
                    .then(data => {
                        if (data.success) {
                            appendMessage(data.message, 'right');
                        }
                    })
                    .catch(err => {
                        console.error('Error sending message:', err);
                        messageInput.value = text;
                        window.sibimaToast('Gagal mengirim pesan. Silakan coba lagi.', 'error', 'Gagal Mengirim');
                    })
                    .finally(() => {
                        isSending = false;
                    });
                }
            }

            // Handle AJAX form submission
            chatForm.addEventListener('submit', function(e) {
                e.preventDefault();
                sendMessageAjax();
            });

            // Handle Enter key to submit
            messageInput.addEventListener('keydown', function(e) {
                if (e.key === 'Enter' && !e.shiftKey) {
                    e.preventDefault();
                    sendMessageAjax();
                }
            });

            // Contact Search Filter
            const searchInput = document.getElementById('contact-search-show');
            if (searchInput) {
                const contactItems = document.querySelectorAll('.contact-item-show');
                const noContactsMsg = document.getElementById('no-contacts-msg-show');

                searchInput.addEventListener('input', function () {
                    const query = this.value.trim().toLowerCase();
                    let visibleCount = 0;

                    contactItems.forEach(function (item) {
                        const name = item.getAttribute('data-name') || '';
                        const role = item.getAttribute('data-role') || '';
                        const matches = name.includes(query) || role.includes(query);
                        item.style.display = matches ? '' : 'none';
                        if (matches) visibleCount++;
                    });

                    noContactsMsg.classList.toggle('hidden', visibleCount > 0);
                });
            }

            // Real-time Polling for Online Status & Read Receipts (Every 3s)
            const statusUrl = "{{ route('chat.status', $user->id) }}";
            function pollChatStatus() {
                fetch(statusUrl, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                })
                .then(res => res.json())
                .then(data => {
                    // 1. Update Header Online Badge & Text
                    const headerBadge = document.getElementById('header-online-indicator');
                    const headerText = document.getElementById('header-online-text');
                    if (data.is_online) {
                        if (headerBadge) headerBadge.className = "absolute bottom-0 right-0 w-3 h-3 bg-emerald-500 border-2 border-white dark:border-slate-800 rounded-full shadow-xs";
                        if (headerText) headerText.innerHTML = '<span class="text-emerald-600 dark:text-emerald-400 font-bold flex items-center gap-1"><span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>Online</span>';
                    } else {
                        if (headerBadge) headerBadge.className = "absolute bottom-0 right-0 w-3 h-3 bg-slate-300 dark:bg-slate-600 border-2 border-white dark:border-slate-800 rounded-full shadow-xs";
                        if (headerText) headerText.innerHTML = '<span class="text-slate-500 dark:text-slate-400">Offline</span>';
                    }

                    // 2. Update Sent Message Checkmarks to Double Blue
                    if (data.read_message_ids && data.read_message_ids.length > 0) {
                        data.read_message_ids.forEach(id => {
                            const checkSpan = document.getElementById('check-msg-' + id);
                            if (checkSpan && !checkSpan.classList.contains('text-blue-500')) {
                                checkSpan.className = "inline-flex text-blue-500 font-bold";
                                checkSpan.title = "Dibaca";
                            }
                        });
                    }

                    // 3. Append New Incoming Messages (if any)
                    if (data.new_incoming_messages && data.new_incoming_messages.length > 0) {
                        data.new_incoming_messages.forEach(msg => {
                            if (!document.getElementById('msg-box-' + msg.id)) {
                                appendMessage(msg, 'left');
                            }
                        });
                    }
                })
                .catch(err => console.error('Status poll error:', err));
            }

            // Start polling every 3 seconds
            setInterval(pollChatStatus, 3000);
            pollChatStatus(); // Call once on load
        });
    </script>
</x-app-layout>

