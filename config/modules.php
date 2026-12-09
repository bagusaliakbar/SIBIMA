<?php

return [
    'default' => 'skripsi',

    'items' => [
        'perwalian' => [
            'key' => 'perwalian',
            'name' => 'Perwalian Akademik',
            'short_name' => 'Perwalian PA',
            'tagline' => 'Dosen Wali & Evaluasi Semester',
            'description' => 'Konsultasi rencana studi, catatan perkembangan IPS/IPK, persetujuan PA, dan Kartu Kendali Perwalian per semester.',
            'route' => 'perwalian.index',
            'badge' => 'Coming Soon',
            'accent' => 'blue',
            'is_available' => false,
            'roles' => ['mahasiswa', 'dosen', 'kaprodi', 'admin'],
        ],
        'mbkm' => [
            'key' => 'mbkm',
            'name' => 'MBKM & Praktik Kerja',
            'short_name' => 'MBKM & KP',
            'tagline' => '8 BKP Kemendikbudristek & KP',
            'description' => 'Pengajuan 8 kegiatan MBKM & Kerja Praktik, bimbingan dosen dan pembimbing lapangan/mitra, logbook, hingga konversi SKS.',
            'route' => 'mbkm.index',
            'badge' => 'Coming Soon',
            'accent' => 'emerald',
            'is_available' => false,
            'roles' => ['mahasiswa', 'dosen', 'kaprodi', 'admin', 'mitra'],
        ],
        'skripsi' => [
            'key' => 'skripsi',
            'name' => 'Bimbingan Tugas Akhir',
            'short_name' => 'Tugas Akhir',
            'tagline' => 'Proposal, Seminar, Sidang & SKL',
            'description' => 'Pengajuan judul, bimbingan terstruktur, validasi Seminar UP dan Sidang Skripsi, revisi penguji, hingga Yudisium & SKL.',
            'route' => 'dashboard',
            'badge' => 'Produksi v2.9',
            'accent' => 'orange',
            'is_available' => true,
            'roles' => ['mahasiswa', 'dosen', 'kaprodi', 'admin'],
        ],
    ],

    'mbkm_programs' => [
        ['code' => 'magang', 'name' => 'Magang / Praktik Kerja', 'desc' => 'KP reguler maupun MSIB di perusahaan, instansi, atau startup mitra.'],
        ['code' => 'studi_independen', 'name' => 'Studi / Proyek Independen', 'desc' => 'Pengembangan produk/kompetensi terstruktur bersama mitra penyelenggara.'],
        ['code' => 'pertukaran_mahasiswa', 'name' => 'Pertukaran Mahasiswa', 'desc' => 'Perkuliahan lintas perguruan tinggi dalam negeri maupun luar negeri.'],
        ['code' => 'asistensi_mengajar', 'name' => 'Asistensi Mengajar / Kampus Mengajar', 'desc' => 'Pendampingan pembelajaran di satuan pendidikan formal.'],
        ['code' => 'riset', 'name' => 'Penelitian atau Riset', 'desc' => 'Riset kolaboratif bersama dosen pembimbing atau lembaga riset.'],
        ['code' => 'proyek_kemanusiaan', 'name' => 'Proyek Kemanusiaan', 'desc' => 'Program sosial, tanggap bencana, dan pemberdayaan masyarakat.'],
        ['code' => 'wirausaha', 'name' => 'Kegiatan Wirausaha', 'desc' => 'Inkubasi bisnis digital atau rintisan usaha berbasis teknologi.'],
        ['code' => 'kkn_tematik', 'name' => 'Membangun Desa / KKN Tematik', 'desc' => 'Pengabdian dan penerapan solusi teknologi informasi di desa mitra.'],
    ],
];
