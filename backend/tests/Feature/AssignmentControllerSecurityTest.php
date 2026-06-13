<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\Assignment;
use App\Models\Section;
use App\Models\SchoolYear;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use App\Models\Role;

class AssignmentControllerSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_update_validates_mass_assignment()
    {
        // Arrange: Create necessary relationships
        $role = Role::create(['name' => 'Teacher']);
        $user = User::factory()->create(['role_id' => $role->id]);

        $schoolYear = SchoolYear::create([
            'label' => '2023-2024',
            'start_date' => '2023-08-01',
            'end_date' => '2024-05-31',
            'is_active' => true
        ]);

        $subject = Subject::create(['name' => 'Math', 'code' => 'MATH101']);

        $teacher = Teacher::create([
            'user_id' => $user->id,
            'employee_number' => 'EMP001',
            'department' => 'Mathematics',
            'hired_date' => '2023-01-01'
        ]);

        $section = Section::create([
            'school_year_id' => $schoolYear->id,
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
            'name' => 'Section A',
            'room' => '101',
            'schedule' => 'Mon-Wed 8AM',
        ]);

        $assignment = Assignment::create([
            'section_id' => $section->id,
            'title' => 'Original Title',
            'description' => 'Original Description',
            'max_score' => 100,
            'due_date' => '2024-01-15'
        ]);

        $this->actingAs($user);

        // Attempt to mass assign unvalidated attributes
        $response = $this->putJson("/api/assignments/{$assignment->id}", [
            'title' => 'Updated Title',
            'unvalidated_attribute' => 'Should be ignored',
        ]);

        $response->assertStatus(200)
                 ->assertJsonFragment(['title' => 'Updated Title']);

        // Assert the unvalidated attribute isn't magically added or something
        $this->assertDatabaseHas('assignments', [
            'id' => $assignment->id,
            'title' => 'Updated Title',
        ]);

        // Ensure invalid foreign key is rejected
        $response = $this->putJson("/api/assignments/{$assignment->id}", [
            'section_id' => 9999, // Invalid ID
        ]);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['section_id']);
    }
}
