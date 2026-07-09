<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\SchoolYear;
use App\Models\User;
use App\Models\Role;

class SchoolYearControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $role = Role::firstOrCreate(['name' => 'Super Admin']);
        $user = User::factory()->create(['role_id' => $role->id]);
        $this->actingAs($user);
    }

    public function test_index_returns_paginated_school_years()
    {
        SchoolYear::create([
            'label' => '2022-2023',
            'start_date' => '2022-08-01',
            'end_date' => '2023-05-31',
            'is_active' => false
        ]);

        SchoolYear::create([
            'label' => '2023-2024',
            'start_date' => '2023-08-01',
            'end_date' => '2024-05-31',
            'is_active' => true
        ]);

        $response = $this->getJson('/api/school-years');

        $response->assertStatus(200)
                 ->assertJsonStructure([
                     'current_page',
                     'data' => [
                         '*' => [
                             'id',
                             'label',
                             'start_date',
                             'end_date',
                             'is_active',
                             'created_at',
                             'updated_at'
                         ]
                     ],
                     'first_page_url',
                     'from',
                     'last_page',
                     'last_page_url',
                     'links',
                     'next_page_url',
                     'path',
                     'per_page',
                     'prev_page_url',
                     'to',
                     'total'
                 ])
                 ->assertJsonPath('total', 2);
    }

    public function test_store_creates_new_school_year()
    {
        $payload = [
            'label' => '2024-2025',
            'start_date' => '2024-08-01',
            'end_date' => '2025-05-31',
            'is_active' => false
        ];

        $response = $this->postJson('/api/school-years', $payload);

        $response->assertStatus(201)
                 ->assertJsonFragment($payload);

        $this->assertDatabaseHas('school_years', $payload);
    }

    public function test_store_validates_required_fields()
    {
        $response = $this->postJson('/api/school-years', []);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['label', 'start_date', 'end_date']);
    }

    public function test_store_validates_end_date_after_start_date()
    {
        $payload = [
            'label' => '2024-2025',
            'start_date' => '2024-08-01',
            'end_date' => '2023-05-31',
            'is_active' => false
        ];

        $response = $this->postJson('/api/school-years', $payload);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['end_date']);
    }

    public function test_show_returns_specific_school_year()
    {
        $schoolYear = SchoolYear::create([
            'label' => '2023-2024',
            'start_date' => '2023-08-01',
            'end_date' => '2024-05-31',
            'is_active' => true
        ]);

        $response = $this->getJson("/api/school-years/{$schoolYear->id}");

        $response->assertStatus(200)
                 ->assertJsonFragment([
                     'id' => $schoolYear->id,
                     'label' => '2023-2024',
                 ]);
    }

    public function test_show_returns_404_if_not_found()
    {
        $response = $this->getJson('/api/school-years/999');

        $response->assertStatus(404);
    }

    public function test_update_modifies_existing_school_year()
    {
        $schoolYear = SchoolYear::create([
            'label' => '2023-2024',
            'start_date' => '2023-08-01',
            'end_date' => '2024-05-31',
            'is_active' => true
        ]);

        $payload = [
            'label' => '2023-2024 (Updated)',
            'is_active' => false
        ];

        $response = $this->putJson("/api/school-years/{$schoolYear->id}", $payload);

        $response->assertStatus(200)
                 ->assertJsonFragment($payload);

        $this->assertDatabaseHas('school_years', [
            'id' => $schoolYear->id,
            'label' => '2023-2024 (Updated)',
            'is_active' => false
        ]);
    }

    public function test_update_validates_end_date_after_start_date()
    {
        $schoolYear = SchoolYear::create([
            'label' => '2023-2024',
            'start_date' => '2023-08-01',
            'end_date' => '2024-05-31',
            'is_active' => true
        ]);

        $payload = [
            'start_date' => '2024-08-01',
            'end_date' => '2023-05-31',
        ];

        $response = $this->putJson("/api/school-years/{$schoolYear->id}", $payload);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['end_date']);
    }

    public function test_update_returns_404_if_not_found()
    {
        $response = $this->putJson('/api/school-years/999', [
            'label' => '2023-2024',
        ]);

        $response->assertStatus(404);
    }

    public function test_destroy_removes_school_year()
    {
        $schoolYear = SchoolYear::create([
            'label' => '2023-2024',
            'start_date' => '2023-08-01',
            'end_date' => '2024-05-31',
            'is_active' => true
        ]);

        $response = $this->deleteJson("/api/school-years/{$schoolYear->id}");

        $response->assertStatus(200)
                 ->assertJson(['message' => 'School Year deleted successfully']);

        $this->assertDatabaseMissing('school_years', [
            'id' => $schoolYear->id
        ]);
    }

    public function test_destroy_returns_404_if_not_found()
    {
        $response = $this->deleteJson('/api/school-years/999');

        $response->assertStatus(404);
    }
}
