<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\Student;
use App\Models\User;
use App\Models\Role;
use App\Models\SchoolYear;

class StudentControllerSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_update_prevents_mass_assignment_of_id()
    {
        $role = Role::firstOrCreate(['name' => 'Student']);

        $user1 = User::factory()->create([
            'role_id' => $role->id,
        ]);

        $user2 = User::factory()->create([
            'role_id' => $role->id,
        ]);

        $schoolYear = SchoolYear::create([
            'label' => '2023-2024',
            'start_date' => '2023-08-01',
            'end_date' => '2024-05-31',
            'is_active' => true,
        ]);

        $student = Student::create([
            'user_id' => $user1->id,
            'student_number' => 'S-12345',
            'gender' => 'Male',
            'birth_date' => '2005-01-01',
            'address' => '123 Test St',
            'guardian_name' => 'John Doe',
            'guardian_contact' => '123-456-7890',
            'school_year_id' => $schoolYear->id,
        ]);

        $response = $this->actingAs($user1)->putJson("/api/students/{$student->id}", [
            'id' => 9999, // Should be ignored by validate
            'user_id' => $user2->id, // Should update correctly as it's in validate
            'gender' => 'Female', // Should update correctly
            'is_admin' => true, // Should be ignored by validate
        ]);

        $response->assertStatus(200);

        $student->refresh();

        // Assert mass assignment protection for ID
        $this->assertNotEquals(9999, $student->id);

        // Assert other valid fields are updated
        $this->assertEquals($user2->id, $student->user_id);
        $this->assertEquals('Female', $student->gender);
    }
}
