import { driver } from 'driver.js';
import 'driver.js/dist/driver.css';

const STORAGE_KEY = 'sibima_completed_tours_v1';

/**
 * Resolve the list of completed tour IDs from localStorage.
 * @returns {string[]}
 */
export function getCompletedTours() {
    try {
        const raw = localStorage.getItem(STORAGE_KEY);
        if (!raw) return [];
        const parsed = JSON.parse(raw);
        return Array.isArray(parsed) ? parsed.filter((id) => typeof id === 'string') : [];
    } catch {
        return [];
    }
}

/**
 * Persist a tour ID as completed in localStorage and notify UI listeners.
 * @param {string} tourId
 */
function markTourCompleted(tourId) {
    if (!tourId) return;
    try {
        const current = new Set(getCompletedTours());
        current.add(tourId);
        localStorage.setItem(STORAGE_KEY, JSON.stringify([...current]));
        window.dispatchEvent(new CustomEvent('sibima-tour-updated', { detail: { tourId, completed: [...current] } }));
    } catch {
        // Ignore storage quota or privacy-mode errors gracefully.
    }
}

/**
 * Check whether an element exists in the DOM and is currently visible.
 * @param {string} selector
 * @returns {Element|null}
 */
function findVisibleElement(selector) {
    if (!selector) return null;
    const el = document.querySelector(selector);
    if (!el) return null;
    const rect = el.getBoundingClientRect();
    if (rect.width === 0 && rect.height === 0) return null;
    if (el.offsetParent === null && getComputedStyle(el).position !== 'fixed') return null;
    return el;
}

/**
 * Build steps dynamically based on the active page context.
 * @param {string} tourId
 * @returns {Array<object>}
 */
function getTourSteps(tourId) {
    switch (tourId) {
        // =====================================================
        // DOSEN TOURS (8 TUTORIALS — FULL MENU COVERAGE)
        // =====================================================
        case 'dosen-dashboard':
            return [
                {
                    popover: {
                        title: 'Selamat Datang di Modul Tugas Akhir (Dosen)',
                        description: 'Panduan singkat mengenal seluruh menu bimbingan, surat tugas BKD, jadwal ujian, dan tugas penguji di SIBIMA.',
                    },
                },
                {
                    element: '[data-tour="sidebar-dosen-skripsi"]',
                    popover: {
                        title: 'Menu Dokumentasi, Bimbingan & Ujian',
                        description: 'Akses Mahasiswa Bimbingan (untuk logbook & ACC), Jadwal Bimbingan, Surat Tugas (BKD), Jadwal Ujian Seminar/Sidang, serta Tugas Penguji langsung dari menu ini.',
                        side: 'right',
                        align: 'start',
                    },
                },
                {
                    element: '[data-tour="topbar-help-btn"]',
                    popover: {
                        title: 'Pusat Panduan Interaktif (?)',
                        description: 'Klik ikon tanda tanya kapan saja untuk memulai tutorial halaman aktif atau berpindah langsung ke tutorial fitur dosen lainnya.',
                        side: 'bottom',
                        align: 'end',
                    },
                },
            ];

        case 'dosen-acc-seminar-sidang': {
            if (document.querySelector('[data-tour="logbook-acc-panel"]')) {
                return [
                    {
                        element: '[data-tour="logbook-acc-panel"]',
                        popover: {
                            title: 'Panel Persetujuan Ujian (ACC)',
                            description: 'Di sinilah Anda memberikan persetujuan (ACC) bagi mahasiswa bimbingan agar dapat mendaftar Seminar Proposal maupun Sidang Skripsi.',
                            side: 'bottom',
                            align: 'start',
                        },
                    },
                    {
                        element: '[data-tour="logbook-acc-seminar"]',
                        popover: {
                            title: 'Tombol ACC Seminar (UP)',
                            description: 'Klik tombol ACC SEMINAR setelah bimbingan & draf proposal memenuhi syarat (umumnya minimal 4× bimbingan per pembimbing). Indikator P1/P2 akan menyala hijau saat disetujui.',
                            side: 'bottom',
                            align: 'start',
                        },
                    },
                    {
                        element: '[data-tour="logbook-acc-sidang"]',
                        popover: {
                            title: 'Tombol ACC Sidang Akhir',
                            description: 'Setelah mahasiswa lulus revisi Seminar dan siap sidang (umumnya 8× bimbingan per pembimbing), klik ACC SIDANG untuk membuka akses pendaftaran Sidang Skripsi.',
                            side: 'bottom',
                            align: 'start',
                        },
                    },
                ];
            }

            return [
                {
                    popover: {
                        title: 'Tutorial: Mahasiswa Bimbingan & ACC',
                        description: 'Panduan lengkap memeriksa progres bimbingan, melihat pratinjau cepat riwayat, dan memberikan ACC Seminar Proposal atau Sidang Skripsi.',
                    },
                },
                {
                    element: '[data-tour="theses-dosen-filters"]',
                    popover: {
                        title: 'Filter Mahasiswa Bimbingan',
                        description: 'Gunakan filter peran (Pembimbing 1/2), angkatan, kesehatan bimbingan, atau status kesiapan untuk cepat menemukan mahasiswa yang siap di-ACC.',
                        side: 'bottom',
                        align: 'start',
                    },
                },
                {
                    element: '[data-tour="theses-acc-progress"]',
                    popover: {
                        title: 'Progres & Status ACC',
                        description: 'Pantau jumlah sesi bimbingan selesai serta indikator persetujuan P1/P2 untuk tahap Seminar (UP) maupun Sidang Akhir.',
                        side: 'top',
                        align: 'center',
                    },
                },
                {
                    element: '[data-tour="theses-preview-btn"]',
                    popover: {
                        title: 'Pratinjau Riwayat Cepat',
                        description: 'Klik tombol Pratinjau untuk melihat 3–5 sesi bimbingan terakhir secara cepat tanpa harus meninggalkan halaman daftar.',
                        side: 'left',
                        align: 'center',
                    },
                },
                {
                    element: '[data-tour="theses-logbook-btn"]',
                    popover: {
                        title: 'Buka Logbook untuk Memberi ACC',
                        description: 'Klik tombol Logbook pada baris mahasiswa. Di bagian atas halaman Logbook terdapat tombol ACC SEMINAR dan ACC SIDANG. (Anda juga dapat memutar ulang tur di halaman Logbook.)',
                        side: 'left',
                        align: 'center',
                    },
                },
            ];
        }

        case 'dosen-jadwal-bimbingan': {
            if (document.querySelector('[data-tour="mentoring-form"]')) {
                return [
                    {
                        element: '[data-tour="mentoring-form"]',
                        popover: {
                            title: 'Form Buat Jadwal Bimbingan',
                            description: 'Pilih satu, beberapa, atau seluruh mahasiswa bimbingan sekaligus. Atur tanggal, jam, mode Offline/Online (tautan Meet), lalu simpan — mahasiswa otomatis menerima notifikasi jadwal.',
                            side: 'top',
                            align: 'center',
                        },
                    },
                ];
            }

            return [
                {
                    popover: {
                        title: 'Tutorial: Membuat & Kelola Jadwal Bimbingan',
                        description: 'Pelajari cara membuat sesi bimbingan individu maupun kelompok serta mengelola tampilan jadwal bimbingan Anda.',
                    },
                },
                {
                    element: '[data-tour="mentoring-create-btn"]',
                    popover: {
                        title: 'Tambah Jadwal Baru',
                        description: 'Klik tombol ini untuk membuat sesi bimbingan baru (bisa untuk 1 mahasiswa, beberapa mahasiswa, atau seluruh bimbingan sekaligus).',
                        side: 'bottom',
                        align: 'end',
                    },
                },
                {
                    element: '[data-tour="mentoring-view-toggle"]',
                    popover: {
                        title: 'Ubah Mode Tampilan',
                        description: 'Beralih antara mode Tabel (rinci per baris) dan mode Kartu (dikelompokkan berdasarkan alur waktu sesi).',
                        side: 'bottom',
                        align: 'start',
                    },
                },
                {
                    element: '[data-tour="mentoring-search"]',
                    popover: {
                        title: 'Cari Nama atau Topik',
                        description: 'Temukan jadwal bimbingan dengan cepat berdasarkan nama mahasiswa atau topik pembahasan.',
                        side: 'bottom',
                        align: 'center',
                    },
                },
                {
                    element: '[data-tour="mentoring-guide-btn"]',
                    popover: {
                        title: 'Panduan Lengkap Bimbingan',
                        description: 'Klik tombol Panduan kapan saja untuk melihat alur absensi live, penutupan sesi, dan aturan catatan bimbingan.',
                        side: 'bottom',
                        align: 'end',
                    },
                },
            ];
        }

        case 'dosen-surat-tugas':
            return [
                {
                    popover: {
                        title: 'Tutorial: Surat Tugas Pembimbing (BKD)',
                        description: 'Gunakan menu ini untuk memeriksa daftar mahasiswa bimbingan per periode/SK dan mengunduh Surat Tugas PDF resmi untuk kebutuhan BKD atau SISTER.',
                    },
                },
                {
                    element: '[data-tour="surat-tugas-banner"]',
                    popover: {
                        title: 'Informasi Dosen & Keperluan BKD',
                        description: 'Pastikan identitas dosen (Nama & NIDN) sudah sesuai sebelum mencetak dokumen Surat Tugas.',
                        side: 'bottom',
                        align: 'center',
                    },
                },
                {
                    element: '[data-tour="surat-tugas-content"]',
                    popover: {
                        title: 'Pilih Periode & Cetak PDF',
                        description: 'Pilih periode atau SK pembimbing, periksa daftar mahasiswa yang tercantum, lalu klik cetak untuk mengunduh PDF Surat Tugas resmi.',
                        side: 'top',
                        align: 'center',
                    },
                },
            ];

        case 'dosen-jadwal-seminar':
            return [
                {
                    popover: {
                        title: 'Tutorial: Jadwal Ujian Seminar Proposal',
                        description: 'Pantau seluruh jadwal Seminar Proposal yang melibatkan Anda sebagai Pembimbing maupun Penguji.',
                    },
                },
                {
                    element: '[data-tour="seminar-schedule-tabs"]',
                    popover: {
                        title: 'Filter Status Waktu Jadwal',
                        description: 'Gunakan tab Mendatang, Hari Ini, atau Riwayat untuk menyaring sesi ujian sesuai kebutuhan Anda.',
                        side: 'bottom',
                        align: 'start',
                    },
                },
                {
                    element: '[data-tour="seminar-schedule-content"]',
                    popover: {
                        title: 'Rincian Ruang, Waktu & Ekspor PDF',
                        description: 'Lihat jam pelaksanaan, ruangan/tautan Google Meet, peran Anda, daftar mahasiswa, serta unduh jadwal/berita acara dalam format PDF.',
                        side: 'top',
                        align: 'center',
                    },
                },
            ];

        case 'dosen-jadwal-sidang':
            return [
                {
                    popover: {
                        title: 'Tutorial: Jadwal Ujian Sidang Skripsi',
                        description: 'Pantau seluruh jadwal Sidang Skripsi yang melibatkan Anda sebagai Pembimbing maupun Dewan Penguji.',
                    },
                },
                {
                    element: '[data-tour="defense-schedule-tabs"]',
                    popover: {
                        title: 'Filter Status Waktu Jadwal',
                        description: 'Gunakan tab Mendatang, Hari Ini, atau Riwayat untuk melihat sesi sidang dengan cepat.',
                        side: 'bottom',
                        align: 'start',
                    },
                },
                {
                    element: '[data-tour="defense-schedule-content"]',
                    popover: {
                        title: 'Rincian Ruang, Waktu & Ekspor PDF',
                        description: 'Lihat tanggal, jam, ruangan/tautan Google Meet, peran dewan penguji, serta tombol cetak jadwal atau berita acara PDF.',
                        side: 'top',
                        align: 'center',
                    },
                },
            ];

        case 'dosen-penguji-seminar': {
            if (document.querySelector('[data-tour="examiner-grading-form"]')) {
                return [
                    {
                        element: '[data-tour="examiner-workflow-tabs"]',
                        popover: {
                            title: 'Navigasi Revisi & Penilaian Seminar',
                            description: 'Berpindah cepat antara tab Catatan & Lembar Revisi dan Formulir Penilaian Seminar untuk mahasiswa ini.',
                            side: 'bottom',
                            align: 'start',
                        },
                    },
                    {
                        element: '[data-tour="examiner-grading-form"]',
                        popover: {
                            title: 'Formulir Penilaian Seminar',
                            description: 'Isi 3 komponen nilai: Presentasi (25%), Penguasaan/Penjelasan (40%), dan Penulisan (35%). Anda bisa memakai tombol preset angka cepat — nilai akhir terhitung otomatis sebelum disimpan.',
                            side: 'top',
                            align: 'center',
                        },
                    },
                ];
            }

            if (document.querySelector('[data-tour="examiner-revision-detail"]')) {
                return [
                    {
                        element: '#revision-messages-container',
                        popover: {
                            title: 'Thread Catatan & Perbaikan Mahasiswa',
                            description: 'Pantau seluruh riwayat catatan revisi yang Anda berikan beserta balasan dan tautan perbaikan dari mahasiswa di area ini.',
                            side: 'top',
                            align: 'center',
                        },
                    },
                    {
                        element: '[data-tour="examiner-revision-form"]',
                        popover: {
                            title: 'Tulis Catatan Revisi (Poin / Paragraf)',
                            description: 'Pilih mode Poin (daftar berurutan) atau Paragraf bebas, tambahkan tautan file/Google Drive jika perlu, lalu klik Kirim Feedback.',
                            side: 'top',
                            align: 'center',
                        },
                    },
                    {
                        element: '[data-tour="examiner-revision-actions"]',
                        popover: {
                            title: 'Kirim Feedback atau ACC Revisi Final',
                            description: 'Gunakan tombol Kirim Feedback untuk mengirim catatan perbaikan, atau klik Revisi Selesai / Setujui Tanpa Revisi apabila perbaikan mahasiswa sudah sesuai (ACC final).',
                            side: 'top',
                            align: 'end',
                        },
                    },
                ];
            }

            return [
                {
                    popover: {
                        title: 'Tutorial: Memberikan Revisi & Nilai Seminar',
                        description: 'Panduan langkah demi langkah untuk memilih mahasiswa seminar, memberikan catatan revisi, menyetujui revisi (ACC), serta menginput nilai seminar.',
                    },
                },
                {
                    element: '[data-tour="examiner-wave-filter"]',
                    popover: {
                        title: 'Filter Gelombang Seminar',
                        description: 'Pilih gelombang seminar aktif atau riwayat gelombang sebelumnya untuk melihat daftar mahasiswa yang Anda uji.',
                        side: 'bottom',
                        align: 'end',
                    },
                },
                {
                    element: '[data-tour="examiner-search"]',
                    popover: {
                        title: 'Cari Mahasiswa',
                        description: 'Cari mahasiswa berdasarkan nama, NPM, atau judul skripsi.',
                        side: 'bottom',
                        align: 'start',
                    },
                },
                {
                    element: '[data-tour="examiner-revision-btn"]',
                    popover: {
                        title: 'Klik Catatan Revisi',
                        description: 'Klik tombol Catatan Revisi untuk membuka halaman detail tempat Anda menulis poin revisi, memberi ACC revisi, maupun beralih ke Formulir Penilaian.',
                        side: 'left',
                        align: 'center',
                    },
                },
            ];
        }

        case 'dosen-nilai-sidang': {
            if (document.querySelector('[data-tour="examiner-grading-form"]')) {
                return [
                    {
                        element: '[data-tour="examiner-workflow-tabs"]',
                        popover: {
                            title: 'Navigasi Penilaian & Revisi Sidang',
                            description: 'Gunakan tab ini untuk berpindah cepat antara Formulir Penilaian dan Catatan & Lembar Revisi mahasiswa.',
                            side: 'bottom',
                            align: 'start',
                        },
                    },
                    {
                        element: '[data-tour="examiner-grading-form"]',
                        popover: {
                            title: 'Input Nilai Sidang Skripsi',
                            description: 'Masukkan 3 komponen nilai: Presentasi (25%), Penguasaan/Penjelasan (40%), dan Penulisan (35%) menggunakan input manual atau preset angka cepat. Total nilai dan huruf mutu dihitung otomatis — klik simpan saat selesai.',
                            side: 'top',
                            align: 'center',
                        },
                    },
                ];
            }

            return [
                {
                    popover: {
                        title: 'Tutorial: Input Nilai Sidang Skripsi',
                        description: 'Panduan cepat menemukan mahasiswa sidang yang Anda uji dan mengisi nilai Sidang Skripsi.',
                    },
                },
                {
                    element: '[data-tour="examiner-wave-filter"]',
                    popover: {
                        title: 'Filter Gelombang Sidang',
                        description: 'Pilih gelombang sidang aktif atau riwayat gelombang sebelumnya.',
                        side: 'bottom',
                        align: 'end',
                    },
                },
                {
                    element: '[data-tour="examiner-search"]',
                    popover: {
                        title: 'Cari Mahasiswa Sidang',
                        description: 'Cari mahasiswa berdasarkan nama, NPM, atau judul skripsi.',
                        side: 'bottom',
                        align: 'start',
                    },
                },
                {
                    element: '[data-tour="examiner-grading-btn"]',
                    popover: {
                        title: 'Klik Tombol Input Nilai',
                        description: 'Klik tombol Input Nilai pada baris mahasiswa untuk membuka formulir penilaian 3 komponen (Presentasi, Penguasaan, Penulisan).',
                        side: 'left',
                        align: 'center',
                    },
                },
            ];
        }

        case 'dosen-revisi-sidang':
        case 'dosen-penguji-sidang': {
            if (document.querySelector('[data-tour="examiner-revision-detail"]')) {
                return [
                    {
                        element: '[data-tour="examiner-workflow-tabs"]',
                        popover: {
                            title: 'Navigasi Revisi & Penilaian Sidang',
                            description: 'Beralih cepat antara Catatan & Lembar Revisi dan Formulir Penilaian Sidang dari tab ini.',
                            side: 'bottom',
                            align: 'start',
                        },
                    },
                    {
                        element: '#revision-messages-container',
                        popover: {
                            title: 'Thread Catatan & Balasan Revisi',
                            description: 'Tinjau seluruh poin revisi pasca-sidang dan balasan/tautan perbaikan yang dikirim mahasiswa.',
                            side: 'top',
                            align: 'center',
                        },
                    },
                    {
                        element: '[data-tour="examiner-revision-form"]',
                        popover: {
                            title: 'Tulis Catatan Revisi Sidang',
                            description: 'Pilih mode Poin atau Paragraf untuk menuliskan perbaikan naskah skripsi, lalu lampirkan link berkas bila diperlukan.',
                            side: 'top',
                            align: 'center',
                        },
                    },
                    {
                        element: '[data-tour="examiner-revision-actions"]',
                        popover: {
                            title: 'Kirim Feedback atau ACC Revisi Final',
                            description: 'Klik Kirim Feedback untuk mengirim catatan, atau klik Revisi Selesai / Setujui Tanpa Revisi jika seluruh perbaikan pasca-sidang sudah tuntas.',
                            side: 'top',
                            align: 'end',
                        },
                    },
                ];
            }

            return [
                {
                    popover: {
                        title: 'Tutorial: Memberikan Revisi Sidang',
                        description: 'Panduan lengkap memberikan catatan revisi pasca-sidang, memantau balasan perbaikan mahasiswa, dan memberikan ACC revisi akhir.',
                    },
                },
                {
                    element: '[data-tour="examiner-wave-filter"]',
                    popover: {
                        title: 'Filter Gelombang Sidang',
                        description: 'Pilih gelombang sidang aktif atau riwayat gelombang sebelumnya untuk melihat daftar mahasiswa yang Anda uji.',
                        side: 'bottom',
                        align: 'end',
                    },
                },
                {
                    element: '[data-tour="examiner-search"]',
                    popover: {
                        title: 'Cari Mahasiswa',
                        description: 'Cari mahasiswa berdasarkan nama, NPM, atau judul skripsi.',
                        side: 'bottom',
                        align: 'start',
                    },
                },
                {
                    element: '[data-tour="examiner-revision-btn"]',
                    popover: {
                        title: 'Klik Tombol Revisi',
                        description: 'Klik tombol Revisi pada baris mahasiswa untuk membuka thread catatan perbaikan, mengirim feedback, dan menyetujui revisi akhir.',
                        side: 'left',
                        align: 'center',
                    },
                },
            ];
        }

        // =====================================================
        // MAHASISWA TOURS (9 TUTORIALS — FULL MENU COVERAGE)
        // =====================================================
        case 'mhs-alur-skripsi':
            return [
                {
                    popover: {
                        title: 'Selamat Datang di Modul Tugas Akhir',
                        description: 'Mari kenali secara singkat 6 tahapan skripsi dan lokasi panduan interaktif di SIBIMA.',
                    },
                },
                {
                    element: '[data-tour="sidebar-tahapan-skripsi"]',
                    popover: {
                        title: '6 Tahapan Skripsi Anda',
                        description: 'Ikuti alur berurutan mulai dari (1) Pengajuan Judul, (2) Pendaftaran Seminar, (3) Revisi Seminar, (4) Pendaftaran Sidang, (5) Revisi Sidang, hingga (6) Yudisium & SKL. Tahap yang selesai akan ditandai hijau.',
                        side: 'right',
                        align: 'start',
                    },
                },
                {
                    element: '[data-tour="sidebar-aktivitas-bimbingan"]',
                    popover: {
                        title: 'Aktivitas & Bimbingan',
                        description: 'Gunakan menu Jadwal Bimbingan untuk konfirmasi kehadiran sesi, serta Logbook Bimbingan untuk memantau progres bimbingan dan status ACC pembimbing.',
                        side: 'right',
                        align: 'center',
                    },
                },
                {
                    element: '[data-tour="topbar-help-btn"]',
                    popover: {
                        title: 'Pusat Panduan Interaktif (?)',
                        description: 'Kapan pun Anda bingung, klik ikon tanda tanya ini untuk memulai ulang tutorial halaman aktif atau memilih panduan tugas lainnya.',
                        side: 'bottom',
                        align: 'end',
                    },
                },
            ];

        case 'mhs-pengajuan-judul': {
            if (document.querySelector('[data-tour="thesis-create-form"]')) {
                return [
                    {
                        popover: {
                            title: 'Tutorial: 1. Pengajuan Judul Skripsi',
                            description: 'Tahap pertama adalah mengajukan rencana judul skripsi Anda agar dapat diverifikasi dan ditetapkan dosen pembimbingnya oleh Kaprodi.',
                        },
                    },
                    {
                        element: '[data-tour="thesis-create-form"]',
                        popover: {
                            title: 'Form Pengajuan & Cek Kemiripan Otomatis',
                            description: 'Isi judul rencana skripsi Anda — sistem akan otomatis memeriksa kemiripan dengan judul yang sudah ada. Lengkapi bidang/topik lalu kirim pengajuan.',
                            side: 'top',
                            align: 'center',
                        },
                    },
                ];
            }

            return [
                {
                    popover: {
                        title: 'Tahap 1: Pengajuan Judul (Sudah Selesai)',
                        description: 'Anda sudah mengajukan judul skripsi. Judul aktif, bidang penelitian, serta nama Pembimbing 1 & 2 dapat dipantau langsung melalui Dashboard atau halaman Logbook Bimbingan. Lanjutkan ke menu Jadwal & Logbook untuk memulai bimbingan.',
                    },
                },
            ];
        }

        case 'mhs-jadwal-bimbingan':
            return [
                {
                    popover: {
                        title: 'Tutorial: Konfirmasi Jadwal Bimbingan',
                        description: 'Lihat jadwal bimbingan yang dibuat oleh Dosen Pembimbing Anda, lakukan konfirmasi kehadiran atau ajukan izin jika berhalangan.',
                    },
                },
                {
                    element: '[data-tour="student-mentoring-content"]',
                    popover: {
                        title: 'Daftar Sesi & Presensi Bimbingan',
                        description: 'Filter sesi aktif atau riwayat selesai, pilih jam kedatangan saat hadir (Offline) atau gabung tautan rapat (Online), lalu pantau status kehadiran Anda hingga sesi ditandai selesai.',
                        side: 'top',
                        align: 'center',
                    },
                },
            ];

        case 'mhs-logbook-acc':
            return [
                {
                    popover: {
                        title: 'Tutorial: Logbook & Status ACC',
                        description: 'Pantau jumlah bimbingan yang sudah tercatat bersama Pembimbing 1 & 2 serta progres kelayakan Seminar Proposal dan Sidang Skripsi.',
                    },
                },
                {
                    element: '[data-tour="student-logbook-summary"]',
                    popover: {
                        title: 'Ringkasan Progres & Pembimbing',
                        description: 'Di kartu ini Anda dapat melihat judul skripsi aktif, rasio sesi bimbingan (target Seminar & Sidang), serta status persetujuan (ACC) dari Pembimbing 1 dan Pembimbing 2.',
                        side: 'bottom',
                        align: 'center',
                    },
                },
            ];

        case 'mhs-daftar-seminar':
            return [
                {
                    popover: {
                        title: 'Tutorial: 2. Pendaftaran Seminar Proposal',
                        description: 'Cek seluruh syarat kelayakan Seminar Proposal (judul, minimal bimbingan, ACC P1 & P2, dan gelombang aktif) lalu unggah berkas pendaftaran.',
                    },
                },
                {
                    element: '[data-tour="student-seminar-content"]',
                    popover: {
                        title: 'Kelayakan, Formulir & Berkas Fisik',
                        description: 'Jika semua syarat terpenuhi, isi formulir digital dan tautan dokumen. Setelah dikirim, cetak Formulir PDF, tempel Materai 10.000, tanda tangani, dan serahkan ke BAAK.',
                        side: 'top',
                        align: 'center',
                    },
                },
            ];

        case 'mhs-revisi-seminar':
            return [
                {
                    popover: {
                        title: 'Tutorial: 3. Revisi Hasil Seminar',
                        description: 'Setelah Seminar Proposal dilaksanakan, selesaikan seluruh catatan perbaikan dari Penguji 1 dan Penguji 2 sebelum mendaftar Sidang Skripsi.',
                    },
                },
                {
                    element: '[data-tour="student-seminar-revision-header"]',
                    popover: {
                        title: 'Ringkasan Progres ACC Revisi',
                        description: 'Pantau jadwal seminar dan persentase persetujuan (ACC) dari kedua penguji pada kartu ringkasan ini.',
                        side: 'bottom',
                        align: 'center',
                    },
                },
                {
                    element: '[data-tour="student-seminar-revision-content"]',
                    popover: {
                        title: 'Balas Revisi & Cetak Lembar Persetujuan',
                        description: 'Buka detail setiap penguji untuk membaca catatan perbaikan, mengirim balasan/tautan revisi, dan mencetak lembar revisi PDF setelah disetujui.',
                        side: 'top',
                        align: 'center',
                    },
                },
            ];

        case 'mhs-daftar-sidang':
            return [
                {
                    popover: {
                        title: 'Tutorial: 4. Pendaftaran Sidang Skripsi',
                        description: 'Pastikan Anda sudah menyelesaikan revisi Seminar, memenuhi jumlah bimbingan, dan mendapat ACC Sidang dari kedua pembimbing.',
                    },
                },
                {
                    element: '[data-tour="student-defense-content"]',
                    popover: {
                        title: 'Formulir & Berkas Fisik Sidang',
                        description: 'Periksa daftar kelayakan dan lengkapi tautan berkas wajib. Jangan lupa persyaratan fisik: Formulir PDF bermaterai 10.000, Pas Photo, Map, dan Sumbangan 4 Buku (2 Perpustakaan Fakultas & 2 Perpustakaan Universitas).',
                        side: 'top',
                        align: 'center',
                    },
                },
            ];

        case 'mhs-revisi-sidang':
            return [
                {
                    popover: {
                        title: 'Tutorial: 5. Revisi Hasil Sidang',
                        description: 'Tindak lanjuti seluruh catatan perbaikan naskah skripsi dari dewan penguji dan pembimbing pasca-sidang.',
                    },
                },
                {
                    element: '[data-tour="student-defense-revision-header"]',
                    popover: {
                        title: 'Ringkasan Progres ACC Sidang',
                        description: 'Pantau status dan persentase persetujuan revisi dari dewan penguji sebelum melanjutkan ke tahap Yudisium.',
                        side: 'bottom',
                        align: 'center',
                    },
                },
                {
                    element: '[data-tour="student-defense-revision-content"]',
                    popover: {
                        title: 'Unggah Perbaikan & Cetak Lembar Revisi',
                        description: 'Buka detail catatan tiap penguji, kirim perbaikan/balasan, dan unduh PDF bukti revisi setelah seluruh penguji memberikan ACC.',
                        side: 'top',
                        align: 'center',
                    },
                },
            ];

        case 'mhs-yudisium-skl':
            return [
                {
                    popover: {
                        title: 'Tutorial: 6. Yudisium & SKL Digital',
                        description: 'Tahap akhir sebelum kelulusan: lengkapi syarat bebas tanggungan, berkas fisik, dan pengajuan yudisium untuk memperoleh SKL Digital.',
                    },
                },
                {
                    element: '[data-tour="student-graduation-content"]',
                    popover: {
                        title: 'Syarat Kelayakan, Berkas & Unduh SKL',
                        description: 'Periksa status kelayakan yudisium, serahkan berkas fisik (Hardcover, Surat Bebas Perpustakaan & Lab, CD Program), unggah dokumen digital, lalu unduh SKL PDF setelah disetujui.',
                        side: 'top',
                        align: 'center',
                    },
                },
            ];

        default:
            return [];
    }
}

let activeDriver = null;

/**
 * Start a guided interactive walkthrough by tour ID.
 * @param {string} tourId
 */
export function startTour(tourId) {
    const rawSteps = getTourSteps(tourId);
    if (!rawSteps.length) return;

    const validSteps = rawSteps.filter((step) => {
        if (!step.element) return true;
        return findVisibleElement(step.element) !== null;
    });

    if (!validSteps.length) return;

    if (activeDriver) {
        try {
            activeDriver.destroy();
        } catch {
            // Ignore cleanup errors.
        }
        activeDriver = null;
    }

    activeDriver = driver({
        showProgress: true,
        progressText: 'Langkah {{current}} dari {{total}}',
        nextBtnText: 'Lanjut →',
        prevBtnText: '← Kembali',
        doneBtnText: 'Selesai',
        popoverClass: 'sibima-tour-popover',
        overlayOpacity: 0.55,
        stagePadding: 8,
        stageRadius: 12,
        allowClose: true,
        animate: true,
        steps: validSteps,
        onDestroyed: () => {
            markTourCompleted(tourId);
            activeDriver = null;
        },
    });

    activeDriver.drive();
}

/**
 * Initialize global tour helpers and handle cross-page `?tour=` auto-launch.
 */
export function initSkripsiTour() {
    window.sibimaStartTour = startTour;
    window.sibimaGetCompletedTours = getCompletedTours;

    const launchFromQuery = () => {
        const params = new URLSearchParams(window.location.search);
        const tourId = params.get('tour');
        if (!tourId) return;
        if (!getTourSteps(tourId).length) return;

        params.delete('tour');
        const nextQuery = params.toString();
        const nextUrl = `${window.location.pathname}${nextQuery ? `?${nextQuery}` : ''}${window.location.hash}`;
        window.history.replaceState({}, '', nextUrl);

        setTimeout(() => {
            startTour(tourId);
        }, 350);
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', launchFromQuery, { once: true });
    } else {
        launchFromQuery();
    }
}
