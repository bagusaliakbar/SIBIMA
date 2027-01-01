<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CapstoneProject extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_REVISION = 'revision';
    public const STATUS_ACTIVE = 'active';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_REJECTED = 'rejected';

    public const STATUSES = [
        self::STATUS_PENDING => 'Menunggu Verifikasi',
        self::STATUS_REVISION => 'Perlu Revisi',
        self::STATUS_ACTIVE => 'Aktif Berjalan',
        self::STATUS_COMPLETED => 'Selesai',
        self::STATUS_REJECTED => 'Ditolak',
    ];

    public const MILESTONES = [
        'persiapan' => '1. Persiapan',
        'analisis_perancangan' => '2. Analisis & Perancangan',
        'implementasi_awal' => '3. Implementasi Awal',
        'uts' => '4. UTS',
        'pengembangan_lanjutan' => '5. Pengembangan Lanjutan',
        'pengujian_evaluasi' => '6. Pengujian & Evaluasi',
        'uas' => '7. UAS',
        'finalisasi' => '8. Finalisasi',
    ];

    public const LEGACY_MILESTONES = [
        'proposal' => 'Proposal & Rumusan Masalah',
        'design' => 'Perancangan & Desain Sistem',
        'development' => 'Pengembangan / Prototype',
        'testing' => 'Pengujian & Evaluasi',
        'final' => 'Presentasi & Laporan Akhir',
    ];

    public const MIN_PRE_UTS_MENTORING = 4;
    public const MIN_POST_UTS_MENTORING = 4;

    public const PRE_UTS_MILESTONES = [
        'persiapan',
        'analisis_perancangan',
        'implementasi_awal',
        'uts',
        'proposal',
        'design',
    ];

    public const POST_UTS_MILESTONES = [
        'pengembangan_lanjutan',
        'pengujian_evaluasi',
        'uas',
        'finalisasi',
        'development',
        'testing',
        'final',
    ];

    public const DELIVERABLE_COUNT = 10;

    /**
     * Daftar resmi 10 komponen wajib Output / Luaran Capstone (urut 1–10).
     *
     * @return array<string, array{number: int, label: string, short_label: string, desc: string, placeholder: string}>
     */
    public static function deliverableDefinitions(): array
    {
        return [
            'proposal_url' => [
                'number' => 1,
                'label' => 'Dokumen Analisis dan Perancangan Sistem',
                'short_label' => 'Analisis & Perancangan',
                'desc' => 'Tautan Google Drive dokumen analisis kebutuhan (SRS), proses bisnis, dan perancangan sistem.',
                'placeholder' => 'https://drive.google.com/...',
            ],
            'repo_url' => [
                'number' => 2,
                'label' => 'Source Code / Link Github',
                'short_label' => 'Source Code',
                'desc' => 'Tautan Google Drive arsip source code atau repositori GitHub proyek.',
                'placeholder' => 'https://drive.google.com/... atau https://github.com/...',
            ],
            'prototype_url' => [
                'number' => 3,
                'label' => 'Figma',
                'short_label' => 'Figma',
                'desc' => 'Tautan Google Drive dokumentasi desain UI/UX atau tautan file Figma proyek.',
                'placeholder' => 'https://drive.google.com/... atau https://www.figma.com/...',
            ],
            'testing_doc_url' => [
                'number' => 4,
                'label' => 'Dokumen Pengujian',
                'short_label' => 'Pengujian',
                'desc' => 'Tautan Google Drive dokumen pengujian sistem (STD, STR, atau UAT).',
                'placeholder' => 'https://drive.google.com/...',
            ],
            'user_guide_url' => [
                'number' => 5,
                'label' => 'Dokumen Penggunaan Sistem (User Guide)',
                'short_label' => 'User Guide',
                'desc' => 'Tautan Google Drive buku panduan penggunaan aplikasi (user manual).',
                'placeholder' => 'https://drive.google.com/...',
            ],
            'final_report_url' => [
                'number' => 6,
                'label' => 'Laporan Akhir',
                'short_label' => 'Laporan Akhir',
                'desc' => 'Tautan Google Drive dokumen laporan pelaksanaan Capstone Project lengkap.',
                'placeholder' => 'https://drive.google.com/...',
            ],
            'article_doc_url' => [
                'number' => 7,
                'label' => 'Dokumen Artikel/Jurnal',
                'short_label' => 'Artikel/Jurnal',
                'desc' => 'Tautan Google Drive naskah artikel ilmiah siap terbit / sudah disubmit.',
                'placeholder' => 'https://drive.google.com/...',
            ],
            'loa_doc_url' => [
                'number' => 8,
                'label' => 'Dokumen LoA',
                'short_label' => 'LoA',
                'desc' => 'Tautan Google Drive bukti submit atau Letter of Acceptance (LoA) jurnal.',
                'placeholder' => 'https://drive.google.com/...',
            ],
            'journal_url' => [
                'number' => 9,
                'label' => 'Link Jurnal',
                'short_label' => 'Link Jurnal',
                'desc' => 'Tautan Google Drive bukti publikasi atau halaman jurnal SINTA tujuan.',
                'placeholder' => 'https://drive.google.com/...',
            ],
            'partner_letter_url' => [
                'number' => 10,
                'label' => 'Surat Keterangan Mitra',
                'short_label' => 'Surat Mitra',
                'desc' => 'Tautan Google Drive surat keterangan kerjasama mitra yang sudah ditandatangani.',
                'placeholder' => 'https://drive.google.com/...',
            ],
        ];
    }

    public function filledDeliverablesCount(): int
    {
        $count = 0;
        foreach (array_keys(self::deliverableDefinitions()) as $field) {
            if (filled($this->{$field})) {
                $count++;
            }
        }

        return $count;
    }

    public static function allMilestoneLabels(): array
    {
        return array_merge(self::MILESTONES, self::LEGACY_MILESTONES);
    }

    public const CATEGORIES = [
        'Aplikasi Web',
        'Aplikasi Mobile',
        'Sistem Informasi',
        'AI & Data Science',
        'IoT & Embedded',
        'Keamanan Siber',
        'Lainnya',
    ];

    public const TECH_PRESETS = [
        'languages' => [
            'PHP', 'JavaScript', 'TypeScript', 'Python', 'Dart', 'Java', 'Kotlin', 'Go',
            'C', 'C++', 'C#', 'Rust', 'Swift', 'Ruby', 'SQL', 'HTML/CSS',
            'Bash / Shell', 'PowerShell', 'R', 'Scala', 'Groovy', 'Elixir', 'Erlang', 'Haskell',
            'Clojure', 'Julia', 'MATLAB', 'Perl', 'Lua', 'Objective-C', 'Solidity', 'Move',
            'Zig', 'Nim', 'Crystal', 'OCaml', 'F#', 'Visual Basic / VB.NET', 'Assembly', 'Fortran',
            'COBOL', 'Pascal / Delphi', 'Arduino (C/C++)', 'MicroPython', 'VHDL / Verilog', 'GraphQL', 'YAML / JSON', 'Scratch',
        ],
        'frameworks' => [
            'Laravel', 'React', 'Vue.js', 'Next.js', 'Flutter', 'Node.js', 'Express.js', 'FastAPI', 'Tailwind CSS',
            'CodeIgniter', 'Symfony', 'Yii', 'Slim', 'Livewire', 'Filament',
            'NestJS', 'Fastify', 'Hono', 'AdonisJS', 'Koa',
            'Django', 'Flask', 'Tornado',
            'Spring Boot', 'Quarkus', 'Micronaut', 'ASP.NET Core', '.NET MAUI',
            'Ruby on Rails', 'Sinatra',
            'Gin', 'Fiber', 'Echo', 'Actix Web', 'Rocket', 'Axum', 'Phoenix', 'Ktor',
            'Nuxt.js', 'Angular', 'Svelte', 'SvelteKit', 'Astro', 'Remix', 'SolidJS', 'Qwik', 'Alpine.js', 'HTMX', 'jQuery', 'Inertia.js', 'Gatsby', 'Blazor',
            'Bootstrap', 'Material UI (MUI)', 'Shadcn/UI', 'Chakra UI', 'Ant Design', 'DaisyUI', 'Bulma', 'Sass / SCSS',
            'React Native', 'Expo', 'Ionic', 'Capacitor', 'SwiftUI', 'Jetpack Compose',
            'Electron', 'Tauri', 'Qt', 'Tkinter', 'PyQt',
            'TensorFlow', 'PyTorch', 'Keras', 'Scikit-learn', 'Pandas', 'NumPy', 'OpenCV', 'Hugging Face', 'LangChain', 'LlamaIndex', 'Streamlit', 'Gradio', 'Apache Spark', 'YOLO / Ultralytics',
            'Unity', 'Unreal Engine', 'Godot', 'Three.js', 'WebGL', 'Phaser',
            'ROS / ROS2', 'ESP-IDF', 'PlatformIO',
        ],
        'databases' => [
            'MySQL', 'PostgreSQL', 'SQLite', 'Firebase Firestore', 'MongoDB', 'Supabase', 'Redis',
            'MariaDB', 'Microsoft SQL Server', 'Oracle Database', 'IBM Db2', 'CockroachDB', 'TiDB', 'DuckDB',
            'ClickHouse', 'Snowflake', 'Google BigQuery', 'Amazon Redshift', 'Amazon Aurora',
            'Firebase Realtime DB', 'Memcached', 'Amazon DynamoDB', 'Apache Cassandra', 'CouchDB', 'Couchbase', 'PouchDB',
            'Neo4j', 'ArangoDB', 'Amazon DocumentDB', 'ScyllaDB',
            'Appwrite', 'PocketBase', 'PlanetScale', 'Neon', 'Turso (LibSQL)', 'Upstash', 'Cloudflare D1', 'Convex', 'Hasura',
            'Elasticsearch', 'OpenSearch', 'Meilisearch', 'Algolia', 'Typesense',
            'InfluxDB', 'TimescaleDB', 'Prometheus',
            'Pinecone', 'Qdrant', 'Weaviate', 'Milvus', 'ChromaDB', 'pgvector',
        ],
        'tools' => [
            'GitHub', 'Figma', 'Docker', 'Postman', 'Vercel', 'cPanel / VPS', 'Railway',
            'Git', 'GitLab', 'Bitbucket', 'GitHub Actions', 'GitLab CI/CD', 'Jenkins', 'CircleCI',
            'Docker Compose', 'Kubernetes', 'Helm', 'Terraform', 'Ansible',
            'Nginx', 'Apache', 'Caddy', 'PM2', 'Traefik', 'Vagrant', 'Linux / Ubuntu Server',
            'Netlify', 'Render', 'Fly.io', 'Heroku', 'Cloudflare Pages / Workers',
            'AWS (EC2/S3/Lambda)', 'Google Cloud Platform (GCP)', 'Microsoft Azure', 'DigitalOcean', 'Linode / Akamai', 'Vultr', 'Alibaba Cloud', 'Hostinger / Shared Hosting', 'Laragon / Herd / XAMPP',
            'Adobe XD', 'Sketch', 'Canva', 'Framer', 'Draw.io / Diagrams.net', 'Miro',
            'Notion', 'Jira', 'Trello', 'Linear', 'ClickUp', 'Slack', 'Discord',
            'Insomnia', 'Hoppscotch', 'Swagger / OpenAPI',
            'Jest', 'Vitest', 'Cypress', 'Playwright', 'Selenium', 'PHPUnit', 'Pest', 'JUnit', 'Pytest', 'k6', 'JMeter',
            'SonarQube', 'Sentry', 'Grafana', 'Datadog',
            'Auth0', 'Clerk', 'Keycloak', 'Stripe', 'Midtrans', 'Xendit',
            'RabbitMQ', 'Apache Kafka', 'MinIO', 'Cloudinary', 'Mailtrap / Resend',
        ],
    ];

    protected $fillable = [
        'academic_period_id',
        'group_number',
        'team_name',
        'title',
        'category',
        'tech_languages',
        'tech_frameworks',
        'tech_databases',
        'tech_tools',
        'description',
        'partner_name',
        'supervisor_id',
        'status',
        'is_legacy',
        'proposal_url',
        'prototype_url',
        'repo_url',
        'final_report_url',
        'testing_doc_url',
        'user_guide_url',
        'article_doc_url',
        'loa_doc_url',
        'journal_url',
        'partner_letter_url',
        'presentation_date',
        'review_notes',
        'reviewed_by',
        'reviewed_at',
        'final_score',
        'final_grade',
        'evaluation_notes',
        'completed_at',
        'created_by',
    ];

    protected $casts = [
        'group_number' => 'integer',
        'is_legacy' => 'boolean',
        'presentation_date' => 'date',
        'reviewed_at' => 'datetime',
        'completed_at' => 'datetime',
        'final_score' => 'float',
    ];

    public function getHasTechStackAttribute(): bool
    {
        return filled($this->tech_languages)
            || filled($this->tech_frameworks)
            || filled($this->tech_databases)
            || filled($this->tech_tools);
    }

    public static function scoreToGrade(?float $score): ?string
    {
        if ($score === null) {
            return null;
        }

        return match (true) {
            $score >= 80 => 'A',
            $score >= 70 => 'B',
            $score >= 60 => 'C',
            $score >= 55 => 'D',
            default => 'E',
        };
    }

    public function getStatusBadgeAttribute(): array
    {
        return match ($this->status) {
            self::STATUS_ACTIVE => ['type' => 'info', 'label' => self::STATUSES[self::STATUS_ACTIVE]],
            self::STATUS_COMPLETED => ['type' => 'success', 'label' => self::STATUSES[self::STATUS_COMPLETED]],
            self::STATUS_REVISION => ['type' => 'warning', 'label' => self::STATUSES[self::STATUS_REVISION]],
            self::STATUS_REJECTED => ['type' => 'danger', 'label' => self::STATUSES[self::STATUS_REJECTED]],
            default => ['type' => 'warning', 'label' => self::STATUSES[self::STATUS_PENDING]],
        };
    }

    public function getMilestoneProgressAttribute(): int
    {
        if ($this->status === self::STATUS_COMPLETED) {
            return 100;
        }

        $hasMilestones = $this->relationLoaded('milestones')
            ? $this->milestones->isNotEmpty()
            : $this->milestones()->exists();

        if ($hasMilestones) {
            $items = $this->relationLoaded('milestones')
                ? $this->milestones
                : $this->milestones()->get(['progress']);

            return max(0, min(100, (int) round((float) $items->avg('progress'))));
        }

        $approved = $this->mentoringLogs->where('status', 'approved');
        if ($approved->isEmpty()) {
            return 0;
        }

        $keys = array_keys(self::MILESTONES);
        $legacyMap = [
            'proposal' => 0,
            'design' => 1,
            'development' => 4,
            'testing' => 5,
            'final' => 7,
        ];
        $maxIndex = 0;
        foreach ($approved as $log) {
            $idx = array_search($log->milestone, $keys, true);
            if ($idx === false && isset($legacyMap[$log->milestone])) {
                $idx = $legacyMap[$log->milestone];
            }
            if ($idx !== false && $idx > $maxIndex) {
                $maxIndex = $idx;
            }
        }

        return (int) round((($maxIndex + 1) / count($keys)) * 100);
    }

    public function mentoringEligibility(?int $approvedAttendanceSessions = null): array
    {
        $logs = $this->relationLoaded('mentoringLogs')
            ? $this->mentoringLogs
            : $this->mentoringLogs()->get(['id', 'capstone_project_id', 'milestone', 'status']);

        $validLogs = $logs->filter(fn ($log) => $log->status !== CapstoneMentoringLog::STATUS_REVISION);

        $preCount = $validLogs->filter(fn ($log) => in_array((string) $log->milestone, self::PRE_UTS_MILESTONES, true))->count();
        $postCount = $validLogs->filter(fn ($log) => in_array((string) $log->milestone, self::POST_UTS_MILESTONES, true))->count();
        $otherCount = max(0, $validLogs->count() - $preCount - $postCount);

        if ($otherCount > 0) {
            $fillPre = min($otherCount, max(0, self::MIN_PRE_UTS_MENTORING - $preCount));
            $preCount += $fillPre;
            $postCount += ($otherCount - $fillPre);
        }

        if ($approvedAttendanceSessions !== null) {
            $extraAttendance = max(0, $approvedAttendanceSessions - ($preCount + $postCount));
            if ($extraAttendance > 0) {
                $fillPre = min($extraAttendance, max(0, self::MIN_PRE_UTS_MENTORING - $preCount));
                $preCount += $fillPre;
                $postCount += ($extraAttendance - $fillPre);
            }
        }

        $totalCount = $preCount + $postCount;
        $utsEligible = $preCount >= self::MIN_PRE_UTS_MENTORING;
        $uasEligible = $utsEligible && $postCount >= self::MIN_POST_UTS_MENTORING;

        $utsRemaining = max(0, self::MIN_PRE_UTS_MENTORING - $preCount);
        $postUtsRemaining = max(0, self::MIN_POST_UTS_MENTORING - $postCount);
        $uasRemaining = $utsRemaining + $postUtsRemaining;

        if ($this->is_legacy) {
            $badge = ['type' => 'slate', 'label' => 'Data Lama'];
        } elseif ($uasEligible) {
            $badge = ['type' => 'emerald', 'label' => 'Layak UAS'];
        } elseif ($utsEligible) {
            $badge = ['type' => 'blue', 'label' => "Layak UTS · Kurang {$postUtsRemaining} UAS"];
        } else {
            $badge = ['type' => 'amber', 'label' => "Kurang {$utsRemaining} Bimbingan UTS"];
        }

        return [
            'pre_uts_count' => $preCount,
            'post_uts_count' => $postCount,
            'total_count' => $totalCount,
            'min_pre_uts' => self::MIN_PRE_UTS_MENTORING,
            'min_post_uts' => self::MIN_POST_UTS_MENTORING,
            'uts_eligible' => $utsEligible,
            'uas_eligible' => $uasEligible,
            'uts_remaining' => $utsRemaining,
            'post_uts_remaining' => $postUtsRemaining,
            'uas_remaining' => $uasRemaining,
            'is_legacy' => (bool) $this->is_legacy,
            'badge' => $badge,
        ];
    }

    public function academicPeriod()
    {
        return $this->belongsTo(AcademicPeriod::class, 'academic_period_id');
    }

    public function supervisor()
    {
        return $this->belongsTo(User::class, 'supervisor_id');
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function members()
    {
        return $this->hasMany(CapstoneMember::class, 'capstone_project_id')
            ->orderByRaw("CASE WHEN member_role = 'leader' THEN 0 ELSE 1 END")
            ->orderBy('id');
    }

    public function students()
    {
        return $this->belongsToMany(User::class, 'capstone_members', 'capstone_project_id', 'student_id')
            ->withPivot(['member_role', 'individual_score', 'individual_grade', 'notes'])
            ->withTimestamps();
    }

    public function mentoringLogs()
    {
        return $this->hasMany(CapstoneMentoringLog::class, 'capstone_project_id')
            ->orderByDesc('session_date')
            ->orderByDesc('id');
    }

    public function validations()
    {
        return $this->hasMany(CapstoneProjectValidation::class, 'capstone_project_id')
            ->orderByDesc('validated_at')
            ->orderByDesc('id');
    }

    public function milestones()
    {
        return $this->hasMany(CapstoneMilestone::class, 'capstone_project_id')
            ->orderBy('start_date')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function reportSections()
    {
        return $this->hasMany(CapstoneReportSection::class, 'capstone_project_id');
    }

    public function evaluations()
    {
        return $this->hasMany(CapstoneEvaluation::class, 'capstone_project_id');
    }

    public function peerReviews()
    {
        return $this->hasMany(CapstonePeerReview::class, 'capstone_project_id');
    }

    public function presentations()
    {
        return $this->hasMany(CapstonePresentation::class, 'capstone_project_id');
    }
}
