<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class SystemManagementOnlineUsersTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    public function test_admin_and_kaprodi_can_view_live_online_users_on_system_management(): void
    {
        $admin = User::factory()->create([
            'name' => 'Admin Sistem',
            'identifier' => 'ADM001',
            'role' => 'admin',
            'is_active' => true,
        ]);

        $kaprodi = User::factory()->create([
            'name' => 'Kaprodi SI',
            'identifier' => 'KPR001',
            'role' => 'kaprodi',
            'is_active' => true,
        ]);

        $student = User::factory()->create([
            'name' => 'Budi Mahasiswa',
            'identifier' => 'D1A210099',
            'role' => 'mahasiswa',
            'is_active' => true,
        ]);

        $dosen = User::factory()->create([
            'name' => 'Siti Dosen',
            'identifier' => '0412345678',
            'role' => 'dosen',
            'is_active' => true,
        ]);

        User::markOnline($admin->id);
        User::markOnline($student->id);
        User::markOnline($dosen->id);

        $this->actingAs($admin)
            ->get('/manajemen-sistem')
            ->assertOk()
            ->assertSee('Pengguna Sedang Online')
            ->assertSee('Budi Mahasiswa')
            ->assertSee('Siti Dosen');

        $this->actingAs($kaprodi)
            ->getJson('/manajemen-sistem/online-users')
            ->assertOk()
            ->assertJsonStructure([
                'total',
                'by_role' => ['mahasiswa', 'dosen', 'mitra', 'kaprodi', 'admin'],
                'users' => [
                    '*' => ['id', 'name', 'identifier', 'email', 'role', 'role_label', 'initials', 'last_active_label', 'manage_url'],
                ],
                'updated_at',
            ])
            ->assertJsonPath('by_role.mahasiswa', 1)
            ->assertJsonPath('by_role.dosen', 1);
    }

    public function test_non_manager_roles_cannot_access_online_users_endpoint(): void
    {
        $student = User::factory()->create(['role' => 'mahasiswa', 'is_active' => true]);
        $dosen = User::factory()->create(['role' => 'dosen', 'is_active' => true]);

        $this->actingAs($student)->get('/manajemen-sistem/online-users')->assertForbidden();
        $this->actingAs($dosen)->get('/manajemen-sistem/online-users')->assertForbidden();
    }
}
