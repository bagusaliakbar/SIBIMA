<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_is_displayed(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->get('/profile');

        $response->assertOk();
    }

    public function test_profile_information_can_be_updated(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => 'test@example.com',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $user->refresh();

        $this->assertSame('Test User', $user->name);
        $this->assertSame('test@example.com', $user->email);
        $this->assertNull($user->email_verified_at);
    }

    public function test_email_verification_status_is_unchanged_when_the_email_address_is_unchanged(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => $user->email,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertNotNull($user->refresh()->email_verified_at);
    }

    public function test_user_can_delete_their_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->delete('/profile', [
                'password' => 'password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/');

        $this->assertGuest();
        $this->assertNull($user->fresh());
    }

    public function test_correct_password_must_be_provided_to_delete_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->delete('/profile', [
                'password' => 'wrong-password',
            ]);

        $response
            ->assertSessionHasErrorsIn('userDeletion', 'password')
            ->assertRedirect('/profile');

        $this->assertNotNull($user->fresh());
    }

    public function test_mitra_can_update_nip_nik_identifier_while_non_mitra_cannot(): void
    {
        $mitra = User::factory()->create([
            'role' => 'mitra',
            'identifier' => 'mitradkupp3',
            'nip_nik' => null,
        ]);

        $this->actingAs($mitra)
            ->get('/profile')
            ->assertOk()
            ->assertSee('NIP / NIK');

        $this->actingAs($mitra)
            ->patch('/profile', [
                'name' => $mitra->name,
                'email' => $mitra->email,
                'nip_nik' => '198701012020121001',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertSame('198701012020121001', $mitra->fresh()->nip_nik);
        $this->assertSame('mitradkupp3', $mitra->fresh()->identifier);

        $mahasiswa = User::factory()->create([
            'role' => 'mahasiswa',
            'identifier' => 'D1A230001',
            'nip_nik' => null,
        ]);

        $this->actingAs($mahasiswa)
            ->patch('/profile', [
                'name' => $mahasiswa->name,
                'email' => $mahasiswa->email,
                'nip_nik' => 'HACKED999',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertNull($mahasiswa->fresh()->nip_nik);
    }
}
