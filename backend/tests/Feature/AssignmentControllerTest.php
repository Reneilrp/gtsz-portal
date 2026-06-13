<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\Role;
use App\Models\Section;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

class AssignmentControllerTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $role = Role::firstOrCreate(['name' => 'Teacher']);
        $this->user = User::factory()->create(['role_id' => $role->id]);
    }

    public function test_index_returns_assignments()
    {
        Assignment::factory()->count(3)->create();

        $response = $this->actingAs($this->user)->getJson('/api/assignments');

        $response->assertStatus(200)
            ->assertJsonCount(3);
    }

    public function test_store_creates_assignment()
    {
        $section = Section::factory()->create();

        $payload = [
            'section_id' => $section->id,
            'title' => 'Midterm Exam',
            'description' => 'Covering chapters 1-5.',
            'max_score' => 100,
            'due_date' => '2023-12-01 10:00:00',
        ];

        $response = $this->actingAs($this->user)->postJson('/api/assignments', $payload);

        $response->assertStatus(201)
            ->assertJsonFragment([
                'title' => 'Midterm Exam',
                'description' => 'Covering chapters 1-5.',
                'max_score' => 100,
            ]);

        $this->assertDatabaseHas('assignments', [
            'title' => 'Midterm Exam',
            'section_id' => $section->id,
        ]);
    }

    public function test_store_validates_assignment()
    {
        $response = $this->actingAs($this->user)->postJson('/api/assignments', []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['section_id', 'title', 'max_score', 'due_date']);
    }

    public function test_show_returns_assignment()
    {
        $assignment = Assignment::factory()->create();

        $response = $this->actingAs($this->user)->getJson('/api/assignments/' . $assignment->id);

        $response->assertStatus(200)
            ->assertJsonFragment([
                'id' => $assignment->id,
                'title' => $assignment->title,
            ]);
    }

    public function test_update_updates_assignment()
    {
        $assignment = Assignment::factory()->create();

        $payload = [
            'title' => 'Updated Final Exam',
            'max_score' => 150,
        ];

        $response = $this->actingAs($this->user)->putJson('/api/assignments/' . $assignment->id, $payload);

        $response->assertStatus(200)
            ->assertJsonFragment([
                'id' => $assignment->id,
                'title' => 'Updated Final Exam',
                'max_score' => 150,
            ]);

        $this->assertDatabaseHas('assignments', [
            'id' => $assignment->id,
            'title' => 'Updated Final Exam',
            'max_score' => 150,
        ]);
    }

    public function test_destroy_deletes_assignment()
    {
        $assignment = Assignment::factory()->create();

        $response = $this->actingAs($this->user)->deleteJson('/api/assignments/' . $assignment->id);

        $response->assertStatus(200)
            ->assertJsonFragment(['message' => 'Assignment deleted successfully']);

        $this->assertDatabaseMissing('assignments', [
            'id' => $assignment->id,
        ]);
    }
}
