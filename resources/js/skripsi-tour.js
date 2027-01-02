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
        // DOSEN TOURS
        // =====================================================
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
                        title: 'Tutorial: ACC Seminar & Sidang',
                        description: 'Panduan singkat cara memeriksa progres bimbingan dan memberikan ACC Seminar Proposal atau Sidang Skripsi untuk mahasiswa bimbingan Anda.',
                    },
                },
                {
                    element: '[data-tour="theses-dosen-filters"]',
                    popover: {
                        title: 'Filter Mahasiswa Bimbingan',
                        description: 'Gunakan filter peran (Pembimbing 1/2), angkatan, atau status kesiapan untuk cepat menemukan mahasiswa yang siap di-ACC.',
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
                    element: '[data-tour="theses-logbook-btn"]',
                    popover: {
                        title: 'Buka Logbook untuk Memberi ACC',
                        description: 'Klik tombol Logbook pada baris mahasiswa. Di bagian atas halaman Logbook terdapat tombol ACC SEMINAR dan ACC SIDANG. (Anda juga dapat memulai ulang tur di halaman Logbook.)',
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

        case 'dosen-penguji-seminar':
            return [
                {
                    popover: {
                        title: 'Tutorial: Penguji Seminar Proposal',
                        description: 'Kelola penilaian, catatan revisi, berita acara, dan persetujuan revisi mahasiswa pada ujian Seminar Proposal.',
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
                    element: '[data-tour="examiner-list"]',
                    popover: {
                        title: 'Daftar Mahasiswa Ujian',
                        description: 'Pada setiap baris/kartu mahasiswa, Anda dapat membuka berkas skripsi, mengisi nilai, memberi catatan revisi, dan menyetujui revisi (ACC) hingga selesai.',
                        side: 'top',
                        align: 'center',
                    },
                },
            ];

        case 'dosen-penguji-sidang':
            return [
                {
                    popover: {
                        title: 'Tutorial: Penguji Sidang Skripsi',
                        description: 'Kelola penilaian akhir, catatan revisi pasca-sidang, berita acara, dan persetujuan revisi mahasiswa.',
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
                    element: '[data-tour="examiner-list"]',
                    popover: {
                        title: 'Daftar Mahasiswa Sidang',
                        description: 'Buka dokumen naskah, input nilai sidang, kelola tanya-jawab revisi, dan berikan ACC revisi akhir dari daftar ini.',
                        side: 'top',
                        align: 'center',
                    },
                },
            ];

        // =====================================================
        // MAHASISWA TOURS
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
                        title: 'Tutorial: Pendaftaran Seminar Proposal',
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

        case 'mhs-daftar-sidang':
            return [
                {
                    popover: {
                        title: 'Tutorial: Pendaftaran Sidang Skripsi',
                        description: 'Pastikan Anda sudah menyelesaikan revisi Seminar, memenuhi jumlah bimbingan, dan mendapat ACC Sidang dari kedua pembimbing.',
                    },
                },
                {
                    element: '[data-tour="student-defense-content"]',
                    popover: {
                        title: 'Formulir & Persyaratan Sidang',
                        description: 'Periksa daftar kelayakan, lengkapi biodata serta seluruh tautan berkas wajib, lalu cetak Formulir PDF bermaterai untuk diserahkan ke BAAK bersama berkas fisik lainnya.',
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
