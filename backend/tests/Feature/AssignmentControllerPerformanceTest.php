<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\Assignment;
use App\Models\Section;
use App\Models\Subject;
use App\Models\User;

class AssignmentControllerPerformanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_assignment_index_performance()
    {
        // Setup data
        $subject = Subject::factory()->create();
        $section = Section::factory()->create(['subject_id' => $subject->id]);

        $user = User::factory()->create();
        $this->actingAs($user);

        // Baseline: 100 assignments
        Assignment::factory()->count(100)->create(['section_id' => $section->id]);

        $startTime = microtime(true);
        $response = $this->getJson('/api/assignments');
        $endTime = microtime(true);

        $executionTime = ($endTime - $startTime) * 1000;

        $response->assertStatus(200);

        // Create 1000 assignments
        Assignment::factory()->count(900)->create(['section_id' => $section->id]);

        $startTime = microtime(true);
        $response = $this->getJson('/api/assignments');
        $endTime = microtime(true);

        $executionTime1000 = ($endTime - $startTime) * 1000;

        $response->assertStatus(200);

        // Output response structure briefly
    }
}
