<?php

return [
    'current_version' => 'v3.0.0',

    'section_meta' => [
        'added' => [
            'label' => 'Added',
            'description' => 'Fitur baru',
            'tone' => 'emerald',
        ],
        'changed' => [
            'label' => 'Changed',
            'description' => 'Perubahan & peningkatan',
            'tone' => 'blue',
        ],
        'fixed' => [
            'label' => 'Fixed',
            'description' => 'Perbaikan bug',
            'tone' => 'amber',
        ],
        'security' => [
            'label' => 'Security',
            'description' => 'Keamanan',
            'tone' => 'rose',
        ],
        'dependencies' => [
            'label' => 'Dependencies',
            'description' => 'Dependensi & infrastruktur',
            'tone' => 'slate',
        ],
    ],

    'releases' => [
        [
            'version' => 'v3.0.0',
            'date' => '10–22 Des 2026',
            'badge' => 'Terbaru',
            'badge_type' => 'emerald',
            'title' => 'Platform Multi-Modul Terpadu (Portal 3D, Perwalian, MBKM, Alumni, Tracer Study, Dashboard Eksekutif & LMS)',
            'sections' => [
                'added' => [
                    'Portal App Launcher modern (/portal) dengan ikon studio 3D kustom untuk setiap modul, strip ringkas ulang tahun civitas hari ini beserta modal ucapan, serta banner informasi WhatsApp Bot yang rapi dan otomatis menyesuaikan mode maintenance.',
                    'Modul Bimbingan Akademik & Non Akademik (Perwalian) lengkap dengan integrasi data KRS, KHS, AKM, dan status mahasiswa dari Neo Feeder PDDIKTI.',
                    'Modul Bimbingan MBKM / PDPS mencakup pendaftaran, logbook kegiatan, absensi berbasis lokasi (geofence) dengan pratinjau lightbox foto serta peta interaktif MapLibre, penilaian pembimbing & mitra, konversi SKS, hingga sertifikat MBKM.',
                    'Modul Pengelolaan Alumni (dashboard khusus terpisah dari direktori, riwayat karier, serta penguncian otomatis khusus lulusan) dan Modul Tracer Study & Survei Kepuasan (dashboard khusus, kuesioner, dan manajemen instrumen survei).',
                    'Prasyarat wajib pengisian 2 Survei Kepuasan Mahasiswa (Layanan Kemahasiswaan & Proses Pendidikan) per periode akademik sebelum pendaftaran Seminar Proposal dan Sidang Skripsi, lengkap dengan alur auto-return berantai, badge status Survei X/2 pada tabel admin/kaprodi, serta saklar ON/OFF di menu Kelola Survei.',
                    'Modul Dashboard Eksekutif terpadu 5 pilar (Tugas Akhir, MBKM, Perwalian, Perkuliahan/PBM, serta Alumni & Kepuasan) beserta integrasi LMS Moodle (lms.unsub.ac.id) dengan filter pohon kategori Fasilkom/SI, grafik Rekap Pembelajaran LMS skala 1–4, dan tab perbandingan realisasi Feeder vs LMS.',
                    'Tampilan kontak dua arah pada fitur Pesan untuk menampilkan Pembimbing 1/2 MBKM di sisi Mitra serta Mitra/Co-Pembimbing di sisi Dosen.',
                ],
                'changed' => [
                    'Seluruh jalur login (Password, WhatsApp OTP, Google, GitHub, dan Passkey) untuk semua peran kini wajib diarahkan ke halaman Portal (/portal) terlebih dahulu dengan tetap menampilkan label Terakhir Dibuka pada modul terakhir yang dikunjungi.',
                    'Logo SIBIMA pada sidebar kini dapat diklik untuk kembali langsung ke halaman Portal (/portal) dari modul mana pun.',
                    'Konsolidasi menu analitik, grafik statistik, peta sebaran, rekap & early warning perwalian, masa studi kritikal, monitoring mingguan, radar keaktifan, dan LKPS alumni ke Dashboard Eksekutif, disertai perampingan sidebar di seluruh modul untuk Kaprodi/Admin.',
                    'Redesain Command Bar dan tab Detail & Verifikasi pada halaman detail MBKM (responsif desktop & mobile, progres masa pelaksanaan, grid berkas, serta timeline tahapan kegiatan), penyatuan daftar kehadiran & verifikasi di dashboard Mitra MBKM dengan aksi cepat inline, kejelasan metrik total jam lapangan beserta ekuivalensi hari kerja, label Nilai Mitra, serta tombol Detail berikon.',
                    'Penyempurnaan tata letak toolbar 2-tier dan tab responsif mobile pada halaman Monitoring Mahasiswa, perapian toolbar Monitoring PBM, pemindahan Revisi Seminar/Sidang & Nilai Sidang ke menu terkait, serta perubahan label Monitoring Bimbingan menjadi Progress Bimbingan di bawah Pengajuan & Bimbingan.',
                ],
                'fixed' => [
                    'Perbaikan error 403 Forbidden saat mahasiswa merevisi judul tugas akhir di dashboard pasca-ACC Seminar UP dengan menyelaraskan aturan otorisasi antara UI, FormRequest, Policy, dan Service (tetap terkunci setelah ACC Sidang final atau status lulus).',
                    'Perbaikan akses 403 Forbidden pada foto absensi MBKM dengan route controller terotorisasi (menggantikan URL langsung /storage), perbaikan kolom supervisor2_id, serta perbaikan ParseError Blade akibat shorthand Alpine @error menjadi x-on:error.',
                    'Perbaikan perhitungan IPK kumulatif Neo Feeder agar dihitung dari Transkrip/KHS (mengambil nilai tertinggi untuk mata kuliah mengulang dan mengabaikan nilai kosong/0), penurunan ukuran batch pagination menjadi 200 baris, pengaktifan gzip, serta batas waktu sinkronisasi aman 72 detik dengan skip KHS sementara guna mencegah 504 Gateway Time-out Cloudflare.',
                    'Perbaikan nama endpoint Neo Feeder realisasi ajar menjadi GetDosenPengajarKelasKuliah (dengan fallback) untuk tab Feeder vs LMS.',
                    'Perbaikan query database pada Dashboard Eksekutif & Alumni (scheduled_at pada sesi bimbingan, created_at pada respon tracer study, dan student_id pada tabel graduations).',
                    'Perbaikan kebocoran atribut HTML pada x-data halaman portal dengan migrasi ke @js(...), serta redirect aman untuk akses GET /logout agar tidak memunculkan error 405 Method Not Allowed.',
                ],
            ],
        ],
        [
            'version' => 'v2.9.0',
            'date' => '8–9 Des 2026',
            'badge' => 'Auth & Keamanan',
            'badge_type' => 'blue',
            'title' => 'Autentikasi Modern (OAuth, OTP WhatsApp & Passkey), Redesain Profil & Audit Keamanan Menyeluruh',
            'sections' => [
                'added' => [
                    'Login & penautan akun (account linking Pola A) menggunakan Google OAuth 2.0 dan GitHub OAuth 2.0.',
                    'Login dan Reset Password menggunakan kode OTP WhatsApp (dilengkapi ikon logo WhatsApp resmi).',
                    'Dukungan WebAuthn Passkey (autentikasi biometrik / kunci perangkat) lengkap dengan pendaftaran dan manajemen passkey di halaman Profil.',
                    'Tata letak split-screen interaktif 3D Constellation Orb beserta bottom stepper dock pada halaman Login & Registrasi desktop.',
                    'Peningkatan fitur importer Excel Repositori Skripsi Fasilkom beserta normalisasi angkatan otomatis dari NPM dan deduplikasi filter dosen pembimbing.',
                ],
                'changed' => [
                    'Redesain menyeluruh halaman Pengaturan Profil menjadi tata letak full-width dengan navigasi tab horizontal bergaya Clean Enterprise (Vercel/Linear) dan baris pengaturan yang rapi.',
                ],
                'fixed' => [
                    'Penggabungan otomatis nama dosen pembimbing duplikat (variasi gelar, huruf besar/kecil, typo, dan fonetik) pada filter Repositori Skripsi disertai pembatalan cache katalog.',
                    'Penyelarasan data angkatan skripsi dengan kode tahun pada NPM mahasiswa.',
                    'Penanganan error transport SMTP secara ramah pada halaman reset password serta penghapusan duplikasi banner status OTP WhatsApp.',
                    'Perbaikan JavaScript SyntaxError (unescaped line break) pada halaman Daftar Skripsi dan seluruh komponen Alpine/JS dengan migrasi penuh ke @js(...).',
                ],
                'security' => [
                    'Audit & remediasi keamanan menyeluruh (41+ temuan di seluruh modul): eliminasi total celah reflected/stored XSS di Blade, Alpine, kalender, repositori, FAQ, dan monitoring.',
                    'Penguatan autentikasi & sesi: aktivasi authenticateSessions(), rotasi remember_token & pencabutan seluruh sesi DB aktif saat reset/ganti password/OTP/deaktivasi akun, password reset acak 12 karakter, validasi status impersonator secara real-time, penghapusan password oracle akun nonaktif, serta penyatuan bucket rate-limit login lintas alias (username, identifier, email).',
                    'Hardening WebAuthn (batas kedalaman & jumlah item CBOR, penolakan crossOrigin) dan konsumsi atomik sekali pakai pada WhatsApp OTP.',
                    'Isolasi RBAC & privasi berkas: menu Backup DB eksklusif Admin (mengecualikan tabel sesi, token reset, cache, & OTP), penghapusan fallback catch-all pada DownloadController, kepemilikan sesi bimbingan ketat per dosen_id, pembatasan pembuatan/hapus SK Pembimbing & parameter ?stamp=, pembatasan unduh SKL & PDF jadwal ujian hanya untuk pihak terkait, pemblokiran enumerasi ucapan ulang tahun, serta pemindahan cache PDF repositori dan arsip ZIP berita acara ke penyimpanan privat (storage/app/private).',
                    'Perlindungan integritas siklus akademik: syarat penilaian lengkap & nilai lulus ≥ 60 sebelum kelulusan/yudisium, penguncian nilai & yudisium pasca-lulus, penguncian revisi yang sudah disetujui (approved), penguncian edit judul pasca-ACC/lulus, penguncian hapus sesi bimbingan non-pending, penyelarasan validasi gelombang aktif (Wave::active()) antara tampilan dan submit mahasiswa, serta proteksi Excel Formula Injection (SafeExcelValueBinder).',
                    'Penguatan endpoint & audit: kewajiban signed URL pada konfirmasi kehadiran bimbingan, redaksi atribut sensitif/terenkripsi pada trait Auditable dan log aktivitas, redaksi gambar TTD mentah pada halaman verifikasi QR publik, proteksi CSRF/Referer pada /clear-cache & halaman 419, pemindahan draft formulir mahasiswa dari localStorage ke sessionStorage, rate-limiting & batas parameter pada cek ketersediaan dosen & laporan bug, serta pemblokiran akses file *.md/AGENTS.md di .htaccess.',
                ],
            ],
        ],
        [
            'version' => 'v2.8.0',
            'date' => '2–4 Des 2026',
            'badge' => 'Dashboard & Analitik',
            'badge_type' => 'blue',
            'title' => 'Roadmap Perjalanan Mahasiswa, Upgrade Dashboard Dosen/Mahasiswa & Observabilitas',
            'sections' => [
                'added' => [
                    'Roadmap Perjalanan Skripsi Mahasiswa beranimasi interaktif menggantikan 3D cube stepper pada Dashboard Mahasiswa.',
                    'Peningkatan Dashboard Mahasiswa: Action Center, kartu status ACC & gelombang aktif, aksi cepat pembimbing, rekomendasi kata kunci riset AI, checklist kelengkapan profil, serta feed logbook terbaru.',
                    'Upgrade widget Dashboard Dosen beserta tombol aksi cepat dan tombol status Tidak Hadir pada tampilan tabel bimbingan.',
                    'Integrasi observabilitas produksi: Cloudflare Web Analytics, Microsoft Clarity, dan Sentry error monitoring yang kompatibel dengan shared hosting.',
                ],
                'changed' => [
                    'Pembaruan animasi grafik Chart.js ke gaya Clean Enterprise Smooth (easeOutQuart, 900ms, scroll-triggered) di seluruh halaman Analitik, Dashboard, dan Monitoring.',
                    'Perapian kontrol aksi pada tampilan tabel bimbingan agar lebih ringkas dan mudah diakses.',
                ],
                'fixed' => [
                    'Perbaikan error 403 pada polling dashboard dosen dan perbaikan null-safety pada notifikasi MentoringRequested.',
                    'Definisi helper isSyncing dan live attendance pada scope Alpine mentoringSchedule.',
                    'Dukungan subdomain regional Sentry CDN loader (seperti js-de.sentry-cdn.com) pada konfigurasi Content Security Policy (CSP).',
                ],
            ],
        ],
        [
            'version' => 'v2.7.0',
            'date' => '27 Nov – 1 Des 2026',
            'badge' => 'Rilis Fitur',
            'badge_type' => 'blue',
            'title' => 'Formulir Digital Seminar/Sidang, Date Picker SIBIMA, Slot Bimbingan Cerdas & Turnstile Modern',
            'sections' => [
                'added' => [
                    'Formulir Pendaftaran Digital Seminar & Sidang Skripsi lengkap dengan cetak PDF resmi otomatis, blok tanda tangan pembimbing terpusat, serta posisi kolom materai presisi.',
                    'Komponen Date Picker SIBIMA seragam (dukungan penuh Light/Dark Mode, penandaan hari Minggu berwarna merah, navigasi bulan/tahun cepat, dan popover anti-terpotong) menggantikan seluruh input tanggal native browser.',
                    'Indikator real-time jadwal bentrok pada pill waktu di halaman Buat & Edit/Reschedule bimbingan (Amber untuk jadwal mahasiswa dengan pembimbing lain, Rose untuk jadwal dosen yang sudah terisi) lengkap dengan banner peringatan rentang terpilih dan panel ringkasan jadwal harian.',
                    'Fitur pembatalan mandiri pendaftaran seminar/sidang bagi mahasiswa agar dapat memperbaiki berkas, serta modal validasi berkas terstruktur untuk Admin/Kaprodi.',
                    'Rincian daftar nama & jam hadir teman bimbingan per slot 30 menit (termasuk jam input manual) dan tombol Lihat Semua Slot pada modal Pilih Jam Kedatangan.',
                ],
                'changed' => [
                    'Audit & peningkatan UI/UX menyeluruh pada 10 halaman pendaftaran dan validasi Seminar & Sidang (mahasiswa & admin), termasuk kartu syarat berkas seimbang, posisi badge gelombang aktif, dan pernyataan kesiapan.',
                    'Penyederhanaan form pengajuan bimbingan mahasiswa: durasi/jam selesai tidak lagi diwajibkan untuk mahasiswa (cukup tanggal & jam mulai tunggal), sementara rentang durasi tetap wajib untuk penjadwalan Dosen, Kaprodi, dan Admin.',
                    'Pelebaran modal Pilih Jam Kedatangan mahasiswa menjadi layout 2 kolom (max-w-3xl) dengan indikator kepadatan antrean per slot.',
                    'Pemindahan tombol Pencarian Cepat (Ctrl + K) di topbar menjadi ikon ringkas di sebelah kiri toggle Dark/Light Mode.',
                    'Peningkatan tampilan Cloudflare Turnstile pada halaman Login & Registrasi ke mode resmi interaction-only dengan Security Status Bar kustom berikon awan Cloudflare dua warna, ikon ceklis verifikasi, sinkronisasi otomatis Light/Dark Mode SIBIMA, dan smart submit button.',
                ],
                'fixed' => [
                    'Perbaikan logika cek bentrok bimbingan: sesi berstatus Selesai, Ditolak, maupun Izin tidak lagi memblokir pengajuan baru, serta penguncian cerdas berbasis slot kedatangan 30 menit agar jam lain pada hari yang sama terbuka untuk pembimbing berbeda.',
                    'Pesan error bentrok bimbingan kini menampilkan detail lengkap (nama dosen, tanggal, rentang/slot waktu, status) beserta tautan langsung ke halaman Daftar Bimbingan pada kotak tips.',
                    'Penghapusan duplikasi baris merah ("sedang memiliki jadwal bimbingan lain") saat mahasiswa sudah terdaftar pada sesi grup dengan dosen & rentang waktu yang sama.',
                    'Perbaikan tombol Akan Hadir dan Izin (tabel bimbingan mahasiswa, dropdown notifikasi, & halaman notifikasi) agar selalu sejajar satu baris dengan tinggi seragam dan teks tidak terpotong.',
                ],
                'security' => [
                    'Penambahan footer verifikasi keaslian dokumen dan kode integritas HMAC pada PDF formulir pendaftaran Seminar & Sidang.',
                    'Pembatasan privasi & RBAC ketat pada endpoint ketersediaan slot bimbingan dan modal jam kedatangan (tidak membocorkan NPM, kontak, topik, maupun judul skripsi mahasiswa lain).',
                ],
                'dependencies' => [
                    'Migrasi integrasi skrip Cloudflare Turnstile ke Explicit Rendering API (render=explicit) dengan lifecycle callback resmi (interaction-only & auto-refresh token).',
                ],
            ],
        ],
        [
            'version' => 'v2.6.0',
            'date' => '19–23 Nov 2026',
            'badge' => 'Keamanan & Performa',
            'badge_type' => 'blue',
            'title' => 'Keamanan Mendalam, Mode Pemeliharaan, Pencarian Cepat & Optimasi Performa',
            'sections' => [
                'added' => [
                    'Fitur Login As (Impersonation) aman untuk Admin & Kaprodi guna meninjau tampilan Mahasiswa/Dosen secara langsung lengkap dengan banner pengingat, tombol kembali ke akun utama, dan audit log.',
                    'Menu Mode Pemeliharaan Sistem (mode Banner & Layar Kunci Penuh 503 beranimasi proyek konstruksi) dengan countdown real-time, filter target peran, kunci sebelum login, dan jalur URL Rahasia.',
                    'Pencarian Cepat Global (Command Palette Ctrl + K) di topbar berbasis hak akses peran (skripsi, mahasiswa, pengguna, dokumen, pustaka, FAQ, & menu) serta perluasan Pusat Bantuan menjadi 32 FAQ.',
                    'Pilihan jam kedatangan mahasiswa (slot interval 30 menit + input manual) pada halaman jadwal maupun konfirmasi cepat dropdown notifikasi.',
                ],
                'changed' => [
                    'Standardisasi penuh antarmuka Clean Enterprise & Mobile Card View responsif di seluruh tabel operasional, penggantian emoji UI ke ikon SVG Heroicons, kontras WCAG AA, kolom nama sticky di layar kecil, serta modularisasi Blade.',
                    'Pembaruan alur jadwal bimbingan: rentang jam selesai pada penjadwalan, reschedule, kalender, dan notifikasi; penyempurnaan kartu jadwal terbaru dosen.',
                    'Optimasi performa menyeluruh: pemangkasan bundle CSS sebesar 80% (1,24 MB → 251 KB), pembersihan 89 MB aset build lawas, eliminasi query N+1 di Dashboard & detail jadwal ujian, indeks cache user online, serta caching analitik & badge sidebar.',
                ],
                'fixed' => [
                    'Penanganan ramah halaman kedaluwarsa (419 Page Expired) lewat redirect otomatis dengan pembaruan token CSRF, refresh token di halaman login, serta jeda polling latar belakang saat tab tersembunyi/idle.',
                    'Perbaikan alur staging tambah mahasiswa susulan saat reschedule agar berjalan atomik bersama pembaruan jadwal.',
                    'Perbaikan filter status gelombang arsip pada dashboard dosen dan mahasiswa.',
                ],
                'security' => [
                    'Audit keamanan menyeluruh (OWASP): pengetatan kontrol akses SK/Surat Tugas, pengajuan skripsi & bimbingan, daftar pengguna online, cek ketersediaan dosen, pemulihan database khusus Admin, serta pembatasan eksposur JSON.',
                    'Perlindungan berlapis: sanitasi tampilan dinamis anti-XSS, validasi ketat skema tautan & avatar, validasi DNS IPv4/IPv6 anti-SSRF, Trusted Proxies Cloudflare, HSTS, rate limiting QR, Turnstile pada registrasi, dan enkripsi sesi.',
                    'Batas sesi idle seragam 60 menit (server & client) dengan modal peringatan hitung mundur 2 menit, tombol perpanjang sesi, sinkronisasi multi-tab, dan auto-logout otomatis.',
                ],
                'dependencies' => [
                    'Lazy-loading library Laravel Echo & Pusher JS (-46% ukuran JavaScript awal) serta sinkronisasi otomatis direktori public/build → build pada skrip build Vite.',
                ],
            ],
        ],
        [
            'version' => 'v2.5.0',
            'date' => '13–18 Nov 2026',
            'badge' => 'Rilis Fitur',
            'badge_type' => 'blue',
            'title' => 'Kartu Bimbingan Digital, Footer & Penyempurnaan UX',
            'sections' => [
                'added' => [
                    'Kartu Bimbingan Digital bergaya kartu pengenal/KTM (sisi depan, kartu kendali 8 sesi, QR verifikasi, & cetak kartu) pada halaman Profil.',
                    'Pengaturan On/Off oleh Kaprodi & Admin untuk widget kapsul melayang (Floating Lapor Bug) pada menu Manajemen Laporan Bug.',
                    'Footer tipis non-intrusif lengkap dengan modal riwayat catatan versi dari v1.0.0 hingga versi terbaru.',
                ],
                'changed' => [
                    'Penyempurnaan tampilan jadwal bimbingan dosen & mahasiswa, logbook bimbingan, daftar mahasiswa bimbingan, dan jadwal penguji seminar/sidang.',
                    'Penyesuaian label pemberi persetujuan "Kaprodi (Bypass ACC)" pada notifikasi WhatsApp & in-app saat Kaprodi/Admin melakukan bypass ACC.',
                ],
            ],
        ],
        [
            'version' => 'v2.4.0',
            'date' => '07–12 Nov 2026',
            'badge' => 'Rilis Fitur',
            'badge_type' => 'blue',
            'title' => 'Stepper 3D Mahasiswa & Papan Ucapan Ulang Tahun',
            'sections' => [
                'added' => [
                    'Visualisasi stepper 3D isometrik tahapan skripsi pada dashboard mahasiswa.',
                    'Papan ucapan ulang tahun civitas akademika di dashboard lengkap dengan pengiriman doa/ucapan & notifikasi WhatsApp.',
                ],
                'changed' => [
                    'Penggunaan ikon Google Meet dan Google Drive pada tautan pertemuan serta berkas draft bimbingan.',
                    'Optimasi query jadwal bimbingan dan penyempurnaan label peran pembimbing/penguji pada ruang diskusi revisi.',
                ],
            ],
        ],
        [
            'version' => 'v2.3.0',
            'date' => '16–31 Okt 2026',
            'badge' => 'UI/UX & Revisi',
            'badge_type' => 'indigo',
            'title' => 'Ruang Revisi 2 Kolom, Penilaian Interaktif & Desain Enterprise',
            'sections' => [
                'added' => [
                    'Ruang revisi seminar & sidang 2 kolom dengan pratinjau dokumen langsung dan status terbaca (read receipt centang dua).',
                    'Builder poin revisi terstruktur, kartu penilaian penguji, ekspor lembar revisi PDF & batch ZIP, serta pengarsipan skripsi otomatis saat kelulusan.',
                    'Broadcast WhatsApp tertarget untuk penguji yang belum mengirimkan catatan revisi.',
                ],
                'changed' => [
                    'Penerapan sistem desain Clean Enterprise pada dashboard 3 peran, logbook, yudisium/SKL, serta navigasi bawah mobile PWA.',
                ],
            ],
        ],
        [
            'version' => 'v2.2.0',
            'date' => '01–15 Okt 2026',
            'badge' => 'Penjadwalan & Performa',
            'badge_type' => 'amber',
            'title' => 'Simulasi Jadwal, Ekspor Massal & Optimasi Performa Global',
            'sections' => [
                'added' => [
                    'Simulasi penjadwalan seminar & sidang otomatis, import jadwal via Excel, cetak batch seluruh ruangan PDF, serta ekspor Word.',
                    'Validasi pendaftaran seminar & sidang dengan modal pratinjau berkas dan ekspor rekap pembayaran PDF/Word.',
                ],
                'changed' => [
                    'Penyatuan menu Mahasiswa Bimbingan & Logbook dosen untuk alur pemantauan yang lebih ringkas.',
                    'Optimasi query N+1, penambahan indeks database, dan pengalihan aset statis ke lokal.',
                ],
                'security' => [
                    'Proteksi anti-ban WhatsApp melalui rate limiting, jeda pengiriman bertahap (staggering), dan circuit breaker.',
                ],
            ],
        ],
        [
            'version' => 'v2.1.0',
            'date' => 'September 2026',
            'badge' => 'Katalog Ilmiah & Analitik',
            'badge_type' => 'blue',
            'title' => 'Pustaka Jurnal AI, PDF Reader Naskah & Widget Lapor Bug',
            'sections' => [
                'added' => [
                    'Katalog Ilmiah terintegrasi (OpenAlex, Jurnal GLOBAL FASILKOM UNSUB, GARUDA, DOAJ, Crossref, Google Scholar) dengan Smart AI Rekomendasi/TL;DR, filter SINTA, dan ekspor sitasi .RIS/Word.',
                    'In-app PDF Reader naskah BAB I–VI dengan zoom, navigasi bab, pencarian teks, dan proteksi mode baca.',
                    'Dashboard Analitik Chart.js, monitoring bimbingan mingguan, pusat dokumen panduan, dan katalog e-book Sistem Informasi.',
                    'Sistem tiket Laporan Bug & Usulan Fitur lengkap dengan widget kapsul melayang serta dukungan logbook untuk 2 dosen pembimbing.',
                ],
                'dependencies' => [
                    'Integrasi Chart.js untuk visualisasi analitik dan layanan API jurnal ilmiah (OpenAlex, Crossref, DOAJ, GARUDA).',
                ],
            ],
        ],
        [
            'version' => 'v2.0.0',
            'date' => 'Juli–Agustus 2026',
            'badge' => 'Rilis Besar v2',
            'badge_type' => 'emerald',
            'title' => 'Modernisasi SIBIMA v2, Real-time Chat & Gateway WhatsApp',
            'sections' => [
                'added' => [
                    'Fitur Chat real-time antar dosen dan mahasiswa lengkap dengan indikator status online.',
                    'Otomatisasi notifikasi WhatsApp via Fonnte dengan manajemen template & pratinjau langsung.',
                    'Pengajuan judul dengan deteksi kemiripan real-time, Kanban board skripsi, Tanda Tangan Digital terenkripsi & QR verifikasi, serta kalender akademik.',
                ],
                'changed' => [
                    'Modernisasi menyeluruh antarmuka SIBIMA v2 lengkap dengan Dark Mode dan sidebar responsif.',
                ],
                'dependencies' => [
                    'Upgrade fondasi ke Laravel 12, Tailwind CSS v4, Vite v7, Alpine.js v3, Laravel Reverb, Laravel Echo, Pusher JS, FullCalendar, dan Simple QrCode.',
                ],
            ],
        ],
        [
            'version' => 'v1.5.0',
            'date' => 'Juni 2026',
            'badge' => 'Rilis Fitur',
            'badge_type' => 'slate',
            'title' => 'Alur Seminar, Sidang Skripsi & Dukungan Mobile',
            'sections' => [
                'added' => [
                    'Manajemen pendaftaran Seminar Proposal, Sidang Akhir, penjadwalan penguji, dan pembuatan berita acara.',
                ],
                'changed' => [
                    'Penyempurnaan tata letak responsif untuk perangkat mobile di seluruh halaman utama.',
                ],
            ],
        ],
        [
            'version' => 'v1.0.0',
            'date' => 'Mei 2026',
            'badge' => 'Rilis Perdana',
            'badge_type' => 'slate',
            'title' => 'Peluncuran Awal Platform SIBIMA FASILKOM UNSUB',
            'sections' => [
                'added' => [
                    'Fondasi sistem manajemen skripsi: pengajuan judul, penjadwalan bimbingan, logbook, dan penilaian sidang.',
                    'Generator SK Pembimbing & Surat Tugas Penguji otomatis dengan Kop Surat resmi dan manajemen pengaturan surat.',
                    'Smart Distribution pembimbing (pemetaan beban bimbingan & topik) serta import/export data Excel.',
                ],
                'security' => [
                    'Proteksi dasar XSS, penyimpanan berkas privat (private storage), dan pencatatan jejak aktivitas (audit trail).',
                ],
                'dependencies' => [
                    'Fondasi paket ekspor & dokumen: Laravel DomPDF, PhpOffice PhpWord, dan Maatwebsite Excel.',
                ],
            ],
        ],
    ],
];
