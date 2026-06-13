<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Student;
use App\Models\Section;
use App\Models\User;
use App\Models\SchoolYear;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendancePaginationBenchmarkTest extends TestCase
{
    use RefreshDatabase;

    public function test_attendance_index_performance()
    {
        // Setup data
        $role = Role::firstOrCreate(['name' => 'Student']);
        $adminRole = Role::firstOrCreate(['name' => 'Super Admin']);

        $schoolYear = SchoolYear::create([
            'label' => '2023-2024',
            'start_date' => '2023-08-01',
            'end_date' => '2024-05-31',
            'is_active' => true
        ]);

        $user = User::factory()->create(['role_id' => $role->id]);
        $adminUser = User::factory()->create(['role_id' => $adminRole->id]);

        $student = Student::create([
            'user_id' => $user->id,
            'school_year_id' => $schoolYear->id,
            'student_number' => 'STU-001',
            'gender' => 'Male',
            'birth_date' => '2005-01-01',
            'address' => '123 Main St',
            'guardian_name' => 'John Doe Sr.',
            'guardian_contact' => '1234567890'
        ]);

        $subject = Subject::create([
            'name' => 'Math',
            'code' => 'MTH101',
            'description' => 'Basic Math'
        ]);

        $teacherUser = User::factory()->create(['role_id' => Role::firstOrCreate(['name' => 'Teacher'])->id]);
        $teacher = Teacher::create([
            'user_id' => $teacherUser->id,
            'employee_number' => 'TCH-001',
            'department' => 'Math',
            'hired_date' => '2020-01-01'
        ]);

        $section = Section::create([
            'school_year_id' => $schoolYear->id,
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
            'name' => 'Section A'
        ]);

        // Create 2000 attendances
        $attendances = [];
        for ($i = 0; $i < 2000; $i++) {
            $attendances[] = [
                'student_id' => $student->id,
                'section_id' => $section->id,
                'date' => date('Y-m-d', strtotime("-$i days")),
                'status' => 'present',
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }
        Attendance::insert($attendances);

        // Authenticate
        $this->actingAs($adminUser);

        // Measure time
        $start = microtime(true);
        $response = $this->getJson('/api/attendances');
        $end = microtime(true);

        $timeTaken = ($end - $start) * 1000; // in milliseconds

        $response->assertStatus(200);

        $content = json_decode($response->getContent(), true);
        if (isset($content['data'])) {
            $this->assertCount(15, $content['data']);
        }
    }
}
