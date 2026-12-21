<?php

namespace Tests\Feature;

use App\Models\NeoFeederSetting;
use App\Models\StudentAcademicSnapshot;
use App\Models\User;
use App\Services\NeoFeederService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class NeoFeederIpkCalculationTest extends TestCase
{
    use RefreshDatabase;

    public function test_compute_ipk_from_grade_rows_skips_ungraded_and_uses_highest_retake(): void
    {
        $rows = [
            // First attempt D (2.0), retaken A (4.0) -> should keep 4.0
            ['kode_mata_kuliah' => 'SI101', 'sks_mata_kuliah' => 3, 'nilai_huruf' => 'D', 'nilai_indeks' => 1.0],
            ['kode_mata_kuliah' => 'SI101', 'sks_mata_kuliah' => 3, 'nilai_huruf' => 'A', 'nilai_indeks' => 4.0],
            // Normal course A (4.0)
            ['kode_mata_kuliah' => 'SI102', 'sks_mata_kuliah' => 3, 'nilai_huruf' => 'A', 'nilai_indeks' => 4.0],
            // Normal course B+ (3.5) -> total points: 3*4 + 3*4 + 2*3.5 = 31 / 8 = 3.88
            ['kode_mata_kuliah' => 'SI103', 'sks_mata_kuliah' => 2, 'nilai_huruf' => 'B+', 'nilai_indeks' => 3.5],
            // Ungraded course should be ignored
            ['kode_mata_kuliah' => 'SI104', 'sks_mata_kuliah' => 3, 'nilai_huruf' => '', 'nilai_indeks' => 0],
            ['kode_mata_kuliah' => 'SI105', 'sks_mata_kuliah' => 3, 'nilai_huruf' => '', 'nilai_indeks' => null],
        ];

        $result = NeoFeederService::computeIpkFromGradeRows($rows);

        $this->assertNotNull($result);
        $this->assertSame(8, $result['sks_total']);
        $this->assertSame(3, $result['course_count']);
        $this->assertSame(3.88, $result['ipk']);
    }

    public function test_sync_student_history_prefers_transkrip_ipk_over_stale_akm_ipk(): void
    {
        $setting = NeoFeederSetting::create([
            'ws_url' => NeoFeederSetting::DEFAULT_WS_URL,
            'username' => 'tester',
            'password' => 'secret',
            'is_enabled' => true,
        ]);

        $student = User::factory()->create([
            'role' => 'mahasiswa',
            'identifier' => 'D1A230071',
            'entry_year' => 2023,
        ]);

        Http::fake(function ($request) {
            $body = $request->data();
            $act = $body['act'] ?? '';

            if ($act === 'GetToken') {
                return Http::response(['error_code' => 0, 'data' => ['token' => 'fake-token']]);
            }

            if ($act === 'GetKRSMahasiswa') {
                return Http::response([
                    'error_code' => 0,
                    'data' => [
                        [
                            'id_periode' => '20261',
                            'id_registrasi_mahasiswa' => 'reg-123',
                            'kode_mata_kuliah' => 'SI501',
                            'nama_mata_kuliah' => 'Skripsi',
                            'sks_mata_kuliah' => 6,
                        ],
                    ],
                ]);
            }

            if ($act === 'GetListPerkuliahanMahasiswa') {
                return Http::response([
                    'error_code' => 0,
                    'data' => [
                        [
                            'id_semester' => '20261',
                            'id_registrasi_mahasiswa' => 'reg-123',
                            'nama_status_mahasiswa' => 'Aktif',
                            'ips' => 0,
                            'ipk' => 3.04, // stale AKM value
                            'sks_semester' => 6,
                            'sks_total' => 100,
                        ],
                    ],
                ]);
            }

            if ($act === 'GetRekapKHSMahasiswa') {
                return Http::response(['error_code' => 0, 'data' => []]);
            }

            if ($act === 'GetTranskripMahasiswa') {
                // Weighted average: (23 * 4.0 + 2 * 3.0) / 25 = 98 / 25 = 3.92
                return Http::response([
                    'error_code' => 0,
                    'data' => [
                        [
                            'id_registrasi_mahasiswa' => 'reg-123',
                            'kode_mata_kuliah' => 'MK1',
                            'sks_mata_kuliah' => 23,
                            'nilai_huruf' => 'A',
                            'nilai_indeks' => 4.0,
                        ],
                        [
                            'id_registrasi_mahasiswa' => 'reg-123',
                            'kode_mata_kuliah' => 'MK2',
                            'sks_mata_kuliah' => 2,
                            'nilai_huruf' => 'B',
                            'nilai_indeks' => 3.0,
                        ],
                    ],
                ]);
            }

            return Http::response(['error_code' => 0, 'data' => []]);
        });

        app(NeoFeederService::class)->syncStudentHistory($setting, $student);

        $snapshot = StudentAcademicSnapshot::where('student_id', $student->id)->firstOrFail();

        $this->assertEqualsWithDelta(3.92, (float) $snapshot->ipk, 0.001);
        $this->assertSame(25, (int) $snapshot->sks_total);
    }
}
