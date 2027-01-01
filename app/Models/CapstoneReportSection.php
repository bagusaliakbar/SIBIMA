<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CapstoneReportSection extends Model
{
    public const STATUS_DRAFT = 'draft';
    public const STATUS_READY = 'ready';
    public const STATUS_REVISION = 'revision';
    public const STATUS_APPROVED = 'approved';

    public const STATUSES = [
        self::STATUS_DRAFT => 'Draft',
        self::STATUS_READY => 'Siap Review',
        self::STATUS_REVISION => 'Perlu Revisi',
        self::STATUS_APPROVED => 'Disetujui',
    ];

    public const AUTO_GENERATED_SECTIONS = [
        'cover',
        'lembar_pengesahan',
        'daftar_isi',
        'daftar_gambar',
        'daftar_tabel',
    ];

    public const SECTIONS = [
        'cover' => [
            'code' => 'Cover',
            'title' => 'Cover',
            'short_title' => 'Halaman Sampul',
            'auto_generated' => true,
            'hints' => [
                'Otomatis terisi dari judul proyek, logo Universitas Subang, daftar anggota & peran, serta periode akademik',
                'Anda dapat langsung merapikan tata letak, ukuran logo, atau teks sampul di editor ini',
                'Gunakan tombol "Sinkronkan Ulang Otomatis" jika ingin memuat ulang dari data terbaru kelompok',
            ],
            'starter_html' => '',
        ],
        'lembar_pengesahan' => [
            'code' => 'Pengesahan',
            'title' => 'Lembar Pengesahan',
            'short_title' => 'Lembar Pengesahan',
            'auto_generated' => true,
            'hints' => [
                'Otomatis memuat pernyataan pengesahan, tanggal, Dosen Pembimbing, Ketua Program Studi, dan NIDN',
                'Anda dapat menyesuaikan redaksi kalimat atau merapikan posisi tabel tanda tangan langsung di sini',
            ],
            'starter_html' => '',
        ],
        'abstrak' => [
            'code' => 'Abstrak',
            'title' => 'Abstrak dan Kata Kunci',
            'short_title' => 'Abstrak & Kata Kunci',
            'hints' => [
                'Ringkasan singkat latar belakang dan permasalahan yang diangkat (Bahasa Indonesia)',
                'Tujuan dan metode pengembangan sistem / aplikasi',
                'Hasil utama dan manfaat yang dicapai',
                'Cantumkan 3–5 kata kunci relevan (dipisahkan koma)',
            ],
            'starter_html' => '<p>Tuliskan ringkasan keseluruhan laporan Capstone Project (150–250 kata) dalam Bahasa Indonesia yang mencakup latar belakang permasalahan, tujuan pengembangan, metode/teknologi yang digunakan, serta hasil utama sistem.</p>',
        ],
        'abstract_en' => [
            'code' => 'Abstract',
            'title' => 'Abstract and Keyword',
            'short_title' => 'Abstract & Keyword',
            'hints' => [
                'English summary of background, problem statement, and objectives',
                'Methodology, system development approach, and technologies used',
                'Key results and expected impact',
                'Provide 3–5 relevant keywords (comma-separated)',
            ],
            'starter_html' => '<p>Write an English summary of the Capstone Project report (150–250 words) covering the background, objectives, development methodology/technologies, and main results of the system.</p>',
        ],
        'daftar_isi' => [
            'code' => 'Daftar Isi',
            'title' => 'Daftar Isi',
            'short_title' => 'Daftar Isi',
            'auto_generated' => true,
            'hints' => [
                'Otomatis memuat urutan seluruh bagian laporan resmi dari Cover hingga Lampiran',
                'Klik "Sinkronkan Ulang Otomatis" jika ada perubahan struktur atau ingin mereset tampilan',
            ],
            'starter_html' => '',
        ],
        'daftar_gambar' => [
            'code' => 'Daftar Gambar',
            'title' => 'Daftar Gambar',
            'short_title' => 'Daftar Gambar',
            'auto_generated' => true,
            'hints' => [
                'Otomatis mengumpulkan seluruh keterangan gambar (figcaption) dari BAB I hingga Lampiran',
                'Anda dapat menambahkan nomor halaman atau merapikan penamaan gambar langsung di sini',
            ],
            'starter_html' => '',
        ],
        'daftar_tabel' => [
            'code' => 'Daftar Tabel',
            'title' => 'Daftar Tabel (Jika Ada)',
            'short_title' => 'Daftar Tabel',
            'auto_generated' => true,
            'hints' => [
                'Otomatis mendeteksi tabel dari BAB I hingga Lampiran beserta Logbook & Milestone',
                'Sesuaikan judul masing-masing tabel agar rapi saat dicetak PDF maupun Word',
            ],
            'starter_html' => '',
        ],
        'bab_1' => [
            'code' => 'BAB I',
            'title' => 'BAB I Pendahuluan',
            'short_title' => 'Pendahuluan',
            'hints' => [
                '1.1 Latar Belakang Permasalahan',
                '1.2 Identifikasi Masalah',
                '1.3 Tujuan Pengembangan Sistem atau Aplikasi',
                '1.4 Ruang Lingkup Proyek',
                '1.5 Manfaat yang Diharapkan',
            ],
            'starter_html' => '<h3>1.1 Latar Belakang Permasalahan</h3><p>Jelaskan konteks dan alasan mengapa sistem atau aplikasi ini perlu dikembangkan.</p><h3>1.2 Identifikasi Masalah</h3><ul><li>Masalah pertama yang ditemukan.</li><li>Masalah kedua yang ditemukan.</li></ul><h3>1.3 Tujuan Pengembangan Sistem atau Aplikasi</h3><ul><li>Tujuan utama pengembangan sistem atau aplikasi.</li></ul><h3>1.4 Ruang Lingkup Proyek</h3><ul><li>Batasan fitur, pengguna, dan lingkungan implementasi.</li></ul><h3>1.5 Manfaat yang Diharapkan</h3><ul><li>Manfaat bagi pengguna, organisasi/mitra, dan akademik.</li></ul>',
        ],
        'bab_2' => [
            'code' => 'BAB II',
            'title' => 'BAB II Tinjauan Singkat dan Landasan Konseptual',
            'short_title' => 'Tinjauan & Landasan',
            'hints' => [
                '2.1 Gambaran Singkat Organisasi atau Objek Studi Kasus',
                '2.2 Konsep Sistem Informasi yang Relevan',
                '2.3 Teknologi, Framework, atau Metode yang Digunakan',
                '2.4 Kajian Singkat Penelitian atau Sistem Sejenis (Jika Relevan)',
            ],
            'starter_html' => '<h3>2.1 Gambaran Singkat Organisasi atau Objek Studi Kasus</h3><p>Deskripsikan profil singkat organisasi, instansi, atau objek studi kasus.</p><h3>2.2 Konsep Sistem Informasi yang Relevan</h3><p>Uraikan teori dan konsep Sistem Informasi yang mendasari pengembangan sistem.</p><h3>2.3 Teknologi, Framework, atau Metode yang Digunakan</h3><p>Jelaskan teknologi, framework, basis data, serta metode pengembangan yang digunakan.</p><h3>2.4 Kajian Singkat Penelitian atau Sistem Sejenis (Jika Relevan)</h3><p>Bandingkan secara ringkas penelitian atau aplikasi sejenis dengan solusi yang diusulkan.</p>',
        ],
        'bab_3' => [
            'code' => 'BAB III',
            'title' => 'BAB III Analisis Sistem',
            'short_title' => 'Analisis Sistem',
            'hints' => [
                '3.1 Analisis Proses Bisnis atau Sistem Berjalan (BPMN)',
                '3.2 Analisis Dokumen',
                '3.3 Analisis Kebutuhan Informasi dan Pengguna (Fungsional dan Non-Fungsional) / Spesifikasi Kebutuhan Sistem (SRS)',
                '3.4 Pemodelan Sistem (UML): Use Case & Skenario, Activity, Robustness, Class, dan Sequence Diagram',
            ],
            'starter_html' => '<h3>3.1 Analisis Proses Bisnis atau Sistem Berjalan (BPMN)</h3><p>Jelaskan alur kerja saat ini beserta diagram BPMN dan kendala yang terjadi.</p><h3>3.2 Analisis Dokumen</h3><p>Uraikan dokumen masukan (input) dan keluaran (output) yang berjalan pada objek studi kasus.</p><h3>3.3 Analisis Kebutuhan Informasi dan Pengguna (Fungsional dan Non-Fungsional) / Spesifikasi Kebutuhan Sistem (SRS)</h3><p><strong>Kebutuhan Fungsional:</strong></p><ul><li>Sistem dapat ...</li></ul><p><strong>Kebutuhan Non-Fungsional:</strong></p><ul><li>Keamanan, kinerja, kemudahan penggunaan, dan kompatibilitas.</li></ul><table><thead><tr><th>Kode</th><th>Kebutuhan Sistem (SRS)</th><th>Prioritas</th></tr></thead><tbody><tr><td>SRS-01</td><td>Contoh kebutuhan fungsional</td><td>Tinggi</td></tr></tbody></table><h3>3.4 Pemodelan Sistem (UML)</h3><h4>3.4.1 Use Case Diagram dan Skenario Use Case</h4><p>Sisipkan Use Case Diagram beserta tabel skenario use case utama.</p><h4>3.4.2 Activity Diagram</h4><p>Sisipkan Activity Diagram proses utama sistem.</p><h4>3.4.3 Robustness Diagram</h4><p>Sisipkan Robustness Diagram (boundary, control, entity).</p><h4>3.4.4 Class Diagram</h4><p>Sisipkan Class Diagram beserta relasi antar kelas.</p><h4>3.4.5 Sequence Diagram</h4><p>Sisipkan Sequence Diagram untuk alur interaksi utama sistem.</p>',
        ],
        'bab_4' => [
            'code' => 'BAB IV',
            'title' => 'BAB IV Perancangan Sistem',
            'short_title' => 'Perancangan Sistem',
            'hints' => [
                '4.1 Perancangan Arsitektur Sistem (Struktur, Diagram Arsitektur, Komponen, Teknologi)',
                '4.2 Desain Basis Data',
                '4.3 Desain Antarmuka Pengguna (UI)',
            ],
            'starter_html' => '<h3>4.1 Perancangan Arsitektur Sistem</h3><h4>4.1.1 Struktur Sistem</h4><p>Jelaskan struktur keseluruhan sistem yang dirancang.</p><h4>4.1.2 Diagram Arsitektur</h4><p>Sisipkan diagram arsitektur sistem dan jelaskan alur komunikasi antarlapisan.</p><h4>4.1.3 Komponen Sistem</h4><p>Uraikan modul dan komponen utama sistem beserta fungsinya.</p><h4>4.1.4 Teknologi yang Digunakan</h4><p>Rincikan stack teknologi, framework, server, dan layanan pendukung pada arsitektur sistem.</p><h3>4.2 Desain Basis Data</h3><p>Sertakan rancangan skema tabel, relasi antarentitas (ERD), dan kamus data utama.</p><h3>4.3 Desain Antarmuka Pengguna (UI)</h3><p>Sisipkan wireframe atau mockup halaman utama aplikasi (Figma) beserta keterangan.</p>',
        ],
        'bab_5' => [
            'code' => 'BAB V',
            'title' => 'BAB V Implementasi Sistem',
            'short_title' => 'Implementasi Sistem',
            'hints' => [
                '5.1 Implementasi Fitur Utama Sistem (Database dan Interface)',
                '5.2 Struktur Program dan Pengelolaan Source Code',
                '5.3 Cuplikan Kode Program Penting (Jika Diperlukan)',
            ],
            'starter_html' => '<h3>5.1 Implementasi Fitur Utama Sistem (Database dan Interface)</h3><p>Uraikan implementasi basis data dan antarmuka fitur-fitur utama yang telah dibangun beserta tangkapan layar.</p><h3>5.2 Struktur Program dan Pengelolaan Source Code</h3><p>Jelaskan struktur direktori proyek dan alur kolaborasi repository (mis. Git/GitHub).</p><h3>5.3 Cuplikan Kode Program Penting (Jika Diperlukan)</h3><pre><code>// Sisipkan potongan kode inti aplikasi di sini</code></pre>',
        ],
        'bab_6' => [
            'code' => 'BAB VI',
            'title' => 'BAB VI Pengujian Sistem',
            'short_title' => 'Pengujian Sistem',
            'hints' => [
                '6.1 Software Test Description (STD)',
                '6.2 Software Test Result (STR)',
                '6.3 User Acceptance Testing (UAT)',
            ],
            'starter_html' => '<h3>6.1 Software Test Description (STD)</h3><table><thead><tr><th>Kode Uji</th><th>Fitur / Skenario</th><th>Langkah Uji</th><th>Hasil yang Diharapkan</th></tr></thead><tbody><tr><td>STD-01</td><td>Login pengguna</td><td>Masukkan email dan kata sandi valid</td><td>Berhasil masuk ke halaman portal</td></tr></tbody></table><h3>6.2 Software Test Result (STR)</h3><table><thead><tr><th>Kode Uji</th><th>Hasil Aktual</th><th>Status</th><th>Catatan</th></tr></thead><tbody><tr><td>STD-01</td><td>Pengguna diarahkan ke portal</td><td>Valid / Lulus</td><td>-</td></tr></tbody></table><h3>6.3 User Acceptance Testing (UAT)</h3><table><thead><tr><th>No</th><th>Aspek / Pernyataan Uji</th><th>Responden</th><th>Skor / Hasil</th></tr></thead><tbody><tr><td>1</td><td>Kemudahan penggunaan antarmuka sistem</td><td>Pengguna / Mitra</td><td>Baik / Diterima</td></tr></tbody></table>',
        ],
        'bab_7' => [
            'code' => 'BAB VII',
            'title' => 'BAB VII Penutup',
            'short_title' => 'Penutup',
            'hints' => [
                '7.1 Kesimpulan Hasil Pengembangan Sistem atau Aplikasi',
                '7.2 Saran Pengembangan Lanjutan',
            ],
            'starter_html' => '<h3>7.1 Kesimpulan Hasil Pengembangan Sistem atau Aplikasi</h3><p>Rangkum capaian pengembangan sistem yang menjawab tujuan pada BAB I.</p><h3>7.2 Saran Pengembangan Lanjutan</h3><ul><li>Saran pengembangan fitur, keamanan, atau integrasi pada iterasi berikutnya.</li></ul>',
        ],
        'daftar_pustaka' => [
            'code' => 'Pustaka',
            'title' => 'Daftar Pustaka (Minimal 20 Referensi dan Menggunakan Mendeley)',
            'short_title' => 'Daftar Pustaka',
            'hints' => [
                'Minimal 20 referensi ilmiah/resmi yang relevan dan dikutip dalam naskah',
                'Wajib dikelola menggunakan Mendeley dengan format sitasi konsisten (APA / IEEE)',
            ],
            'starter_html' => '<p><em>Pastikan daftar pustaka berisi minimal 20 referensi yang dikelola menggunakan Mendeley.</em></p><ol><li>Nama Penulis. (Tahun). <em>Judul Referensi</em>. Penerbit / Jurnal / Tautan Sumber.</li></ol>',
        ],
        'lampiran' => [
            'code' => 'Lampiran',
            'title' => 'Lampiran',
            'short_title' => 'Lampiran',
            'hints' => [
                '1. Logbook Bimbingan (otomatis terlampir dari SIBIMA saat Preview/Export)',
                '2. Surat Keterangan Mitra',
                '3. Dokumen Kebutuhan Sistem (SRS)',
                '4. Dokumentasi Source Code',
                '5. Dokumentasi Penggunaan Sistem (Manual)',
                '6. Bukti Implementasi dan Pengujian Sistem',
            ],
            'starter_html' => '<h3>1. Logbook Bimbingan</h3><p>Logbook bimbingan dari SIBIMA akan otomatis dilampirkan saat Preview / Export PDF &amp; Word.</p><h3>2. Surat Keterangan Mitra</h3><p>Sertakan pindaian atau tautan surat keterangan kerjasama mitra.</p><h3>3. Dokumen Kebutuhan Sistem (SRS)</h3><p>Ringkasan atau tautan dokumen SRS lengkap.</p><h3>4. Dokumentasi Source Code</h3><p>Tautan repositori GitHub/GitLab dan struktur utama aplikasi.</p><h3>5. Dokumentasi Penggunaan Sistem (Manual)</h3><p>Panduan singkat penggunaan fitur utama bagi pengguna akhir.</p><h3>6. Bukti Implementasi dan Pengujian Sistem</h3><p>Sisipkan tangkapan layar bukti implementasi dan dokumentasi pengujian sistem.</p>',
        ],
    ];

    protected $fillable = [
        'capstone_project_id',
        'section_key',
        'content',
        'keywords',
        'status',
        'reviewer_notes',
        'last_edited_by',
        'last_edited_at',
        'reviewed_by',
        'reviewed_at',
    ];

    protected $casts = [
        'last_edited_at' => 'datetime',
        'reviewed_at' => 'datetime',
    ];

    public function getWordCountAttribute(): int
    {
        $text = trim(preg_replace('/\s+/u', ' ', strip_tags((string) $this->content)) ?? '');
        if ($text === '') {
            return 0;
        }

        return count(preg_split('/\s+/u', $text) ?: []);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst((string) $this->status);
    }

    public function getStatusBadgeClassAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_APPROVED => 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60',
            self::STATUS_READY => 'bg-blue-50 text-blue-800 border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60',
            self::STATUS_REVISION => 'bg-rose-50 text-rose-800 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60',
            default => 'bg-slate-100 text-slate-700 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700',
        };
    }

    public function project()
    {
        return $this->belongsTo(CapstoneProject::class, 'capstone_project_id');
    }

    public function lastEditor()
    {
        return $this->belongsTo(User::class, 'last_edited_by');
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
