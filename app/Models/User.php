<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Crypt;
use App\Traits\Auditable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, Auditable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'google_id',
        'google_email',
        'github_id',
        'github_email',
        'github_username',
        'username',
        'password',
        'role',
        'identifier',
        'nip_nik',
        'is_active',
        'pddikti_status',
        'avatar',
        'entry_year',
        'study_program',
        'phone_number',
        'address',
        'postal_code',
        'home_phone',
        'signature',
        'signature_token',
        'research_interests',
        'max_quota',
        'last_login_at',
        'birth_date',
        'birth_place',
        'last_birthday_wished_year',
    ];

    /**
     * Check if today is the user's birthday
     */
    public function getIsBirthdayAttribute(): bool
    {
        return $this->birth_date !== null && $this->birth_date->format('m-d') === now()->format('m-d');
    }

    /**
     * Get the user's current age
     */
    public function getAgeAttribute(): ?int
    {
        return $this->birth_date ? $this->birth_date->age : null;
    }

    public const WITHDRAWN_PDDIKTI_KEYWORDS = [
        'keluar',
        'putus',
        'mengundurkan',
        'pengunduran',
        'dikeluarkan',
        'wafat',
        'meninggal',
        'mutasi',
        'drop out',
        'hilang',
    ];

    public const NON_ACTIVE_PDDIKTI_KEYWORDS = [
        'keluar',
        'putus',
        'mengundurkan',
        'pengunduran',
        'dikeluarkan',
        'wafat',
        'meninggal',
        'mutasi',
        'drop out',
        'hilang',
        'lulus',
        'non-aktif',
        'non aktif',
        'nonaktif',
    ];

    /**
     * Scope a query to only include users whose birthday is today
     */
    public function scopeBirthdayToday($query)
    {
        return $query->whereNotNull('birth_date')
            ->whereMonth('birth_date', now()->month)
            ->whereDay('birth_date', now()->day);
    }

    /**
     * Scope: active celebrants (active students not graduated/withdrawn + active dosen/kaprodi).
     */
    public function scopeActiveBirthdayCelebrants($query)
    {
        return $query->birthdayToday()
            ->where('is_active', true)
            ->where(function ($q) {
                $q->whereIn('role', ['dosen', 'kaprodi'])
                    ->orWhere(function ($sq) {
                        $sq->where('role', 'mahasiswa')
                            ->where(function ($pq) {
                                $pq->whereNull('pddikti_status')
                                    ->orWhere(function ($kq) {
                                        $kq->whereRaw('LOWER(TRIM(pddikti_status)) != ?', ['do']);
                                        foreach (self::NON_ACTIVE_PDDIKTI_KEYWORDS as $kw) {
                                            $kq->whereRaw('LOWER(pddikti_status) NOT LIKE ?', ['%' . $kw . '%']);
                                        }
                                    });
                            })
                            ->whereDoesntHave('thesis', fn ($t) => $t->where('status', 'completed'))
                            ->whereDoesntHave('graduations', fn ($g) => $g->where('status', 'approved'))
                            ->whereDoesntHave('alumniProfile');
                    });
            });
    }

    /**
     * Scope: verified graduated alumni whose birthday is today (strictly excluding withdrawn/DO/deceased).
     */
    public function scopeGraduatedAlumniBirthdayCelebrants($query)
    {
        return $query->birthdayToday()
            ->where('role', 'mahasiswa')
            ->where(function ($pq) {
                $pq->whereNull('pddikti_status')
                    ->orWhere(function ($kq) {
                        $kq->whereRaw('LOWER(TRIM(pddikti_status)) != ?', ['do']);
                        foreach (self::WITHDRAWN_PDDIKTI_KEYWORDS as $kw) {
                            $kq->whereRaw('LOWER(pddikti_status) NOT LIKE ?', ['%' . $kw . '%']);
                        }
                    });
            })
            ->where(function ($gq) {
                $gq->whereRaw('LOWER(COALESCE(pddikti_status, "")) LIKE ?', ['%lulus%'])
                    ->orWhereHas('thesis', fn ($t) => $t->where('status', 'completed'))
                    ->orWhereHas('graduations', fn ($g) => $g->where('status', 'approved'))
                    ->orWhereHas('alumniProfile');
            });
    }

    public const ONLINE_INDEX_CACHE_KEY = 'sibima_online_user_index';

    /**
     * Mark a user as online and maintain a lightweight indexed set of active user IDs.
     */
    public static function markOnline(int $userId, int $ttlSeconds = 180): void
    {
        $now = now()->timestamp;
        \Illuminate\Support\Facades\Cache::put('user-is-online-' . $userId, true, now()->addSeconds($ttlSeconds));

        $index = \Illuminate\Support\Facades\Cache::get(self::ONLINE_INDEX_CACHE_KEY, []);
        if (!is_array($index)) {
            $index = [];
        }

        // Prune expired IDs and refresh current user
        $index = array_filter($index, fn ($expiresAt) => is_numeric($expiresAt) && (int) $expiresAt > $now);
        $index[$userId] = $now + $ttlSeconds;

        \Illuminate\Support\Facades\Cache::put(self::ONLINE_INDEX_CACHE_KEY, $index, now()->addMinutes(10));
    }

    /**
     * Mark a user as offline and remove from the online ID index.
     */
    public static function markOffline(int $userId): void
    {
        \Illuminate\Support\Facades\Cache::forget('user-is-online-' . $userId);

        $index = \Illuminate\Support\Facades\Cache::get(self::ONLINE_INDEX_CACHE_KEY, []);
        if (is_array($index) && array_key_exists($userId, $index)) {
            unset($index[$userId]);
            \Illuminate\Support\Facades\Cache::put(self::ONLINE_INDEX_CACHE_KEY, $index, now()->addMinutes(10));
        }
    }

    /**
     * Fetch currently online users without scanning the entire users table.
     */
    public static function getOnlineUsers(bool $includeEmail = false): \Illuminate\Support\Collection
    {
        $now = now()->timestamp;
        $index = \Illuminate\Support\Facades\Cache::get(self::ONLINE_INDEX_CACHE_KEY);

        if (is_array($index)) {
            $activeIds = array_keys(array_filter($index, fn ($expiresAt) => is_numeric($expiresAt) && (int) $expiresAt > $now));
            if (empty($activeIds)) {
                return collect();
            }

            $selectRaw = $includeEmail
                ? 'id, name, role, identifier, email, CASE WHEN avatar IS NOT NULL AND avatar != "" THEN 1 ELSE 0 END as has_avatar'
                : 'id, name, role, identifier, CASE WHEN avatar IS NOT NULL AND avatar != "" THEN 1 ELSE 0 END as has_avatar';

            return self::query()
                ->whereIn('id', $activeIds)
                ->selectRaw($selectRaw)
                ->get()
                ->filter(fn ($u) => $u->is_online)
                ->values();
        }

        // Safe fallback when index cache hasn't been populated yet
        $selectRaw = $includeEmail
            ? 'id, name, role, identifier, email, CASE WHEN avatar IS NOT NULL AND avatar != "" THEN 1 ELSE 0 END as has_avatar'
            : 'id, name, role, identifier, CASE WHEN avatar IS NOT NULL AND avatar != "" THEN 1 ELSE 0 END as has_avatar';

        return self::query()
            ->selectRaw($selectRaw)
            ->get()
            ->filter(fn ($u) => $u->is_online)
            ->values();
    }

    /**
     * Check if user is online
     */
    public function getIsOnlineAttribute()
    {
        return \Illuminate\Support\Facades\Cache::has('user-is-online-' . $this->id);
    }

    /**
     * Alias for phone_number
     */
    public function getPhoneAttribute()
    {
        return $this->phone_number;
    }

    /**
     * Get signature URL
     */
    public function getSignatureUrlAttribute()
    {
        if ($this->signature) {
            // For encrypted signatures, we might need a dedicated route to serve them securely if we want to display them via img src directly.
            // However, inline base64 is safer for PDFs and profile views.
            return null; // Deprecated: use decrypted_signature for inline base64 instead
        }
        return null;
    }

    /**
     * Get decrypted signature content
     */
    public function getDecryptedSignatureAttribute()
    {
        if ($this->signature) {
            // Check if it's an old file path
            if (str_starts_with($this->signature, 'signatures/')) {
                if (Storage::disk('public')->exists($this->signature)) {
                    try {
                        $rawBytes = Crypt::decrypt(Storage::disk('public')->get($this->signature));
                        return 'data:image/png;base64,' . base64_encode($rawBytes);
                    } catch (\Exception $e) {
                        return null;
                    }
                }
                return null;
            }

            // Otherwise, it's a direct DB string
            try {
                $decrypted = Crypt::decrypt($this->signature);
                // If for some reason it's raw bytes (legacy migration), wrap it
                if (!str_starts_with($decrypted, 'data:image')) {
                    return 'data:image/png;base64,' . base64_encode($decrypted);
                }
                return $decrypted;
            } catch (\Exception $e) {
                // If not encrypted (raw base64 string)
                if (str_starts_with($this->signature, 'data:image')) {
                    return $this->signature;
                }
                return null;
            }
        }
        return null;
    }

    public function getCurrentSemesterAttribute()
    {
        if (!$this->entry_year) return null;

        $now = now();
        $yearDiff = $now->year - $this->entry_year;
        
        // Di banyak kampus Indonesia, tahun ajaran baru (Ganjil) dimulai bulan September
        // sehingga Agustus masih masuk hitungan semester Genap sebelumnya.
        $month = $now->month;
        
        if ($month >= 9) {
            return ($yearDiff * 2) + 1;
        } else {
            return max(1, $yearDiff * 2);
        }
    }

    public function getIsCriticalSemesterAttribute()
    {
        $sem = $this->current_semester;
        return $sem !== null && $sem >= 13;
    }

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'google_id',
        'github_id',
        'signature',
        'signature_token',
        'phone_number',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'phone_number' => 'encrypted',
            'last_login_at' => 'datetime',
            'birth_date' => 'date',
            'last_birthday_wished_year' => 'integer',
        ];
    }

    /**
     * Get the messages sent by the user.
     */
    public function sentMessages()
    {
        return $this->hasMany(Message::class, 'sender_id');
    }

    /**
     * Get the messages received by the user.
     */
    public function receivedMessages()
    {
        return $this->hasMany(Message::class, 'receiver_id');
    }

    /**
     * Get the thesis associated with the student.
     */
    public function thesis()
    {
        return $this->hasOne(Thesis::class, 'student_id');
    }

    public function graduations()
    {
        return $this->hasMany(Graduation::class, 'student_id');
    }

    public function alumniProfile()
    {
        return $this->hasOne(AlumniProfile::class, 'user_id');
    }

    /**
     * Get the theses where this user is Pembimbing 1.
     */
    public function thesesAsP1()
    {
        return $this->hasMany(Thesis::class, 'pembimbing1_id');
    }

    /**
     * Get the theses where this user is Pembimbing 2.
     */
    public function thesesAsP2()
    {
        return $this->hasMany(Thesis::class, 'pembimbing2_id');
    }

    /**
     * Get the birthday wishes received by this user.
     */
    public function birthdayWishesReceived()
    {
        return $this->hasMany(BirthdayWish::class, 'to_user_id');
    }

    /**
     * Get the birthday wishes sent by this user.
     */
    public function birthdayWishesSent()
    {
        return $this->hasMany(BirthdayWish::class, 'from_user_id');
    }

    /**
     * Get the URL for the user's avatar.
     */
    public function getAvatarUrlAttribute()
    {
        if ($this->avatar || ($this->attributes['has_avatar'] ?? false)) {
            return route('users.avatar', $this->id);
        }

        // Fallback to a default user silhouette SVG (Heroicons User Solid)
        return 'data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHZpZXdCb3g9IjAgMCAyNCAyNCIgZmlsbD0iIzk0YTNiOCI+PHBhdGggZmlsbC1ydWxlPSJldmVub2RkIiBkPSJNNy41IDZhNC41IDQuNSAwIDExOSAwIDQuNSA0LjUgMCAwMS05IDB6TTMuNzUxIDIwLjEwNWE4LjI1IDguMjUgMCAwMTE2LjQ5OCAwIC43NS43NSAwIDAxLS40MzcuNjk1QTE4LjY4MyAxOC42ODMgMCAwMTEyIDIyLjVjLTIuNzg2IDAtNS40MzMtLjYtNy44MTItMS43YS43NS43NSAwIDAxLS40MzctLjY5NXoiIGNsaXAtcnVsZT0iZXZlbm9kZCIvPjwvc3ZnPg==';
    }

    public function scopeCriticalSemester($query)
    {
        $currentYear = now()->year;
        // Penentuan transisi semester kritis mengikuti bulan September (9)
        $isSecondHalf = now()->month >= 9;
        $thresholdYear = $isSecondHalf ? ($currentYear - 6) : ($currentYear - 7);

        return $query->where('role', 'mahasiswa')
            ->whereNotNull('entry_year')
            ->where('entry_year', '<=', $thresholdYear);
    }

    /**
     * Route notifications for the Fonnte channel.
     *
     * @param  \Illuminate\Notifications\Notification  $notification
     * @return string|null
     */
    /**
     * Determine whether this student has a withdrawn/exited PDDIKTI status (excluding normal graduation).
     */
    public function isWithdrawnPddiktiStatus(): bool
    {
        if ($this->role !== 'mahasiswa') {
            return false;
        }

        $lower = mb_strtolower(trim((string) ($this->pddikti_status ?? '')));
        if ($lower === '') {
            return false;
        }

        if ($lower === 'do') {
            return true;
        }

        foreach (self::WITHDRAWN_PDDIKTI_KEYWORDS as $kw) {
            if (str_contains($lower, $kw)) {
                return true;
            }
        }

        return false;
    }

    public function routeNotificationForFonnte($notification)
    {
        if ($this->isWithdrawnPddiktiStatus()) {
            return null;
        }

        return \App\Helpers\PhoneHelper::formatForWhatsApp($this->phone_number);
    }

    /**
     * Get the journal bookmarks / reading list saved by the user.
     */
    public function journalBookmarks(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(\App\Models\JournalBookmark::class)->orderBy('created_at', 'desc');
    }

    /**
     * Get the journal bookmark folders / collections owned by the user.
     */
    public function journalBookmarkFolders(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(\App\Models\JournalBookmarkFolder::class)->orderBy('name', 'asc');
    }

    /**
     * Get the bug reports filed by the user.
     */
    public function bugReports(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(\App\Models\BugReport::class)->orderBy('created_at', 'desc');
    }

    /**
     * Get all activity logs generated by the user.
     */
    public function activityLogs(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(\App\Models\ActivityLog::class)->orderBy('created_at', 'desc');
    }

    /**
     * Get login-only activity logs for the user.
     */
    public function loginLogs(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(\App\Models\ActivityLog::class)->where('activity', 'Login')->orderBy('created_at', 'desc');
    }

    /**
     * Get the PWA push notification subscriptions for the user's devices.
     */
    public function pushSubscriptions(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(\App\Models\PushSubscription::class)->orderBy('created_at', 'desc');
    }

    /**
     * Get the registered WebAuthn passkeys for the user.
     */
    public function passkeys(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(\App\Models\Passkey::class)->orderBy('created_at', 'desc');
    }

    /**
     * Assigned academic advisor (Dosen PA) record for a student.
     */
    public function academicAdvisorAssignment(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(\App\Models\AcademicAdvisor::class, 'student_id');
    }

    /**
     * Advisee assignments supervised by this lecturer as Dosen PA.
     */
    public function advisees(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(\App\Models\AcademicAdvisor::class, 'advisor_id');
    }

    /**
     * Academic advising sessions submitted by this student.
     */
    public function advisingSessions(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(\App\Models\AdvisingSession::class, 'student_id')->orderByDesc('session_date')->orderByDesc('id');
    }

    /**
     * Academic advising attendances recorded for this student.
     */
    public function advisingAttendances(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(\App\Models\AdvisingAttendance::class, 'student_id');
    }

    /**
     * Academic snapshots synchronized from Neo Feeder PDDIKTI per period.
     */
    public function academicSnapshots(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(\App\Models\StudentAcademicSnapshot::class, 'student_id');
    }

    public function lmsSnapshots(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(\App\Models\LmsStudentSnapshot::class, 'student_id');
    }

    /**
     * Normalized PDDIKTI status badge metadata for Data Pengguna UI.
     *
     * @return array{label: string, type: string}|null
     */
    public function getPddiktiStatusBadgeAttribute(): ?array
    {
        $raw = trim((string) ($this->pddikti_status ?? ''));
        if ($raw === '') {
            return null;
        }

        $lower = mb_strtolower($raw);
        $type = 'slate';

        if (str_contains($lower, 'aktif') && ! str_contains($lower, 'non')) {
            $type = 'emerald';
        } elseif (str_contains($lower, 'lulus')) {
            $type = 'blue';
        } elseif (str_contains($lower, 'cuti') || str_contains($lower, 'non-aktif') || str_contains($lower, 'nonaktif')) {
            $type = 'amber';
        } elseif (
            str_contains($lower, 'dikeluarkan')
            || str_contains($lower, 'mengundurkan')
            || str_contains($lower, 'pengunduran')
            || str_contains($lower, 'drop out')
            || str_contains($lower, 'putus')
            || str_contains($lower, 'wafat')
            || str_contains($lower, 'meninggal')
            || str_contains($lower, 'hilang')
        ) {
            $type = 'rose';
        }

        return [
            'label' => $raw,
            'type' => $type,
        ];
    }

    /**
     * Determine whether the user is eligible to access the Pengelolaan Alumni module.
     */
    public function isAlumniEligible(): bool
    {
        if ($this->role !== 'mahasiswa') {
            return true;
        }

        if (str_contains(mb_strtolower((string) ($this->pddikti_status ?? '')), 'lulus')) {
            return true;
        }

        if (Graduation::where('student_id', $this->id)->where('status', 'approved')->exists()) {
            return true;
        }

        if (Thesis::where('student_id', $this->id)->where('status', 'completed')->exists()) {
            return true;
        }

        return AlumniProfile::where('user_id', $this->id)
            ->when($this->identifier, fn ($q) => $q->orWhere('nim', $this->identifier))
            ->exists();
    }

    public function capstoneMemberships()
    {
        return $this->hasMany(CapstoneMember::class, 'student_id');
    }

    public function capstoneLecturerPlot()
    {
        return $this->hasOne(CapstoneLecturer::class, 'dosen_id');
    }

    /**
     * Compute student's effective semester using active academic period (fallback to current calendar date).
     */
    public function getEffectiveSemester(?AcademicPeriod $activePeriod = null): ?int
    {
        if (! $this->entry_year) {
            return null;
        }

        try {
            $period = $activePeriod ?? AcademicPeriod::activeFor('capstone');
            if ($period && preg_match('/^(\d{4})/', (string) ($period->academic_year ?? ''), $m)) {
                $startYear = (int) $m[1];
                $semesterKey = strtolower((string) ($period->semester ?? ''));
                if ($semesterKey === 'ganjil') {
                    return max(1, (($startYear - (int) $this->entry_year) * 2) + 1);
                }
                if ($semesterKey === 'genap') {
                    return max(1, (($startYear - (int) $this->entry_year) * 2) + 2);
                }
            }
        } catch (\Throwable $e) {
            // Fallback to calendar-based semester below
        }

        return $this->current_semester;
    }

    /**
     * Get the list of student semesters allowed to access Capstone Project.
     * Defaults to [5, 6] during development; set CAPSTONE_ELIGIBLE_SEMESTERS=6 in .env to lock back to Semester 6.
     *
     * @return array<int, int>
     */
    public static function capstoneEligibleSemesters(): array
    {
        $configured = config('modules.capstone_eligible_semesters', [5, 6]);
        if (! is_array($configured)) {
            return [5, 6];
        }

        $semesters = array_values(array_unique(array_filter(
            array_map('intval', $configured),
            fn (int $sem) => $sem > 0
        )));

        return $semesters !== [] ? $semesters : [6];
    }

    /**
     * Determine whether the student's current effective semester is eligible for Capstone Project.
     */
    public function isCapstoneSemesterEligible(?AcademicPeriod $activePeriod = null): bool
    {
        $semester = $this->getEffectiveSemester($activePeriod);

        return $semester !== null && in_array($semester, self::capstoneEligibleSemesters(), true);
    }

    /**
     * Determine whether the user is eligible to access the Bimbingan Capstone Project module (Option B).
     */
    public function isCapstoneEligible(?AcademicPeriod $activePeriod = null): bool
    {
        if (in_array($this->role, ['admin', 'kaprodi'], true)) {
            return true;
        }

        if ($this->role === 'dosen') {
            try {
                return CapstoneLecturer::where('dosen_id', $this->id)
                    ->where('is_active', true)
                    ->exists();
            } catch (\Throwable $e) {
                return false;
            }
        }

        if ($this->role !== 'mahasiswa') {
            return false;
        }

        try {
            if ($this->capstoneMemberships()->exists()) {
                return true;
            }
        } catch (\Throwable $e) {
            // Table may not exist yet before migration
        }

        return $this->isCapstoneSemesterEligible($activePeriod);
    }
}

