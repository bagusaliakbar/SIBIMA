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

    /**
     * Catalog of verified Devicon SVG relative paths and dark-mode inversion flags.
     *
     * @return array<string, array{0: string, 1: bool}>
     */
    private static function techStackIconCatalog(): array
    {
        return [
            // Languages
            'php' => ['php/php-original.svg', false],
            'javascript' => ['javascript/javascript-original.svg', false],
            'js' => ['javascript/javascript-original.svg', false],
            'typescript' => ['typescript/typescript-original.svg', false],
            'ts' => ['typescript/typescript-original.svg', false],
            'python' => ['python/python-original.svg', false],
            'py' => ['python/python-original.svg', false],
            'dart' => ['dart/dart-original.svg', false],
            'java' => ['java/java-original.svg', false],
            'kotlin' => ['kotlin/kotlin-original.svg', false],
            'go' => ['go/go-original.svg', false],
            'golang' => ['go/go-original.svg', false],
            'c' => ['c/c-original.svg', false],
            'c++' => ['cplusplus/cplusplus-original.svg', false],
            'cpp' => ['cplusplus/cplusplus-original.svg', false],
            'c#' => ['csharp/csharp-original.svg', false],
            'csharp' => ['csharp/csharp-original.svg', false],
            'rust' => ['rust/rust-original.svg', true],
            'swift' => ['swift/swift-original.svg', false],
            'ruby' => ['ruby/ruby-original.svg', false],
            'sql' => ['mysql/mysql-original.svg', false],
            'html' => ['html5/html5-original.svg', false],
            'html5' => ['html5/html5-original.svg', false],
            'css' => ['css3/css3-original.svg', false],
            'css3' => ['css3/css3-original.svg', false],
            'html/css' => ['html5/html5-original.svg', false],
            'bash' => ['bash/bash-original.svg', true],
            'bash / shell' => ['bash/bash-original.svg', true],
            'shell' => ['bash/bash-original.svg', true],
            'powershell' => ['powershell/powershell-original.svg', false],
            'r' => ['r/r-original.svg', false],
            'scala' => ['scala/scala-original.svg', false],
            'groovy' => ['groovy/groovy-original.svg', false],
            'elixir' => ['elixir/elixir-original.svg', false],
            'erlang' => ['erlang/erlang-original.svg', false],
            'haskell' => ['haskell/haskell-original.svg', false],
            'clojure' => ['clojure/clojure-original.svg', false],
            'julia' => ['julia/julia-original.svg', false],
            'matlab' => ['matlab/matlab-original.svg', false],
            'perl' => ['perl/perl-original.svg', false],
            'lua' => ['lua/lua-original.svg', false],
            'objective-c' => ['objectivec/objectivec-plain.svg', false],
            'solidity' => ['solidity/solidity-original.svg', true],
            'zig' => ['zig/zig-original.svg', false],
            'ocaml' => ['ocaml/ocaml-original.svg', false],
            'f#' => ['fsharp/fsharp-original.svg', false],
            'fortran' => ['fortran/fortran-original.svg', false],
            'visual basic / vb.net' => ['visualbasic/visualbasic-original.svg', false],
            'vb.net' => ['visualbasic/visualbasic-original.svg', false],
            'arduino (c/c++)' => ['arduino/arduino-original.svg', false],
            'arduino' => ['arduino/arduino-original.svg', false],
            'micropython' => ['python/python-original.svg', false],
            'graphql' => ['graphql/graphql-plain.svg', false],
            'yaml / json' => ['yaml/yaml-original.svg', false],
            'yaml' => ['yaml/yaml-original.svg', false],
            'json' => ['json/json-original.svg', false],

            // Frameworks & Libraries
            'laravel' => ['laravel/laravel-original.svg', false],
            'react' => ['react/react-original.svg', false],
            'reactjs' => ['react/react-original.svg', false],
            'react native' => ['react/react-original.svg', false],
            'vue.js' => ['vuejs/vuejs-original.svg', false],
            'vue' => ['vuejs/vuejs-original.svg', false],
            'vuejs' => ['vuejs/vuejs-original.svg', false],
            'next.js' => ['nextjs/nextjs-original.svg', true],
            'nextjs' => ['nextjs/nextjs-original.svg', true],
            'nuxt.js' => ['nuxtjs/nuxtjs-original.svg', false],
            'nuxt' => ['nuxtjs/nuxtjs-original.svg', false],
            'flutter' => ['flutter/flutter-original.svg', false],
            'node.js' => ['nodejs/nodejs-original.svg', false],
            'nodejs' => ['nodejs/nodejs-original.svg', false],
            'node' => ['nodejs/nodejs-original.svg', false],
            'express.js' => ['express/express-original.svg', true],
            'express' => ['express/express-original.svg', true],
            'fastapi' => ['fastapi/fastapi-original.svg', false],
            'tailwind css' => ['tailwindcss/tailwindcss-original.svg', false],
            'tailwind' => ['tailwindcss/tailwindcss-original.svg', false],
            'tailwindcss' => ['tailwindcss/tailwindcss-original.svg', false],
            'codeigniter' => ['codeigniter/codeigniter-plain.svg', false],
            'symfony' => ['symfony/symfony-original.svg', true],
            'yii' => ['yii/yii-original.svg', false],
            'livewire' => ['livewire/livewire-original.svg', false],
            'nestjs' => ['nestjs/nestjs-original.svg', false],
            'adonisjs' => ['adonisjs/adonisjs-original.svg', true],
            'django' => ['django/django-plain.svg', false],
            'flask' => ['flask/flask-original.svg', true],
            'spring boot' => ['spring/spring-original.svg', false],
            'spring' => ['spring/spring-original.svg', false],
            'quarkus' => ['quarkus/quarkus-original.svg', false],
            'asp.net core' => ['dotnetcore/dotnetcore-original.svg', false],
            '.net core' => ['dotnetcore/dotnetcore-original.svg', false],
            '.net maui' => ['dotnetcore/dotnetcore-original.svg', false],
            'ruby on rails' => ['rails/rails-plain.svg', false],
            'rails' => ['rails/rails-plain.svg', false],
            'phoenix' => ['phoenix/phoenix-original.svg', false],
            'ktor' => ['ktor/ktor-original.svg', false],
            'angular' => ['angularjs/angularjs-original.svg', false],
            'angularjs' => ['angularjs/angularjs-original.svg', false],
            'svelte' => ['svelte/svelte-original.svg', false],
            'sveltekit' => ['svelte/svelte-original.svg', false],
            'astro' => ['astro/astro-original.svg', true],
            'solidjs' => ['solidjs/solidjs-original.svg', false],
            'alpine.js' => ['alpinejs/alpinejs-original.svg', false],
            'alpinejs' => ['alpinejs/alpinejs-original.svg', false],
            'htmx' => ['htmx/htmx-original.svg', true],
            'jquery' => ['jquery/jquery-original.svg', false],
            'inertia.js' => ['inertiajs/inertiajs-original.svg', false],
            'gatsby' => ['gatsby/gatsby-original.svg', false],
            'blazor' => ['blazor/blazor-original.svg', false],
            'bootstrap' => ['bootstrap/bootstrap-original.svg', false],
            'material ui (mui)' => ['materialui/materialui-original.svg', false],
            'material ui' => ['materialui/materialui-original.svg', false],
            'mui' => ['materialui/materialui-original.svg', false],
            'chakra ui' => ['chakraui/chakraui-original.svg', false],
            'ant design' => ['antdesign/antdesign-original.svg', false],
            'bulma' => ['bulma/bulma-plain.svg', false],
            'sass / scss' => ['sass/sass-original.svg', false],
            'sass' => ['sass/sass-original.svg', false],
            'scss' => ['sass/sass-original.svg', false],
            'ionic' => ['ionic/ionic-original.svg', false],
            'capacitor' => ['capacitor/capacitor-original.svg', false],
            'jetpack compose' => ['jetpackcompose/jetpackcompose-original.svg', false],
            'electron' => ['electron/electron-original.svg', false],
            'tauri' => ['tauri/tauri-original.svg', false],
            'qt' => ['qt/qt-original.svg', false],
            'tensorflow' => ['tensorflow/tensorflow-original.svg', false],
            'pytorch' => ['pytorch/pytorch-original.svg', false],
            'keras' => ['keras/keras-original.svg', false],
            'scikit-learn' => ['scikitlearn/scikitlearn-original.svg', false],
            'pandas' => ['pandas/pandas-original.svg', true],
            'numpy' => ['numpy/numpy-original.svg', false],
            'opencv' => ['opencv/opencv-original.svg', false],
            'streamlit' => ['streamlit/streamlit-original.svg', false],
            'apache spark' => ['apachespark/apachespark-original.svg', false],
            'unity' => ['unity/unity-original.svg', true],
            'unreal engine' => ['unrealengine/unrealengine-original.svg', true],
            'godot' => ['godot/godot-original.svg', false],
            'three.js' => ['threejs/threejs-original.svg', true],
            'threejs' => ['threejs/threejs-original.svg', true],
            'prisma' => ['prisma/prisma-original.svg', true],

            // Databases
            'mysql' => ['mysql/mysql-original.svg', false],
            'postgresql' => ['postgresql/postgresql-original.svg', false],
            'postgres' => ['postgresql/postgresql-original.svg', false],
            'sqlite' => ['sqlite/sqlite-original.svg', false],
            'firebase' => ['firebase/firebase-original.svg', false],
            'firebase firestore' => ['firebase/firebase-original.svg', false],
            'firebase realtime db' => ['firebase/firebase-original.svg', false],
            'firestore' => ['firebase/firebase-original.svg', false],
            'mongodb' => ['mongodb/mongodb-original.svg', false],
            'mongo' => ['mongodb/mongodb-original.svg', false],
            'supabase' => ['supabase/supabase-original.svg', false],
            'redis' => ['redis/redis-original.svg', false],
            'mariadb' => ['mariadb/mariadb-original.svg', false],
            'microsoft sql server' => ['microsoftsqlserver/microsoftsqlserver-original.svg', false],
            'sql server' => ['microsoftsqlserver/microsoftsqlserver-original.svg', false],
            'oracle database' => ['oracle/oracle-original.svg', false],
            'oracle' => ['oracle/oracle-original.svg', false],
            'amazon dynamodb' => ['dynamodb/dynamodb-original.svg', false],
            'dynamodb' => ['dynamodb/dynamodb-original.svg', false],
            'apache cassandra' => ['cassandra/cassandra-original.svg', false],
            'cassandra' => ['cassandra/cassandra-original.svg', false],
            'couchdb' => ['couchdb/couchdb-original.svg', false],
            'couchbase' => ['couchbase/couchbase-original.svg', false],
            'neo4j' => ['neo4j/neo4j-original.svg', false],
            'appwrite' => ['appwrite/appwrite-original.svg', false],
            'elasticsearch' => ['elasticsearch/elasticsearch-original.svg', false],
            'influxdb' => ['influxdb/influxdb-original.svg', false],
            'prometheus' => ['prometheus/prometheus-original.svg', false],

            // Tools & Deployment
            'github' => ['github/github-original.svg', true],
            'figma' => ['figma/figma-original.svg', false],
            'docker' => ['docker/docker-original.svg', false],
            'docker compose' => ['docker/docker-original.svg', false],
            'postman' => ['postman/postman-original.svg', false],
            'vercel' => ['vercel/vercel-original.svg', true],
            'railway' => ['railway/railway-original.svg', true],
            'git' => ['git/git-original.svg', false],
            'gitlab' => ['gitlab/gitlab-original.svg', false],
            'bitbucket' => ['bitbucket/bitbucket-original.svg', false],
            'github actions' => ['githubactions/githubactions-original.svg', false],
            'gitlab ci/cd' => ['gitlab/gitlab-original.svg', false],
            'jenkins' => ['jenkins/jenkins-original.svg', false],
            'circleci' => ['circleci/circleci-plain.svg', true],
            'kubernetes' => ['kubernetes/kubernetes-original.svg', false],
            'k8s' => ['kubernetes/kubernetes-original.svg', false],
            'helm' => ['helm/helm-original.svg', true],
            'terraform' => ['terraform/terraform-original.svg', false],
            'ansible' => ['ansible/ansible-original.svg', true],
            'nginx' => ['nginx/nginx-original.svg', false],
            'apache' => ['apache/apache-original.svg', false],
            'linux' => ['linux/linux-original.svg', false],
            'linux / ubuntu server' => ['ubuntu/ubuntu-original.svg', false],
            'ubuntu' => ['ubuntu/ubuntu-original.svg', false],
            'netlify' => ['netlify/netlify-original.svg', false],
            'heroku' => ['heroku/heroku-original.svg', false],
            'cloudflare' => ['cloudflare/cloudflare-original.svg', false],
            'cloudflare pages / workers' => ['cloudflare/cloudflare-original.svg', false],
            'google cloud' => ['googlecloud/googlecloud-original.svg', false],
            'google cloud platform (gcp)' => ['googlecloud/googlecloud-original.svg', false],
            'gcp' => ['googlecloud/googlecloud-original.svg', false],
            'microsoft azure' => ['azure/azure-original.svg', false],
            'azure' => ['azure/azure-original.svg', false],
            'digitalocean' => ['digitalocean/digitalocean-original.svg', false],
            'adobe xd' => ['xd/xd-original.svg', false],
            'sketch' => ['sketch/sketch-original.svg', false],
            'canva' => ['canva/canva-original.svg', false],
            'notion' => ['notion/notion-original.svg', true],
            'jira' => ['jira/jira-original.svg', false],
            'trello' => ['trello/trello-original.svg', false],
            'slack' => ['slack/slack-original.svg', false],
            'discord' => ['discordjs/discordjs-original.svg', false],
            'insomnia' => ['insomnia/insomnia-original.svg', false],
            'swagger' => ['swagger/swagger-original.svg', false],
            'swagger / openapi' => ['swagger/swagger-original.svg', false],
            'openapi' => ['openapi/openapi-original.svg', false],
            'jest' => ['jest/jest-plain.svg', false],
            'vitest' => ['vitest/vitest-original.svg', false],
            'cypress' => ['cypressio/cypressio-original.svg', false],
            'playwright' => ['playwright/playwright-original.svg', false],
            'selenium' => ['selenium/selenium-original.svg', false],
            'junit' => ['junit/junit-original.svg', false],
            'pytest' => ['pytest/pytest-original.svg', false],
            'sonarqube' => ['sonarqube/sonarqube-original.svg', true],
            'sentry' => ['sentry/sentry-original.svg', true],
            'grafana' => ['grafana/grafana-original.svg', false],
            'rabbitmq' => ['rabbitmq/rabbitmq-original.svg', false],
            'apache kafka' => ['apachekafka/apachekafka-original.svg', true],
            'kafka' => ['apachekafka/apachekafka-original.svg', true],
            'vite' => ['vitejs/vitejs-original.svg', false],
            'composer' => ['composer/composer-original.svg', false],
            'npm' => ['npm/npm-original-wordmark.svg', false],
            'vs code' => ['vscode/vscode-original.svg', false],
            'vscode' => ['vscode/vscode-original.svg', false],
            'android studio' => ['androidstudio/androidstudio-original.svg', false],
        ];
    }

    /**
     * Map comma-separated tech stack string to badge items with official Devicon SVG URLs.
     *
     * @return array<int, array{name: string, icon: ?string, invert_dark: bool}>
     */
    public static function techStackBadgeItems(?string $raw): array
    {
        if (! $raw) {
            return [];
        }

        $base = 'https://cdn.jsdelivr.net/gh/devicons/devicon@latest/icons/';
        $catalog = self::techStackIconCatalog();

        $items = [];
        foreach (explode(',', $raw) as $part) {
            $name = trim($part);
            if ($name === '') {
                continue;
            }

            $key = strtolower($name);
            $entry = $catalog[$key] ?? null;

            $items[] = [
                'name' => $name,
                'icon' => $entry ? $base . $entry[0] : null,
                'invert_dark' => $entry ? $entry[1] : false,
            ];
        }

        return $items;
    }

    /**
     * Build a map of preset name => icon metadata for frontend tech stack selector chips.
     *
     * @param  array<string, array<int, string>>  $presets
     * @return array<string, array{icon: string, invert_dark: bool}>
     */
    public static function techStackPresetIconMap(array $presets): array
    {
        $base = 'https://cdn.jsdelivr.net/gh/devicons/devicon@latest/icons/';
        $catalog = self::techStackIconCatalog();
        $map = [];

        foreach ($presets as $list) {
            if (! is_array($list)) {
                continue;
            }
            foreach ($list as $preset) {
                $name = trim((string) $preset);
                if ($name === '' || isset($map[$name])) {
                    continue;
                }
                $entry = $catalog[strtolower($name)] ?? null;
                if ($entry) {
                    $map[$name] = [
                        'icon' => $base . $entry[0],
                        'invert_dark' => $entry[1],
                    ];
                }
            }
        }

        return $map;
    }
}
