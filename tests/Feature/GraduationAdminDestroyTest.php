<?php

namespace Tests\Feature;

use App\Models\Graduation;
use App\Models\Thesis;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GraduationAdminDestroyTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_admin_or_kaprodi_can_delete_graduation_record(): void
    {
        $kaprodi = User::factory()->create(['role' => 'kaprodi', 'name' => 'Kaprodi Uji']);
        $student = User::factory()->create(['role' => 'mahasiswa', 'name' => 'Mahasiswa Uji', 'identifier' => 'D1A220407']);

        $thesis = Thesis::create([
            'student_id' => $student->id,
            'title' => 'Evaluasi Usability Website Uji',
            'status' => 'completed',
        ]);

        $graduation = Graduation::create([
            'thesis_id' => $thesis->id,
            'student_id' => $student->id,
            'status' => 'approved',
            'skl_number' => '012/SKL/FASILKOM-UNSUB/2026',
            'graduation_date' => '2026-12-01',
            'gpa' => 3.75,
            'predicate' => 'Dengan Pujian (Cum Laude)',
        ]);

        // Index page renders delete button for Kaprodi
        $this->actingAs($kaprodi)
            ->get(route('graduations.index'))
            ->assertOk()
            ->assertSee('Hapus Data Yudisium');

        // Student cannot delete graduation record
        $this->actingAs($student)
            ->delete(route('graduations.destroy', $graduation))
            ->assertForbidden();

        // Kaprodi can delete graduation record
        $this->actingAs($kaprodi)
            ->delete(route('graduations.destroy', $graduation))
            ->assertRedirect(route('graduations.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('graduations', [
            'id' => $graduation->id,
        ]);
    }
}
