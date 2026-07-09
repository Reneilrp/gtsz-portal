<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\Assignment;
use App\Models\User;
use App\Models\Section;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\SchoolYear;
use App\Models\Role;

class AssignmentControllerSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_assignment_update_prevents_mass_assignment()
    {
        $role = Role::firstOrCreate(['name' => 'Admin']);
        $user = User::factory()->create(['role_id' => $role->id]);

        $schoolYear = SchoolYear::create([
            'label' => '2023-2024',
            'start_date' => '2023-08-01',
            'end_date' => '2024-05-31',
            'is_active' => true,
        ]);

        $subject = Subject::create([
            'name' => 'Mathematics',
            'code' => 'MATH101',
            'description' => 'Basic Math',
        ]);

        $teacherRole = Role::firstOrCreate(['name' => 'Teacher']);
        $teacherUser = User::factory()->create(['role_id' => $teacherRole->id]);
        $teacher = Teacher::create([
            'user_id' => $teacherUser->id,
            'employee_number' => 'T123',
            'department' => 'Math',
            'hired_date' => '2020-01-01',
        ]);

        $section = Section::create([
            'name' => 'Section A',
            'school_year_id' => $schoolYear->id,
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
            'room' => '101',
            'schedule' => 'Mon 9-10',
        ]);

        $assignment = Assignment::create([
            'section_id' => $section->id,
            'title' => 'Original Title',
            'description' => 'Original Description',
            'max_score' => 100,
            'due_date' => '2024-12-01',
        ]);

        // Attempt to update with a valid field and an injected mass-assignment field (id)
        $response = $this->actingAs($user, 'sanctum')->patchJson("/api/assignments/{$assignment->id}", [
            'title' => 'New Valid Title',
            'id' => 9999, // Mass assignment payload
            'some_random_field' => 'hacker',
        ]);

        // The update itself might succeed for 'title' but should ignore 'id' and 'some_random_field'
        $response->assertStatus(200);

        // Fetch fresh from db
        $assignment->refresh();

        $this->assertEquals('New Valid Title', $assignment->title);
        $this->assertNotEquals(9999, $assignment->id);
    }
}
