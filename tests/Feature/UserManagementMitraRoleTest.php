<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserManagementMitraRoleTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_filter_and_update_user_with_mitra_role(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        $this->actingAs($admin)
            ->get(route('users.create'))
            ->assertOk()
            ->assertSee('Mitra / Pembimbing Lapangan');

        $this->actingAs($admin)
            ->post(route('users.store'), [
                'name' => 'Pembimbing Mitra PT Maju',
                'email' => 'mitra@ptmaju.co.id',
                'password' => 'Password123!',
                'role' => 'mitra',
                'identifier' => 'MITRA-001',
                'phone_number' => '081234567890',
            ])
            ->assertRedirect(route('users.index'));

        $created = User::where('email', 'mitra@ptmaju.co.id')->first();
        $this->assertNotNull($created);
        $this->assertSame('mitra', $created->role);

        $this->actingAs($admin)
            ->get(route('users.index', ['role' => 'mitra']))
            ->assertOk()
            ->assertSee('Pembimbing Mitra PT Maju');

        $other = User::factory()->create(['role' => 'dosen', 'is_active' => true, 'identifier' => 'DOSEN-002']);
        $this->actingAs($admin)
            ->put(route('users.update', $other), [
                'name' => $other->name,
                'email' => $other->email,
                'role' => 'mitra',
                'identifier' => $other->identifier,
            ])
            ->assertRedirect(route('users.index'));

        $this->assertSame('mitra', $other->fresh()->role);
    }
}
