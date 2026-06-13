<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentMassAssignmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_update_ignores_unvalidated_fields()
    {
        // Setup data
        $role = Role::firstOrCreate(['name' => 'Admin']);
        $user = User::factory()->create(['role_id' => $role->id]);

        $schoolYear = SchoolYear::create([
            'label' => '2023-2024',
            'start_date' => '2023-08-01',
            'end_date' => '2024-05-31',
            'is_active' => true
        ]);

        $studentUser = User::factory()->create(['role_id' => Role::firstOrCreate(['name' => 'Student'])->id]);

        $student = Student::create([
            'user_id' => $studentUser->id,
            'student_number' => 'STU123',
            'gender' => 'Male',
            'birth_date' => '2000-01-01',
            'address' => '123 Main St',
            'guardian_name' => 'John Doe',
            'guardian_contact' => '1234567890',
            'school_year_id' => $schoolYear->id,
            'enrolled_at' => '2023-08-01 00:00:00',
        ]);

        $this->actingAs($user);

        // Attempt to update legitimate field and a field that should NOT be mass assignable directly (e.g. enrolled_at or arbitrary)
        $payload = [
            'address' => '456 Updated St',
            'enrolled_at' => '2020-01-01 00:00:00', // Should be ignored
            'is_active' => false // Arbitrary field should be ignored
        ];

        $response = $this->patchJson("/api/students/{$student->id}", $payload);

        $response->assertStatus(200);

        // Verify that the address was updated
        $this->assertEquals('456 Updated St', $student->fresh()->address);

        // Verify that enrolled_at was NOT updated
        $this->assertEquals('2023-08-01 00:00:00', $student->fresh()->enrolled_at);
    }
}
