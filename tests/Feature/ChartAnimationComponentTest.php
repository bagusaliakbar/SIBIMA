<?php

namespace Tests\Feature;

use App\Models\Thesis;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChartAnimationComponentTest extends TestCase
{
    use RefreshDatabase;

    public function test_analytics_dashboard_and_monitoring_pages_include_enterprise_smooth_chart_animations(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $dosen = User::factory()->create([
            'role' => 'dosen',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $student = User::factory()->create([
            'role' => 'mahasiswa',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        Thesis::create([
            'student_id' => $student->id,
            'pembimbing1_id' => $dosen->id,
            'title' => 'Pengembangan Sistem Analitik Akademik',
            'status' => 'active',
        ]);

        // 1. Analytics Page (13 charts)
        $analyticsRes = $this->actingAs($admin)->get(route('analytics.index'));
        $analyticsRes->assertStatus(200);
        $analyticsRes->assertSee('window.sibimaCreateAnimatedChart', false);
        $analyticsRes->assertSee('window.sibimaEnsureChartRendered', false);
        $analyticsRes->assertSee("easing: 'easeOutQuart'", false);
        $analyticsRes->assertSee('IntersectionObserver', false);

        // 2. Admin Dashboard (9 charts in Tab 2)
        $adminDashRes = $this->actingAs($admin)->get(route('dashboard'));
        $adminDashRes->assertStatus(200);
        $adminDashRes->assertSee('window.sibimaCreateAnimatedChart', false);
        $adminDashRes->assertSee("easing: 'easeOutQuart'", false);

        // 3. Dosen Dashboard (2 charts)
        $dosenDashRes = $this->actingAs($dosen)->get(route('dashboard'));
        $dosenDashRes->assertStatus(200);
        $dosenDashRes->assertSee('window.sibimaCreateAnimatedChart', false);

        // 4. Monitoring Page (1 chart)
        $monitoringRes = $this->actingAs($admin)->get(route('monitoring.index'));
        $monitoringRes->assertStatus(200);
        $monitoringRes->assertSee('window.sibimaCreateAnimatedChart', false);
        $monitoringRes->assertSee('monitoringSupervisorChart', false);
    }
}
