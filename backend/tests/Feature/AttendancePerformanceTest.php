<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\User;
use App\Models\Role;
use App\Models\Student;
use App\Models\Section;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendancePerformanceTest extends TestCase
{
    use RefreshDatabase;

    protected $user;

    protected function setUp(): void
    {
        parent::setUp();

        $role = Role::create(['name' => 'Admin']);
        $this->user = User::factory()->create(['role_id' => $role->id]);
    }

    public function test_attendance_index_performance_and_pagination()
    {
        \Illuminate\Support\Facades\DB::statement('PRAGMA foreign_keys = OFF;');

        // Disable uniquely constrained fakers when bulk creating by manually providing non-unique looking things or unique manually
        $student = Student::factory()->create();
        $section = Section::factory()->create();

        // Using make to avoid running out of unique stuff on other models or just bulk insert.
        // Actually, since it's just DB we can manually insert to skip faker limits.

        $attendances = [];
        for ($i=0; $i<500; $i++) {
            $attendances[] = [
                'student_id' => $student->id,
                'section_id' => $section->id,
                'date' => now()->addDays($i)->format('Y-m-d'),
                'status' => 'present',
                'remarks' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }
        Attendance::insert($attendances);

        $start = microtime(true);
        $response = $this->actingAs($this->user)->getJson('/api/attendances');
        $end = microtime(true);

        $timeTaken = ($end - $start) * 1000;

        $response->assertStatus(200);

        $json = $response->json();
        if (isset($json['data'])) {
            $this->assertCount(50, $json['data']);
        } else {
            $this->fail("Response is not paginated.");
        }

        // Output for presentation later
        echo "Time taken for optimized query (500 entries): " . $timeTaken . " ms\n";
    }
}
