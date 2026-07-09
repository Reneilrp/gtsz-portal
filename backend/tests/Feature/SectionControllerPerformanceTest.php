<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\Section;
use App\Models\SchoolYear;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use App\Models\Student;
use App\Models\Role;
use Illuminate\Support\Facades\DB;

class SectionControllerPerformanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_show_section_performance()
    {
        DB::statement('PRAGMA foreign_keys = OFF;');

        $role = Role::firstOrCreate(['name' => 'Admin']);
        $user = User::factory()->create(['role_id' => $role->id]);

        $schoolYear = SchoolYear::create([
            'label' => '2023-2024',
            'start_date' => '2023-08-01',
            'end_date' => '2024-05-31',
            'is_active' => true
        ]);
        $subject = Subject::create(['name' => 'Math', 'code' => 'MATH101']);
        $teacherUser = User::factory()->create(['role_id' => Role::firstOrCreate(['name' => 'Teacher'])->id]);
        $teacher = Teacher::create([
            'user_id' => $teacherUser->id,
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

        // Attach 500 students to section
        $studentRole = Role::firstOrCreate(['name' => 'Student']);

        $students = [];
        $studentUsers = User::factory(500)->create(['role_id' => $studentRole->id]);

        foreach ($studentUsers as $su) {
            $students[] = [
                'user_id' => $su->id,
                'school_year_id' => $schoolYear->id,
                'student_number' => 'SN' . $su->id,
                'gender' => 'Other',
                'birth_date' => '2000-01-01',
                'address' => '123 Main St',
                'guardian_name' => 'John Doe',
                'guardian_contact' => '1234567890'
            ];
        }
        Student::insert($students);

        $studentIds = Student::pluck('id')->toArray();
        $section->students()->attach($studentIds);

        $this->actingAs($user);

        // Warmup
        $this->getJson("/api/sections/{$section->id}");

        $start = microtime(true);
        $response = $this->getJson("/api/sections/{$section->id}");
        $end = microtime(true);

        $response->assertStatus(200);

        $timeTaken = ($end - $start) * 1000;
        echo "\nTime taken for show section: " . round($timeTaken, 2) . " ms\n";
    }
}
