<?php

namespace Tests\Unit;

use App\Models\User;
use App\Services\StudentDistributionMapService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class StudentDistributionMapServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_subang_districts_without_regency_parse_and_resolve_immediately(): void
    {
        $service = new StudentDistributionMapService();
        $districts = [
            'Kec. Blanakan',
            'Kec. Compreng',
            'Kec. Kalijati',
            'Kec. Pagaden',
            'Kec. Dawuan',
            'Kec. Purwadadi',
            'Kec. Cikaum',
            'Kec. Binong',
            'Kec. Cipunagara',
        ];

        $students = collect($districts)->values()->map(fn (string $addr, int $i) => new User([
            'name' => "Mahasiswa {$i}",
            'identifier' => "D1A23000{$i}",
            'study_program' => 'S1 Sistem Informasi',
            'entry_year' => 2023,
            'address' => $addr,
        ]));

        foreach ($districts as $addr) {
            $parsed = $service->parseRegion($addr);
            $this->assertNotNull($parsed, "Failed to parse {$addr}");
            $this->assertTrue($parsed['is_subang'], "{$addr} should be inferred as Kab. Subang");
            $this->assertSame('Kab. Subang', $parsed['regency']);
        }

        $mapData = $service->buildMapData($students);
        $this->assertSame(count($districts), $mapData['summary']['mapped_students']);
        $this->assertSame(0, $mapData['summary']['unmapped_students']);
        $this->assertSame(count($districts), $mapData['summary']['subang_count']);
    }

    public function test_neighboring_districts_without_regency_resolve_immediately(): void
    {
        $service = new StudentDistributionMapService();

        $gantar = $service->parseRegion('Kec. Gantar');
        $anjatan = $service->parseRegion('Kec. Anjatan');

        $this->assertSame('Kab. Indramayu', $gantar['regency']);
        $this->assertFalse($gantar['is_subang']);
        $this->assertSame('Kab. Indramayu', $anjatan['regency']);
        $this->assertFalse($anjatan['is_subang']);

        $students = collect([
            new User(['name' => 'A', 'identifier' => 'D1A260040', 'study_program' => 'S1 Sistem Informasi', 'entry_year' => 2026, 'address' => 'Kec. Gantar']),
            new User(['name' => 'B', 'identifier' => 'D1A230107', 'study_program' => 'S1 Sistem Informasi', 'entry_year' => 2023, 'address' => 'Kec. Anjatan']),
        ]);

        $mapData = $service->buildMapData($students);
        $this->assertSame(2, $mapData['summary']['mapped_students']);
        $this->assertSame(0, $mapData['summary']['unmapped_students']);
        $this->assertSame(2, $mapData['summary']['outside_subang_count']);
    }

    public function test_noise_filled_village_address_resolves_via_alias(): void
    {
        $service = new StudentDistributionMapService();
        $parsed = $service->parseRegion('LAMARAN, LAMARAN, TANJUNGRASA, tidak ada');

        $this->assertNotNull($parsed);
        $this->assertSame('Patokbeusi', $parsed['district']);
        $this->assertSame('Kab. Subang', $parsed['regency']);
        $this->assertTrue($parsed['is_subang']);

        $students = collect([
            new User(['name' => 'Indri', 'identifier' => 'D1A240017', 'study_program' => 'S1 Sistem Informasi', 'entry_year' => 2024, 'address' => 'LAMARAN, LAMARAN, TANJUNGRASA, tidak ada']),
        ]);

        $mapData = $service->buildMapData($students);
        $this->assertSame(1, $mapData['summary']['mapped_students']);
        $this->assertSame(0, $mapData['summary']['unmapped_students']);
    }

    public function test_external_district_sends_clean_nominatim_query(): void
    {
        Http::fake([
            'https://nominatim.openstreetmap.org/search*' => Http::response([
                ['lat' => '-4.5256', 'lon' => '105.0752'],
            ], 200),
        ]);

        $service = new StudentDistributionMapService();
        $students = collect([
            new User(['name' => 'Eti', 'identifier' => 'D1A201006', 'study_program' => 'S1 Sistem Informasi', 'entry_year' => 2020, 'address' => 'Kec. Tulang Bawang Tengah']),
        ]);

        $result = $service->geocodeMissingRegions($students, 5);

        $this->assertSame(1, $result['processed']);
        $this->assertSame(1, $result['resolved']);
        $this->assertSame(0, $result['failed']);

        Http::assertSent(function ($request) {
            return str_contains($request->url(), 'nominatim.openstreetmap.org/search')
                && ($request['q'] ?? '') === 'Kecamatan Tulang Bawang Tengah, Indonesia';
        });
    }
}
