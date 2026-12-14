<?php

namespace App\Services;

use App\Models\MbkmLogbook;
use App\Models\MbkmRegistration;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use RuntimeException;

class MbkmLogbookImportService
{
    /**
     * Import logbook MBKM dari file Excel/CSV atau tabel Word (.docx).
     *
     * @return array{imported: int, skipped: int, invalid: int}
     */
    public function import(MbkmRegistration $registration, UploadedFile $file, string $defaultStatus, int $reviewerId): array
    {
        $ext = mb_strtolower((string) $file->getClientOriginalExtension());
        $tables = $ext === 'docx'
            ? $this->extractTablesFromDocx($file->getRealPath())
            : $this->extractTablesFromExcel($file);

        if ($tables === []) {
            throw new RuntimeException('Tidak ada baris tabel yang dapat dibaca dari berkas yang diunggah.');
        }

        $existingKeys = MbkmLogbook::query()
            ->where('mbkm_registration_id', $registration->id)
            ->get(['log_date', 'activity_summary'])
            ->mapWithKeys(fn (MbkmLogbook $l) => [$this->dedupKey($l->log_date?->toDateString() ?? '', (string) $l->activity_summary) => true])
            ->all();

        $imported = 0;
        $skipped = 0;
        $invalid = 0;

        foreach ($tables as $rows) {
            if (count($rows) < 2) {
                continue;
            }

            $colMap = $this->detectColumns($rows[0]);
            if ($colMap['summary'] === null) {
                continue;
            }

            $isBogusWeekSeries = $this->detectBogusWeekSeries($rows, $colMap);

            for ($i = 1; $i < count($rows); $i++) {
                $row = $rows[$i];
                $summary = trim((string) ($row[$colMap['summary']] ?? ''));
                if ($summary === '' || mb_strlen($summary) < 3) {
                    continue;
                }

                $rawDate = $colMap['date'] !== null ? ($row[$colMap['date']] ?? null) : null;
                $logDate = $this->parseDate($rawDate);
                if ($logDate === null) {
                    $invalid++;
                    continue;
                }

                $key = $this->dedupKey($logDate, $summary);
                if (isset($existingKeys[$key])) {
                    $skipped++;
                    continue;
                }

                $startTime = $colMap['start_time'] !== null ? $this->parseTime($row[$colMap['start_time']] ?? null) : null;
                $endTime = $colMap['end_time'] !== null ? $this->parseTime($row[$colMap['end_time']] ?? null) : null;

                $hours = 8.0;
                if ($startTime !== null && $endTime !== null) {
                    [$sh, $sm] = array_map('intval', explode(':', $startTime));
                    [$eh, $em] = array_map('intval', explode(':', $endTime));
                    $diff = ($eh * 60 + $em) - ($sh * 60 + $sm);
                    if ($diff > 0) {
                        $hours = round($diff / 60, 2);
                    }
                } elseif ($colMap['hours'] !== null) {
                    $rawHours = str_replace(',', '.', trim((string) ($row[$colMap['hours']] ?? '')));
                    if (preg_match('/(\d+(?:\.\d+)?)/', $rawHours, $hm)) {
                        $parsedHours = (float) $hm[1];
                        if ($parsedHours >= 0.25 && $parsedHours <= 24) {
                            $hours = round($parsedHours, 2);
                        }
                    }
                }

                $weekNumber = null;
                if ($colMap['week'] !== null && ! $isBogusWeekSeries) {
                    $rawWeek = trim((string) ($row[$colMap['week']] ?? ''));
                    if (preg_match('/\d+/', $rawWeek, $wm)) {
                        $w = (int) $wm[0];
                        if ($w >= 1 && $w <= 24) {
                            $weekNumber = $w;
                        }
                    }
                }
                if ($weekNumber === null) {
                    $weekNumber = $this->computeWeekNumber($logDate, $registration->start_date);
                }

                $attachmentPath = null;
                if ($colMap['link'] !== null) {
                    $rawLink = trim((string) ($row[$colMap['link']] ?? ''));
                    if ($rawLink !== '' && filter_var($rawLink, FILTER_VALIDATE_URL) && preg_match('#^https?://#i', $rawLink)) {
                        $attachmentPath = mb_substr($rawLink, 0, 255);
                    }
                }

                MbkmLogbook::create([
                    'mbkm_registration_id' => $registration->id,
                    'student_id' => $registration->student_id,
                    'log_date' => $logDate,
                    'start_time' => $startTime,
                    'end_time' => $endTime,
                    'week_number' => $weekNumber,
                    'hours' => $hours,
                    'activity_summary' => mb_substr($summary, 0, 3000),
                    'attachment_path' => $attachmentPath,
                    'status' => $defaultStatus,
                    'reviewed_by' => $defaultStatus === MbkmLogbook::STATUS_APPROVED ? $reviewerId : null,
                    'reviewed_at' => $defaultStatus === MbkmLogbook::STATUS_APPROVED ? now() : null,
                ]);

                $existingKeys[$key] = true;
                $imported++;
            }
        }

        return [
            'imported' => $imported,
            'skipped' => $skipped,
            'invalid' => $invalid,
        ];
    }

    /**
     * @return array<int, array<int, array<int, mixed>>>
     */
    private function extractTablesFromExcel(UploadedFile $file): array
    {
        $sheets = Excel::toArray([], $file);
        $firstSheet = $sheets[0] ?? [];

        return $firstSheet !== [] ? [$firstSheet] : [];
    }

    /**
     * @return array<int, array<int, array<int, string>>>
     */
    private function extractTablesFromDocx(string $path): array
    {
        if (! class_exists(\ZipArchive::class)) {
            \PhpOffice\PhpWord\Settings::setZipClass(\PhpOffice\PhpWord\Settings::PCLZIP);
        }

        $zip = new \PhpOffice\PhpWord\Shared\ZipArchive();
        if ($zip->open($path) !== true) {
            throw new RuntimeException('Berkas Word (.docx) tidak dapat dibuka atau rusak.');
        }

        $xml = $zip->getFromName('word/document.xml');
        $zip->close();

        if ($xml === false || trim($xml) === '') {
            throw new RuntimeException('Isi dokumen Word (.docx) tidak ditemukan.');
        }

        $dom = new \DOMDocument();
        $prev = libxml_use_internal_errors(true);
        $dom->loadXML($xml);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        $xpath = new \DOMXPath($dom);
        $xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');

        $tables = [];
        foreach ($xpath->query('//w:tbl') as $tbl) {
            $rows = [];
            foreach ($xpath->query('./w:tr', $tbl) as $tr) {
                $cells = [];
                foreach ($xpath->query('./w:tc', $tr) as $tc) {
                    $paragraphs = [];
                    foreach ($xpath->query('.//w:p', $tc) as $p) {
                        $text = trim((string) preg_replace('/\s+/', ' ', $p->textContent));
                        if ($text !== '') {
                            $paragraphs[] = $text;
                        }
                    }
                    $cells[] = implode(' ', $paragraphs);
                }
                if ($cells !== []) {
                    $rows[] = $cells;
                }
            }
            if ($rows !== []) {
                $tables[] = $rows;
            }
        }

        return $tables;
    }

    /**
     * @param  array<int, mixed>  $headerRow
     * @return array{date: ?int, start_time: ?int, end_time: ?int, hours: ?int, week: ?int, summary: ?int, link: ?int}
     */
    private function detectColumns(array $headerRow): array
    {
        $map = [
            'date' => null,
            'start_time' => null,
            'end_time' => null,
            'hours' => null,
            'week' => null,
            'summary' => null,
            'link' => null,
        ];

        foreach ($headerRow as $idx => $rawHeader) {
            $h = mb_strtolower(trim((string) preg_replace('/[^a-zA-Z0-9]+/', ' ', (string) $rawHeader)));
            if ($h === '') {
                continue;
            }

            if ($map['date'] === null && (str_contains($h, 'tanggal') || $h === 'tgl' || str_contains($h, 'hari') || str_contains($h, 'date'))) {
                $map['date'] = $idx;
            } elseif ($map['start_time'] === null && (str_contains($h, 'jam mulai') || str_contains($h, 'mulai') || str_contains($h, 'start'))) {
                $map['start_time'] = $idx;
            } elseif ($map['end_time'] === null && (str_contains($h, 'jam selesai') || str_contains($h, 'selesai') || str_contains($h, 'end'))) {
                $map['end_time'] = $idx;
            } elseif ($map['hours'] === null && (str_contains($h, 'durasi') || $h === 'jam' || str_contains($h, 'hours'))) {
                $map['hours'] = $idx;
            } elseif ($map['week'] === null && (str_contains($h, 'minggu') || str_contains($h, 'week'))) {
                $map['week'] = $idx;
            } elseif ($map['summary'] === null && (str_contains($h, 'penjelasan') || str_contains($h, 'uraian') || str_contains($h, 'kegiatan') || str_contains($h, 'aktivitas') || str_contains($h, 'activity'))) {
                $map['summary'] = $idx;
            } elseif ($map['link'] === null && (str_contains($h, 'link') || str_contains($h, 'bukti') || str_contains($h, 'gdrive') || str_contains($h, 'drive') || str_contains($h, 'output'))) {
                $map['link'] = $idx;
            }
        }

        return $map;
    }

    private function parseDate(mixed $raw): ?string
    {
        if ($raw === null || $raw === '') {
            return null;
        }

        if (is_numeric($raw) && (float) $raw > 20000) {
            try {
                return Carbon::instance(ExcelDate::excelToDateTimeObject((float) $raw))->toDateString();
            } catch (\Throwable) {
                // Fallback to text parsing
            }
        }

        $text = trim((string) $raw);
        $text = preg_replace('/^(senin|selasa|rabu|kamis|jumat|jum\'at|sabtu|minggu)\s*,?\s*/i', '', $text) ?? $text;

        $indoMonths = [
            'januari' => 'January', 'jan' => 'Jan',
            'februari' => 'February', 'feb' => 'Feb',
            'maret' => 'March', 'mar' => 'Mar',
            'april' => 'April', 'apr' => 'Apr',
            'mei' => 'May',
            'juni' => 'June', 'jun' => 'Jun',
            'juli' => 'July', 'jul' => 'Jul',
            'agustus' => 'August', 'agu' => 'Aug', 'agt' => 'Aug',
            'september' => 'September', 'sep' => 'Sep', 'sept' => 'Sep',
            'oktober' => 'October', 'okt' => 'Oct',
            'november' => 'November', 'nov' => 'Nov',
            'desember' => 'December', 'des' => 'Dec',
        ];

        $replaced = preg_replace_callback('/\b([a-zA-Z]+)\b/', function ($m) use ($indoMonths) {
            $k = mb_strtolower($m[1]);

            return $indoMonths[$k] ?? $m[1];
        }, $text) ?? $text;

        foreach (['Y-m-d', 'd/m/Y', 'd-m-Y', 'd.m.Y', 'd F Y', 'd M Y', 'j F Y', 'j M Y'] as $fmt) {
            try {
                $dt = Carbon::createFromFormat($fmt, $replaced);
                if ($dt !== false) {
                    return $dt->toDateString();
                }
            } catch (\Throwable) {
                // Try next format
            }
        }

        try {
            return Carbon::parse($replaced)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }

    private function parseTime(mixed $raw): ?string
    {
        if ($raw === null || $raw === '') {
            return null;
        }

        if (is_numeric($raw) && (float) $raw >= 0 && (float) $raw < 1) {
            try {
                return Carbon::instance(ExcelDate::excelToDateTimeObject((float) $raw))->format('H:i');
            } catch (\Throwable) {
                // Fallback to text parsing
            }
        }

        $text = trim((string) $raw);
        if (preg_match('/(\d{1,2})[:.](\d{2})/', $text, $m)) {
            $h = (int) $m[1];
            $min = (int) $m[2];
            if ($h >= 0 && $h <= 23 && $min >= 0 && $min <= 59) {
                return sprintf('%02d:%02d', $h, $min);
            }
        }

        return null;
    }

    private function dedupKey(string $logDate, string $summary): string
    {
        $normSummary = mb_strtolower(trim((string) preg_replace('/\s+/', ' ', $summary)));

        return $logDate . '|' . mb_substr($normSummary, 0, 80);
    }

    /**
     * Deteksi jika kolom minggu_ke berisi nomor urut baris (auto-fill Excel seperti 1..50).
     *
     * @param  array<int, array<int, mixed>>  $rows
     * @param  array{date: ?int, start_time: ?int, end_time: ?int, hours: ?int, week: ?int, summary: ?int, link: ?int}  $colMap
     */
    private function detectBogusWeekSeries(array $rows, array $colMap): bool
    {
        if ($colMap['week'] === null) {
            return false;
        }

        $weekValues = [];
        $isoWeeks = [];

        for ($i = 1; $i < count($rows); $i++) {
            $row = $rows[$i];
            $rawWeek = trim((string) ($row[$colMap['week']] ?? ''));
            if (preg_match('/\d+/', $rawWeek, $wm)) {
                $w = (int) $wm[0];
                if ($w > 0) {
                    $weekValues[] = $w;
                    $rawDate = $colMap['date'] !== null ? ($row[$colMap['date']] ?? null) : null;
                    $parsedDate = $this->parseDate($rawDate);
                    if ($parsedDate !== null) {
                        $dt = Carbon::parse($parsedDate);
                        $isoWeeks[] = $dt->isoWeekYear . '-' . $dt->isoWeek;
                    }
                }
            }
        }

        if ($weekValues === []) {
            return false;
        }

        if (max($weekValues) > 24) {
            return true;
        }

        return count($weekValues) >= 4
            && count(array_unique($weekValues)) === count($weekValues)
            && count($isoWeeks) === count($weekValues)
            && count(array_unique($isoWeeks)) < count($weekValues);
    }

    private function computeWeekNumber(string $logDate, ?Carbon $baseStartDate): ?int
    {
        if ($baseStartDate === null) {
            return null;
        }

        $days = (int) $baseStartDate->copy()->startOfDay()->diffInDays(Carbon::parse($logDate)->startOfDay(), false);

        return $days < 0 ? 1 : min(52, (int) floor($days / 7) + 1);
    }
}
