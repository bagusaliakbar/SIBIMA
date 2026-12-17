<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TracerStudyResponse extends Model
{
    use HasFactory;

    public const F8_OPTIONS = [
        1 => 'Bekerja (Full Time / Part Time)',
        2 => 'Belum Memungkinkan Bekerja',
        3 => 'Wiraswasta',
        4 => 'Melanjutkan Pendidikan',
        5 => 'Tidak Kerja Tetapi Sedang Mencari Kerja',
    ];

    public const F1101_OPTIONS = [
        1 => 'Instansi Pemerintah',
        2 => 'Organisasi Non-Profit / LSM',
        3 => 'Perusahaan Swasta',
        4 => 'Wiraswasta / Perusahaan Sendiri',
        5 => 'BUMN / BUMD',
        6 => 'Institusi / Organisasi Multilateral',
        7 => 'Lainnya',
    ];

    public const F14_OPTIONS = [
        1 => 'Sangat Erat',
        2 => 'Erat',
        3 => 'Cukup Erat',
        4 => 'Kurang Erat',
        5 => 'Tidak Sama Sekali',
    ];

    public const F15_OPTIONS = [
        1 => 'Setingkat Lebih Tinggi',
        2 => 'Tingkat yang Sama',
        3 => 'Setingkat Lebih Rendah',
        4 => 'Tidak Perlu Pendidikan Tinggi',
    ];

    public const COMPETENCY_KEYS = [
        'etika' => 'Etika & Integritas',
        'keahlian' => 'Keahlian Bidang Ilmu',
        'bahasa_inggris' => 'Bahasa Inggris',
        'teknologi_informasi' => 'Penggunaan Teknologi Informasi',
        'komunikasi' => 'Komunikasi',
        'kerja_sama' => 'Kerja Sama Tim',
        'pengembangan_diri' => 'Pengembangan Diri',
    ];

    public const F504_OPTIONS = [
        1 => 'Ya (≤ 6 bulan atau termasuk bekerja sebelum lulus)',
        2 => 'Tidak (> 6 bulan)',
    ];

    public const F5C_OPTIONS = [
        1 => 'Founder',
        2 => 'Co-Founder',
        3 => 'Staff',
        4 => 'Freelance / Kerja Lepas',
    ];

    public const F5D_OPTIONS = [
        1 => 'Lokal / Wilayah / Berwirausaha tidak berbadan hukum',
        2 => 'Nasional / Berwirausaha berbadan hukum',
        3 => 'Multinasional / Internasional',
    ];

    public const F18A_OPTIONS = [
        1 => 'Biaya Sendiri',
        2 => 'Beasiswa',
    ];

    public const F1201_OPTIONS = [
        1 => 'Biaya Sendiri / Keluarga',
        2 => 'Beasiswa ADik',
        3 => 'Beasiswa BIDIKMISI / KIP-Kuliah',
        4 => 'Beasiswa PPA',
        5 => 'Beasiswa AFIRMASI',
        6 => 'Beasiswa Perusahaan / Swasta',
        7 => 'Lainnya',
    ];

    public const F17_COMPETENCIES = [
        'etika' => [
            'label' => 'Etika & Integritas',
            'lulus_code' => 'f1761',
            'kerja_code' => 'f1762',
        ],
        'keahlian' => [
            'label' => 'Keahlian berdasarkan bidang ilmu',
            'lulus_code' => 'f1763',
            'kerja_code' => 'f1764',
        ],
        'bahasa_inggris' => [
            'label' => 'Bahasa Inggris',
            'lulus_code' => 'f1765',
            'kerja_code' => 'f1766',
        ],
        'teknologi_informasi' => [
            'label' => 'Penggunaan Teknologi Informasi',
            'lulus_code' => 'f1767',
            'kerja_code' => 'f1768',
        ],
        'komunikasi' => [
            'label' => 'Komunikasi',
            'lulus_code' => 'f1769',
            'kerja_code' => 'f1770',
        ],
        'kerja_sama' => [
            'label' => 'Kerja Sama Tim',
            'lulus_code' => 'f1771',
            'kerja_code' => 'f1772',
        ],
        'pengembangan_diri' => [
            'label' => 'Pengembangan Diri',
            'lulus_code' => 'f1773',
            'kerja_code' => 'f1774',
        ],
    ];

    public const F2_LEARNING_METHODS = [
        'f21' => 'Perkuliahan',
        'f22' => 'Demonstrasi',
        'f23' => 'Partisipasi dalam proyek riset',
        'f24' => 'Magang',
        'f25' => 'Praktikum',
        'f26' => 'Kerja Lapangan',
        'f27' => 'Diskusi',
    ];

    public const F2_SCALE_OPTIONS = [
        1 => 'Sangat Besar',
        2 => 'Besar',
        3 => 'Cukup Besar',
        4 => 'Kurang',
        5 => 'Tidak Sama Sekali',
    ];

    public const F9_SITUATION_OPTIONS = [
        'f901' => 'Saya masih belajar / melanjutkan kuliah profesi atau pascasarjana',
        'f902' => 'Saya menikah',
        'f903' => 'Saya sibuk dengan keluarga dan anak-anak',
        'f904' => 'Saya sekarang sedang mencari pekerjaan',
        'f905' => 'Lainnya',
    ];

    public const F301_OPTIONS = [
        1 => 'Kira-kira beberapa bulan sebelum lulus',
        2 => 'Kira-kira beberapa bulan sesudah lulus',
        3 => 'Saya tidak mencari kerja',
    ];

    public const F4_JOB_SEARCH_METHODS = [
        'f401' => 'Melalui iklan di koran/majalah, brosur',
        'f402' => 'Melamar ke perusahaan tanpa mengetahui lowongan yang ada',
        'f403' => 'Pergi ke bursa/pameran kerja',
        'f404' => 'Mencari lewat internet/iklan online/milis',
        'f405' => 'Dihubungi oleh perusahaan',
        'f406' => 'Menghubungi Kemenakertrans',
        'f407' => 'Menghubungi agen tenaga kerja komersial/swasta',
        'f408' => 'Memperoleh informasi dari pusat/kantor pengembangan karir fakultas/universitas',
        'f409' => 'Menghubungi kantor kemahasiswaan/hubungan alumni',
        'f410' => 'Membangun jejaring (network) sejak masih kuliah',
        'f411' => 'Melalui relasi (misalnya dosen, orang tua, saudara, teman, dll.)',
        'f412' => 'Membangun bisnis sendiri',
        'f413' => 'Melalui penempatan kerja atau magang',
        'f414' => 'Bekerja di tempat yang sama dengan tempat kerja semasa kuliah',
        'f415' => 'Lainnya',
    ];

    public const F1001_OPTIONS = [
        1 => 'Tidak',
        2 => 'Tidak, tapi saya sedang menunggu hasil lamaran kerja',
        3 => 'Ya, saya akan mulai bekerja dalam 2 minggu ke depan',
        4 => 'Ya, tapi saya belum pasti akan bekerja dalam 2 minggu ke depan',
        5 => 'Lainnya',
    ];

    public const F16_MISMATCH_REASONS = [
        'f1601' => 'Pertanyaan tidak sesuai; pekerjaan saya sekarang sudah sesuai dengan pendidikan saya',
        'f1602' => 'Saya belum mendapatkan pekerjaan yang lebih sesuai',
        'f1603' => 'Di pekerjaan ini saya memeroleh prospek karir yang baik',
        'f1604' => 'Saya lebih suka bekerja di area pekerjaan yang tidak ada hubungannya dengan pendidikan saya',
        'f1605' => 'Saya dipromosikan ke posisi yang kurang berhubungan dengan pendidikan saya dibanding posisi sebelumnya',
        'f1606' => 'Saya dapat memeroleh pendapatan yang lebih tinggi di pekerjaan ini',
        'f1607' => 'Pekerjaan saya saat ini lebih aman/terjamin/secure',
        'f1608' => 'Pekerjaan saya saat ini lebih menarik',
        'f1609' => 'Pekerjaan saya saat ini lebih memungkinkan saya mengambil pekerjaan tambahan/jadwal yang fleksibel',
        'f1610' => 'Pekerjaan saya saat ini lokasinya lebih dekat dari rumah saya',
        'f1611' => 'Pekerjaan saya saat ini dapat lebih menjamin kebutuhan keluarga saya',
        'f1612' => 'Pada awal meniti karir ini, saya harus menerima pekerjaan yang tidak berhubungan dengan pendidikan saya',
        'f1613' => 'Lainnya',
    ];

    protected $fillable = [
        'alumni_profile_id',
        'user_id',
        'academic_period_id',
        'survey_year',
        'academic_year',
        'nim',
        'nik',
        'name',
        'study_program',
        'graduation_year',
        'email',
        'phone_number',
        'npwp',
        'f8',
        'f502',
        'f505',
        'f5a1',
        'f5a2',
        'f1101',
        'company_name',
        'job_title',
        'f14',
        'f15',
        'competencies',
        'extra_answers',
        'suggestions',
        'status',
        'source',
        'verified_by',
        'verified_at',
    ];

    protected $casts = [
        'survey_year' => 'integer',
        'graduation_year' => 'integer',
        'f8' => 'integer',
        'f502' => 'integer',
        'f505' => 'integer',
        'f1101' => 'integer',
        'f14' => 'integer',
        'f15' => 'integer',
        'competencies' => 'array',
        'extra_answers' => 'array',
        'verified_at' => 'datetime',
    ];

    public function alumniProfile(): BelongsTo
    {
        return $this->belongsTo(AlumniProfile::class, 'alumni_profile_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function academicPeriod(): BelongsTo
    {
        return $this->belongsTo(AcademicPeriod::class, 'academic_period_id');
    }

    public function f8Label(): string
    {
        return self::F8_OPTIONS[$this->f8] ?? 'Lainnya';
    }

    public function f14Label(): string
    {
        return self::F14_OPTIONS[$this->f14] ?? '-';
    }

    public function f15Label(): string
    {
        return self::F15_OPTIONS[$this->f15] ?? '-';
    }

    public function f1101Label(): string
    {
        return self::F1101_OPTIONS[$this->f1101] ?? '-';
    }

    public function syncToAlumniProfile(?int $actorId = null): AlumniProfile
    {
        $employmentStatus = match ($this->f8) {
            1 => 'working',
            3 => 'entrepreneur',
            4 => 'further_study',
            5 => 'job_seeking',
            default => 'other',
        };

        $fieldRelevance = match ($this->f14) {
            1, 2 => 'tinggi',
            3 => 'sedang',
            4, 5 => 'rendah',
            default => null,
        };

        $linkedUserId = $this->user_id ?: User::where('identifier', $this->nim)->value('id');
        $profile = $this->alumniProfile
            ?: AlumniProfile::where('nim', $this->nim)
                ->when($linkedUserId, fn ($q) => $q->orWhere('user_id', $linkedUserId))
                ->first();

        $payload = array_filter([
            'user_id' => $linkedUserId,
            'nim' => $this->nim,
            'name' => $this->name,
            'study_program' => $this->study_program,
            'graduation_year' => $this->graduation_year,
            'email' => $this->email,
            'phone_number' => $this->phone_number,
            'current_city' => $this->f5a2,
            'employment_status' => $employmentStatus,
            'company_name' => $this->company_name,
            'job_title' => $this->job_title,
            'field_relevance' => $fieldRelevance,
            'waiting_period_months' => $this->f502,
            'last_updated_by' => $actorId ?? $this->user_id,
        ], fn ($v) => $v !== null && $v !== '');

        if ($profile) {
            $profile->update($payload);
        } else {
            $profile = AlumniProfile::create(array_merge([
                'source' => 'sync',
            ], $payload));
        }

        if ($this->alumni_profile_id !== $profile->id) {
            $this->update(['alumni_profile_id' => $profile->id]);
        }

        return $profile;
    }

    /**
     * Daftar pilihan Periode / Tahun Akademik (format YYYY-YYYY) untuk dropdown Tracer Study.
     */
    public static function academicYearOptions(): array
    {
        $maxStartYear = (int) date('Y') + 1;
        $options = [];
        for ($y = $maxStartYear; $y >= 2010; $y--) {
            $options[] = $y . '-' . ($y + 1);
        }

        return $options;
    }

    /**
     * Default Periode / Tahun Akademik berdasarkan periode aktif atau tahun berjalan.
     */
    public static function defaultAcademicYear(?AcademicPeriod $activePeriod = null): string
    {
        if ($activePeriod && ! empty($activePeriod->academic_year)) {
            return str_replace('/', '-', trim((string) $activePeriod->academic_year));
        }

        $year = (int) date('Y');
        $month = (int) date('n');
        $startYear = $month >= 8 ? $year : ($year - 1);

        return $startYear . '-' . ($startYear + 1);
    }
}
