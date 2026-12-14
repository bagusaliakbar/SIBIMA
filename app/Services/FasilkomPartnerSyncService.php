<?php

namespace App\Services;

use App\Models\MbkmPartner;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class FasilkomPartnerSyncService
{
    public const BASE_URL = 'https://fasilkom.unsub.ac.id/kerjasama';
    public const MAX_PAGES = 20;

    /**
     * Tarik daftar mitra dan MoU/PKS dari laman kerjasama FASILKOM UNSUB secara idempoten.
     *
     * @return array{imported: int, skipped: int, pages_scanned: int, total_found: int}
     */
    public function sync(): array
    {
        $firstHtml = $this->fetchPageHtml(1);
        $maxPage = $this->detectMaxPage($firstHtml);

        $allCards = $this->parseCardsFromHtml($firstHtml);
        $pagesScanned = 1;

        for ($page = 2; $page <= $maxPage; $page++) {
            $html = $this->fetchPageHtml($page);
            $cards = $this->parseCardsFromHtml($html);
            if ($cards === []) {
                break;
            }
            $allCards = array_merge($allCards, $cards);
            $pagesScanned++;
        }

        $existingNames = MbkmPartner::query()
            ->pluck('name')
            ->mapWithKeys(fn (string $name) => [$this->normalizeName($name) => true])
            ->all();

        $imported = 0;
        $skipped = 0;

        foreach ($allCards as $card) {
            $name = trim((string) ($card['name'] ?? ''));
            if ($name === '') {
                continue;
            }

            $normName = $this->normalizeName($name);
            if (isset($existingNames[$normName])) {
                $skipped++;
                continue;
            }

            $agreement = trim((string) ($card['agreement'] ?? ''));
            $desc = trim((string) ($card['desc'] ?? ''));
            $link = trim((string) ($card['link'] ?? ''));

            $notesParts = [];
            if ($desc !== '') {
                $notesParts[] = $desc;
            }
            if ($link !== '' && filter_var($link, FILTER_VALIDATE_URL) && preg_match('#^https?://#i', $link)) {
                $notesParts[] = 'Website: ' . $link;
            }
            $notesParts[] = 'Sumber: fasilkom.unsub.ac.id/kerjasama';

            MbkmPartner::create([
                'name' => mb_substr($name, 0, 200),
                'category' => $this->mapCategory((string) ($card['type'] ?? ''), $name),
                'mou_number' => $agreement !== '' ? mb_substr("{$agreement} (Web Fasilkom)", 0, 120) : null,
                'is_active' => true,
                'notes' => implode("\n", $notesParts),
            ]);

            $existingNames[$normName] = true;
            $imported++;
        }

        return [
            'imported' => $imported,
            'skipped' => $skipped,
            'pages_scanned' => $pagesScanned,
            'total_found' => count($allCards),
        ];
    }

    private function fetchPageHtml(int $page): string
    {
        $url = self::BASE_URL . '?page=' . $page;
        $response = Http::timeout(15)
            ->withoutVerifying()
            ->withHeaders(['User-Agent' => 'SIBIMA-Fasilkom-Sync/1.0'])
            ->get($url);

        if (! $response->successful()) {
            throw new RuntimeException("Gagal mengambil data dari {$url} (HTTP {$response->status()}).");
        }

        return (string) $response->body();
    }

    private function detectMaxPage(string $html): int
    {
        preg_match_all('/[?&]page=(\d+)/i', $html, $matches);
        $pages = array_map('intval', $matches[1] ?? []);
        $max = $pages !== [] ? max($pages) : 1;

        return max(1, min(self::MAX_PAGES, $max));
    }

    /**
     * @return array<int, array{name: string, type: string, desc: string, agreement: string, link: string}>
     */
    private function parseCardsFromHtml(string $html): array
    {
        if (trim($html) === '') {
            return [];
        }

        $dom = new \DOMDocument();
        $prev = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8" ?>' . $html);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        $xpath = new \DOMXPath($dom);
        $cardNodes = $xpath->query("//*[contains(concat(' ', normalize-space(@class), ' '), ' partner-card ')]");
        if (! $cardNodes) {
            return [];
        }

        $cards = [];
        foreach ($cardNodes as $card) {
            $name = $this->extractText($xpath, ".//*[contains(concat(' ', normalize-space(@class), ' '), ' partner-name ')]", $card);
            if ($name === '') {
                continue;
            }

            $type = $this->extractText($xpath, ".//*[contains(concat(' ', normalize-space(@class), ' '), ' partner-type-badge ')]", $card);
            $desc = $this->extractText($xpath, ".//*[contains(concat(' ', normalize-space(@class), ' '), ' partner-desc ')]", $card);
            $agreement = $this->extractText($xpath, ".//*[contains(concat(' ', normalize-space(@class), ' '), ' partner-agreement ')]", $card);

            $linkNode = $xpath->query(".//a[contains(concat(' ', normalize-space(@class), ' '), ' partner-link ')]", $card)->item(0);
            $link = $linkNode instanceof \DOMElement ? trim($linkNode->getAttribute('href')) : '';

            $cards[] = [
                'name' => $name,
                'type' => $type,
                'desc' => $desc,
                'agreement' => $agreement,
                'link' => $link,
            ];
        }

        return $cards;
    }

    private function extractText(\DOMXPath $xpath, string $query, \DOMNode $context): string
    {
        $node = $xpath->query($query, $context)->item(0);
        if (! $node) {
            return '';
        }

        return trim((string) preg_replace('/\s+/', ' ', $node->textContent));
    }

    private function normalizeName(string $name): string
    {
        return mb_strtolower(trim((string) preg_replace('/\s+/', ' ', $name)));
    }

    private function mapCategory(string $rawType, string $name): string
    {
        $type = mb_strtolower($rawType);
        $lowerName = mb_strtolower($name);

        if (str_contains($type, 'industri')) {
            return 'Perusahaan/Industri';
        }

        if (str_contains($type, 'pemerintah')) {
            if (str_contains($lowerName, 'desa') || str_contains($lowerName, 'bumdes')) {
                return 'Desa/Komunitas';
            }

            return 'Instansi Pemerintah';
        }

        if (str_contains($type, 'akademik')) {
            foreach (['universitas', 'institut', 'politeknik', 'akademi', 'sekolah tinggi', 'fakultas'] as $kw) {
                if (str_contains($lowerName, $kw)) {
                    return 'Perguruan Tinggi';
                }
            }

            return 'Sekolah/Satuan Pendidikan';
        }

        if (str_contains($type, 'internasional')) {
            foreach (['university', 'college', 'institute', 'universitas'] as $kw) {
                if (str_contains($lowerName, $kw)) {
                    return 'Perguruan Tinggi';
                }
            }

            return 'Lembaga Riset/NGO';
        }

        return MbkmPartner::CATEGORIES[0];
    }
}
