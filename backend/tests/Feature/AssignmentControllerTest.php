<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\Section;
use App\Models\User;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AssignmentControllerTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected function setUp(): void
    {
        parent::setUp();

        $role = Role::firstOrCreate(['name' => 'Teacher']);
        $user = User::factory()->create(['role_id' => $role->id]);

        Sanctum::actingAs($user, ['*']);
    }

    public function test_can_list_all_assignments(): void
    {
        Assignment::factory()->count(3)->create();

        $response = $this->getJson('/api/assignments');

        $response->assertStatus(200)
            ->assertJsonCount(3);
    }

    public function test_can_create_assignment(): void
    {
        $section = Section::factory()->create();

        $data = [
            'section_id' => $section->id,
            'title' => 'Midterm Exam',
            'description' => 'Cover chapters 1-5',
            'max_score' => 100,
            'due_date' => now()->addDays(7)->format('Y-m-d H:i:s'),
        ];

        $response = $this->postJson('/api/assignments', $data);

        $response->assertStatus(201)
            ->assertJsonFragment([
                'title' => 'Midterm Exam',
                'max_score' => 100,
            ]);

        $this->assertDatabaseHas('assignments', [
            'title' => 'Midterm Exam',
            'section_id' => $section->id,
        ]);
    }

    public function test_cannot_create_assignment_with_invalid_data(): void
    {
        $data = [
            'title' => 'Missing Section and Max Score',
        ];

        $response = $this->postJson('/api/assignments', $data);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['section_id', 'max_score', 'due_date']);
    }

    public function test_can_show_an_assignment(): void
    {
        $assignment = Assignment::factory()->create([
            'title' => 'Final Project',
        ]);

        $response = $this->getJson("/api/assignments/{$assignment->id}");

        $response->assertStatus(200)
            ->assertJsonFragment([
                'title' => 'Final Project',
            ]);
    }

    public function test_returns_404_if_assignment_not_found(): void
    {
        $response = $this->getJson('/api/assignments/99999');

        $response->assertStatus(404);
    }

    public function test_can_update_an_assignment(): void
    {
        $assignment = Assignment::factory()->create([
            'title' => 'Old Title',
            'max_score' => 50,
        ]);

        $data = [
            'title' => 'New Title',
            'max_score' => 75,
        ];

        $response = $this->putJson("/api/assignments/{$assignment->id}", $data);

        $response->assertStatus(200)
            ->assertJsonFragment([
                'title' => 'New Title',
                'max_score' => 75,
            ]);

        $this->assertDatabaseHas('assignments', [
            'id' => $assignment->id,
            'title' => 'New Title',
            'max_score' => 75,
        ]);
    }

    public function test_can_delete_an_assignment(): void
    {
        $assignment = Assignment::factory()->create();

        $response = $this->deleteJson("/api/assignments/{$assignment->id}");

        $response->assertStatus(200)
            ->assertJson(['message' => 'Assignment deleted successfully']);

        $this->assertDatabaseMissing('assignments', [
            'id' => $assignment->id,
        ]);
    }
}
