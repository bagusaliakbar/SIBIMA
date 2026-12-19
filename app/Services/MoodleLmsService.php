<?php

namespace App\Services;

use App\Models\Setting;
use Carbon\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;

class MoodleLmsService
{
    private const KEY_ENABLED = 'lms_moodle_enabled';
    private const KEY_URL = 'lms_moodle_url';
    private const KEY_SERVICE = 'lms_moodle_service';
    private const KEY_TOKEN = 'lms_moodle_token';
    private const KEY_CATEGORY_ID = 'lms_moodle_category_id';
    private const KEY_LAST_TESTED_AT = 'lms_moodle_last_tested_at';
    private const KEY_LAST_SITE_INFO = 'lms_moodle_last_site_info';

    public function getConfig(): array
    {
        $token = $this->getToken();
        $tokenMasked = null;
        if ($token !== null && $token !== '') {
            $tokenMasked = strlen($token) >= 4
                ? '••••••••' . substr($token, -4)
                : '••••••••';
        }

        $lastSiteInfo = Setting::get(self::KEY_LAST_SITE_INFO, null);

        return [
            'enabled' => (bool) Setting::get(self::KEY_ENABLED, false),
            'url' => (string) Setting::get(self::KEY_URL, 'https://lms.unsub.ac.id'),
            'service' => (string) Setting::get(self::KEY_SERVICE, 'moodle_mobile_app'),
            'category_id' => (string) Setting::get(self::KEY_CATEGORY_ID, ''),
            'has_token' => $token !== null && $token !== '',
            'token_masked' => $tokenMasked,
            'last_tested_at' => Setting::get(self::KEY_LAST_TESTED_AT, null),
            'last_site_info' => is_array($lastSiteInfo) ? $lastSiteInfo : null,
        ];
    }

    public function getToken(): ?string
    {
        $encrypted = Setting::get(self::KEY_TOKEN, null);
        if (! is_string($encrypted) || trim($encrypted) === '') {
            return null;
        }

        try {
            $decrypted = Crypt::decryptString($encrypted);
            return trim($decrypted) !== '' ? $decrypted : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    public function saveConfig(array $data): void
    {
        $url = rtrim(trim((string) ($data['url'] ?? 'https://lms.unsub.ac.id')), '/');
        $service = trim((string) ($data['service'] ?? 'moodle_mobile_app'));
        $categoryId = isset($data['category_id']) && $data['category_id'] !== '' ? (string) ((int) $data['category_id']) : '';

        Setting::set(self::KEY_ENABLED, (bool) ($data['enabled'] ?? false), 'boolean');
        Setting::set(self::KEY_URL, $url !== '' ? $url : 'https://lms.unsub.ac.id', 'string');
        Setting::set(self::KEY_SERVICE, $service !== '' ? $service : 'moodle_mobile_app', 'string');
        Setting::set(self::KEY_CATEGORY_ID, $categoryId, 'string');

        if (! empty($data['clear_token'])) {
            Setting::set(self::KEY_TOKEN, '', 'string');
            Setting::set(self::KEY_LAST_TESTED_AT, '', 'string');
            Setting::set(self::KEY_LAST_SITE_INFO, 'null', 'json');
            return;
        }

        if (isset($data['token']) && trim((string) $data['token']) !== '') {
            Setting::set(self::KEY_TOKEN, Crypt::encryptString(trim((string) $data['token'])), 'string');
        }
    }

    public function requestTokenWithCredentials(
        string $baseUrl,
        string $username,
        string $password,
        string $service = 'moodle_mobile_app'
    ): array {
        $normalizedUrl = rtrim(trim($baseUrl), '/');
        if ($normalizedUrl === '') {
            throw new \RuntimeException('URL LMS Moodle wajib diisi.');
        }

        $response = Http::timeout(15)
            ->asForm()
            ->post($normalizedUrl . '/login/token.php', [
                'username' => trim($username),
                'password' => $password,
                'service' => trim($service) !== '' ? trim($service) : 'moodle_mobile_app',
            ]);

        if (! $response->successful()) {
            throw new \RuntimeException('Gagal menghubungi endpoint token LMS (HTTP ' . $response->status() . ').');
        }

        $json = $response->json();
        if (! is_array($json)) {
            throw new \RuntimeException('Respon endpoint token LMS tidak valid.');
        }

        if (! empty($json['error']) || empty($json['token'])) {
            $errMsg = $json['error'] ?? 'Gagal memperoleh token dari LMS Moodle.';
            throw new \RuntimeException((string) $errMsg);
        }

        return [
            'token' => (string) $json['token'],
            'privatetoken' => $json['privatetoken'] ?? null,
        ];
    }

    public function call(string $wsfunction, array $params = [], ?string $overrideUrl = null, ?string $overrideToken = null): mixed
    {
        $baseUrl = rtrim(trim((string) ($overrideUrl ?? Setting::get(self::KEY_URL, 'https://lms.unsub.ac.id'))), '/');
        $token = $overrideToken ?? $this->getToken();

        if ($baseUrl === '') {
            throw new \RuntimeException('URL LMS Moodle belum dikonfigurasi.');
        }
        if ($token === null || trim($token) === '') {
            throw new \RuntimeException('Token API LMS Moodle belum diisi.');
        }

        $payload = array_merge($params, [
            'wstoken' => $token,
            'wsfunction' => $wsfunction,
            'moodlewsrestformat' => 'json',
        ]);

        $response = Http::timeout(20)
            ->asForm()
            ->post($baseUrl . '/webservice/rest/server.php', $payload);

        if (! $response->successful()) {
            throw new \RuntimeException('Gagal menghubungi server LMS (HTTP ' . $response->status() . ').');
        }

        $json = $response->json();
        if (is_array($json) && (isset($json['exception']) || isset($json['errorcode']))) {
            $code = (string) ($json['errorcode'] ?? 'moodle_error');
            $msg = (string) ($json['message'] ?? 'Permintaan ke LMS ditolak.');
            throw new \RuntimeException("[{$code}] {$msg}");
        }

        return $json;
    }

    public function testConnection(): array
    {
        $info = $this->call('core_webservice_get_site_info');
        if (! is_array($info)) {
            throw new \RuntimeException('Respon informasi situs Moodle tidak valid.');
        }

        $availableFunctions = collect($info['functions'] ?? [])
            ->pluck('name')
            ->filter()
            ->flip()
            ->all();

        $capabilities = [
            'categories' => isset($availableFunctions['core_course_get_categories']),
            'courses' => isset($availableFunctions['core_course_get_courses_by_field'])
                || isset($availableFunctions['core_enrol_get_users_courses']),
            'enrolled_users' => isset($availableFunctions['core_enrol_get_enrolled_users']),
            'course_contents' => isset($availableFunctions['core_course_get_contents']),
            'assignments' => isset($availableFunctions['mod_assign_get_assignments']),
            'grades' => isset($availableFunctions['gradereport_user_get_grade_items']),
            'completion' => isset($availableFunctions['core_completion_get_activities_completion_status']),
        ];

        $summary = [
            'sitename' => (string) ($info['sitename'] ?? 'LMS Moodle'),
            'siteurl' => (string) ($info['siteurl'] ?? ''),
            'username' => (string) ($info['username'] ?? ''),
            'fullname' => (string) ($info['fullname'] ?? ''),
            'userid' => isset($info['userid']) ? (int) $info['userid'] : null,
            'release' => (string) ($info['release'] ?? ''),
            'version' => (string) ($info['version'] ?? ''),
            'functions_count' => count($availableFunctions),
            'capabilities' => $capabilities,
        ];

        $testedAt = now()->toIso8601String();
        Setting::set(self::KEY_LAST_TESTED_AT, $testedAt, 'string');
        Setting::set(self::KEY_LAST_SITE_INFO, json_encode($summary, JSON_UNESCAPED_UNICODE), 'json');

        $summary['tested_at'] = $testedAt;

        return $summary;
    }

    public function getCategories(): array
    {
        try {
            $raw = $this->call('core_course_get_categories', ['addsubcategories' => 1]);
            if (! is_array($raw)) {
                return ['ok' => false, 'error' => 'Format daftar kategori Moodle tidak sesuai.', 'items' => []];
            }

            $items = collect($raw)
                ->filter(fn ($row) => is_array($row) && isset($row['id']))
                ->map(fn (array $row) => [
                    'id' => (int) $row['id'],
                    'name' => (string) ($row['name'] ?? '-'),
                    'parent' => (int) ($row['parent'] ?? 0),
                    'coursecount' => (int) ($row['coursecount'] ?? 0),
                    'depth' => (int) ($row['depth'] ?? 1),
                    'idnumber' => (string) ($row['idnumber'] ?? ''),
                ])
                ->values()
                ->all();

            return ['ok' => true, 'items' => $items];
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => $e->getMessage(), 'items' => []];
        }
    }

    public function getCourses(?int $categoryId = null, ?string $search = null): array
    {
        $source = $categoryId ? 'category' : 'all';

        try {
            $params = $categoryId
                ? ['field' => 'category', 'value' => (string) $categoryId]
                : [];

            $res = $this->call('core_course_get_courses_by_field', $params);
            $rawCourses = is_array($res) ? ($res['courses'] ?? $res) : [];
        } catch (\Throwable $e) {
            // Fallback to courses enrolled by the token owner when global course listing is restricted
            try {
                $siteInfo = Setting::get(self::KEY_LAST_SITE_INFO, null);
                $userId = is_array($siteInfo) ? ($siteInfo['userid'] ?? null) : null;
                if (! $userId) {
                    $tested = $this->testConnection();
                    $userId = $tested['userid'] ?? null;
                }
                if (! $userId) {
                    return ['ok' => false, 'error' => $e->getMessage(), 'source' => $source, 'total' => 0, 'items' => []];
                }

                $rawCourses = $this->call('core_enrol_get_users_courses', ['userid' => (int) $userId]);
                $source = 'user_enrolled';
            } catch (\Throwable $fallbackEx) {
                return ['ok' => false, 'error' => $e->getMessage(), 'source' => $source, 'total' => 0, 'items' => []];
            }
        }

        $q = mb_strtolower(trim((string) $search));

        $items = collect(is_array($rawCourses) ? $rawCourses : [])
            ->filter(fn ($row) => is_array($row) && (int) ($row['id'] ?? 0) > 1)
            ->when($categoryId && $source === 'user_enrolled', function ($col) use ($categoryId) {
                return $col->filter(fn (array $row) => (int) ($row['category'] ?? $row['categoryid'] ?? 0) === $categoryId);
            })
            ->map(fn (array $row) => [
                'id' => (int) $row['id'],
                'shortname' => (string) ($row['shortname'] ?? ''),
                'fullname' => (string) ($row['fullname'] ?? $row['displayname'] ?? '-'),
                'categoryid' => (int) ($row['categoryid'] ?? $row['category'] ?? 0),
                'categoryname' => (string) ($row['categoryname'] ?? ''),
                'visible' => (bool) ($row['visible'] ?? true),
                'startdate' => ! empty($row['startdate']) ? Carbon::createFromTimestamp((int) $row['startdate'])->format('d M Y') : null,
                'enddate' => ! empty($row['enddate']) ? Carbon::createFromTimestamp((int) $row['enddate'])->format('d M Y') : null,
                'enrolledusercount' => isset($row['enrolledusercount']) ? (int) $row['enrolledusercount'] : null,
                'format' => (string) ($row['format'] ?? 'topics'),
            ])
            ->when($q !== '', function ($col) use ($q) {
                return $col->filter(function (array $row) use ($q) {
                    return str_contains(mb_strtolower($row['fullname']), $q)
                        || str_contains(mb_strtolower($row['shortname']), $q)
                        || str_contains(mb_strtolower($row['categoryname']), $q);
                });
            })
            ->values()
            ->all();

        return [
            'ok' => true,
            'source' => $source,
            'total' => count($items),
            'items' => $items,
        ];
    }

    public function getCourseDetail(int $courseId): array
    {
        $teachers = [];
        $students = [];
        $enrolledError = null;

        try {
            $usersRaw = $this->call('core_enrol_get_enrolled_users', ['courseid' => $courseId]);
            foreach (is_array($usersRaw) ? $usersRaw : [] as $user) {
                if (! is_array($user)) {
                    continue;
                }

                $roles = collect($user['roles'] ?? [])
                    ->pluck('shortname')
                    ->filter()
                    ->values()
                    ->all();

                $lastAccess = isset($user['lastaccess']) ? (int) $user['lastaccess'] : 0;
                $entry = [
                    'id' => (int) ($user['id'] ?? 0),
                    'fullname' => (string) ($user['fullname'] ?? '-'),
                    'username' => (string) ($user['username'] ?? ''),
                    'email' => (string) ($user['email'] ?? ''),
                    'roles' => $roles,
                    'lastaccess' => $lastAccess,
                    'lastaccess_human' => $lastAccess > 0
                        ? Carbon::createFromTimestamp($lastAccess)->locale('id')->diffForHumans()
                        : 'Belum pernah akses',
                ];

                $isTeacher = collect($roles)->contains(
                    fn ($r) => in_array($r, ['editingteacher', 'teacher', 'manager', 'coursecreator'], true)
                );

                if ($isTeacher) {
                    $teachers[] = $entry;
                } else {
                    $students[] = $entry;
                }
            }
        } catch (\Throwable $e) {
            $enrolledError = $e->getMessage();
        }

        $sections = [];
        $moduleTypeCounts = [];
        $contentsError = null;

        try {
            $sectionsRaw = $this->call('core_course_get_contents', ['courseid' => $courseId]);
            foreach (is_array($sectionsRaw) ? $sectionsRaw : [] as $sec) {
                if (! is_array($sec)) {
                    continue;
                }

                $modules = collect($sec['modules'] ?? [])
                    ->filter(fn ($m) => is_array($m))
                    ->map(function (array $m) use (&$moduleTypeCounts) {
                        $modname = (string) ($m['modname'] ?? 'other');
                        $moduleTypeCounts[$modname] = ($moduleTypeCounts[$modname] ?? 0) + 1;

                        return [
                            'id' => (int) ($m['id'] ?? 0),
                            'name' => (string) ($m['name'] ?? '-'),
                            'modname' => $modname,
                            'modplural' => (string) ($m['modplural'] ?? $modname),
                            'visible' => (bool) ($m['visible'] ?? true),
                        ];
                    })
                    ->values()
                    ->all();

                $sections[] = [
                    'id' => (int) ($sec['id'] ?? 0),
                    'name' => (string) ($sec['name'] ?? 'Pertemuan'),
                    'section' => (int) ($sec['section'] ?? 0),
                    'modules_count' => count($modules),
                    'modules' => $modules,
                ];
            }
        } catch (\Throwable $e) {
            $contentsError = $e->getMessage();
        }

        $assignments = [];
        $assignmentsError = null;

        try {
            $assignRaw = $this->call('mod_assign_get_assignments', ['courseids' => [$courseId]]);
            $courseAssignments = $assignRaw['courses'][0]['assignments'] ?? [];
            foreach (is_array($courseAssignments) ? $courseAssignments : [] as $assign) {
                if (! is_array($assign)) {
                    continue;
                }

                $due = isset($assign['duedate']) ? (int) $assign['duedate'] : 0;
                $assignments[] = [
                    'id' => (int) ($assign['id'] ?? 0),
                    'name' => (string) ($assign['name'] ?? '-'),
                    'duedate' => $due,
                    'duedate_formatted' => $due > 0
                        ? Carbon::createFromTimestamp($due)->timezone(config('app.timezone', 'Asia/Jakarta'))->format('d M Y, H:i')
                        : 'Tidak ada batas waktu',
                    'grade' => isset($assign['grade']) ? (int) $assign['grade'] : null,
                ];
            }
        } catch (\Throwable $e) {
            $assignmentsError = $e->getMessage();
        }

        return [
            'course_id' => $courseId,
            'teachers' => $teachers,
            'students' => $students,
            'enrolled_error' => $enrolledError,
            'sections' => $sections,
            'module_type_counts' => $moduleTypeCounts,
            'contents_error' => $contentsError,
            'assignments' => $assignments,
            'assignments_error' => $assignmentsError,
        ];
    }
}
