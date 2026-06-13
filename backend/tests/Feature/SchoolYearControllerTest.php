<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\User;
use App\Models\Role;
use App\Models\SchoolYear;

class SchoolYearControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        // Create an admin role and user for authenticating requests
        $role = Role::firstOrCreate(['name' => 'Admin']);
        $this->user = User::factory()->create([
            'role_id' => $role->id,
        ]);
    }

    public function test_can_list_school_years()
    {
        SchoolYear::factory()->count(15)->create();

        $response = $this->actingAs($this->user)->getJson('/api/school-years');

        $response->assertStatus(200)
                 ->assertJsonStructure([
                     'current_page',
                     'data' => [
                         '*' => ['id', 'label', 'start_date', 'end_date', 'is_active', 'created_at', 'updated_at']
                     ],
                     'first_page_url',
                     'from',
                     'last_page',
                     'last_page_url',
                     'links' => [
                         '*' => ['url', 'label', 'active']
                     ],
                     'next_page_url',
                     'path',
                     'per_page',
                     'prev_page_url',
                     'to',
                     'total'
                 ])
                 ->assertJsonCount(10, 'data'); // Due to pagination(10)
    }

    public function test_can_create_school_year()
    {
        $payload = [
            'label' => '2024-2025',
            'start_date' => '2024-08-01',
            'end_date' => '2025-05-31',
            'is_active' => true,
        ];

        $response = $this->actingAs($this->user)->postJson('/api/school-years', $payload);

        $response->assertStatus(201)
                 ->assertJsonFragment(['label' => '2024-2025']);

        $this->assertDatabaseHas('school_years', [
            'label' => '2024-2025',
            'start_date' => '2024-08-01',
            'end_date' => '2025-05-31',
            'is_active' => 1,
        ]);
    }

    public function test_cannot_create_school_year_with_invalid_data()
    {
        $payload = [
            'label' => '', // Required
            'start_date' => '2024-08-01',
            'end_date' => '2024-07-01', // Must be after start_date
            'is_active' => true,
        ];

        $response = $this->actingAs($this->user)->postJson('/api/school-years', $payload);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['label', 'end_date']);
    }

    public function test_can_show_school_year()
    {
        $schoolYear = SchoolYear::factory()->create();

        $response = $this->actingAs($this->user)->getJson("/api/school-years/{$schoolYear->id}");

        $response->assertStatus(200)
                 ->assertJsonFragment([
                     'id' => $schoolYear->id,
                     'label' => $schoolYear->label,
                 ]);
    }

    public function test_can_update_school_year()
    {
        $schoolYear = SchoolYear::factory()->create([
            'label' => 'Old Label',
            'is_active' => true,
        ]);

        $payload = [
            'label' => 'New Label',
            'is_active' => false,
        ];

        $response = $this->actingAs($this->user)->patchJson("/api/school-years/{$schoolYear->id}", $payload);

        $response->assertStatus(200)
                 ->assertJsonFragment(['label' => 'New Label', 'is_active' => false]);

        $this->assertDatabaseHas('school_years', [
            'id' => $schoolYear->id,
            'label' => 'New Label',
            'is_active' => 0,
        ]);
    }

    public function test_can_delete_school_year()
    {
        $schoolYear = SchoolYear::factory()->create();

        $response = $this->actingAs($this->user)->deleteJson("/api/school-years/{$schoolYear->id}");

        $response->assertStatus(200)
                 ->assertJsonFragment(['message' => 'School Year deleted successfully']);

        $this->assertDatabaseMissing('school_years', [
            'id' => $schoolYear->id,
        ]);
    }
}
