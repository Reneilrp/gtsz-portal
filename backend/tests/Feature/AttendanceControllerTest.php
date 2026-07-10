<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Role;
use App\Models\Section;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Ensure roles exist for UserFactory
        Role::firstOrCreate(['name' => 'Teacher']);
        Role::firstOrCreate(['name' => 'Student']);
    }

    public function test_can_list_attendances()
    {
        $user = User::factory()->create(['role_id' => Role::where('name', 'Teacher')->first()->id]);
        $this->actingAs($user);

        Attendance::factory()->count(3)->create();

        $response = $this->getJson('/api/attendances');

        $response->assertStatus(200)
            ->assertJsonCount(3);
    }

    public function test_can_create_attendance()
    {
        $user = User::factory()->create(['role_id' => Role::where('name', 'Teacher')->first()->id]);
        $this->actingAs($user);

        $student = Student::factory()->create();
        $section = Section::factory()->create();

        $payload = [
            'student_id' => $student->id,
            'section_id' => $section->id,
            'date' => '2023-10-01',
            'status' => 'present',
            'remarks' => 'On time',
        ];

        $response = $this->postJson('/api/attendances', $payload);

        $response->assertStatus(201)
            ->assertJsonFragment([
                'student_id' => $student->id,
                'section_id' => $section->id,
                'status' => 'present',
            ]);

        $this->assertDatabaseHas('attendances', [
            'student_id' => $student->id,
            'section_id' => $section->id,
            'date' => '2023-10-01',
            'status' => 'present',
        ]);
    }

    public function test_cannot_create_duplicate_attendance()
    {
        $user = User::factory()->create(['role_id' => Role::where('name', 'Teacher')->first()->id]);
        $this->actingAs($user);

        $attendance = Attendance::factory()->create([
            'date' => '2023-10-01'
        ]);

        $payload = [
            'student_id' => $attendance->student_id,
            'section_id' => $attendance->section_id,
            'date' => '2023-10-01',
            'status' => 'absent', // Attempt to submit different status for same day
        ];

        $response = $this->postJson('/api/attendances', $payload);

        $response->assertStatus(422)
            ->assertJson(['message' => 'Attendance already exists for this date and section']);
    }

    public function test_can_show_attendance()
    {
        $user = User::factory()->create(['role_id' => Role::where('name', 'Teacher')->first()->id]);
        $this->actingAs($user);

        $attendance = Attendance::factory()->create();

        $response = $this->getJson("/api/attendances/{$attendance->id}");

        $response->assertStatus(200)
            ->assertJsonFragment([
                'id' => $attendance->id,
                'status' => $attendance->status,
            ]);
    }

    public function test_can_update_attendance()
    {
        $user = User::factory()->create(['role_id' => Role::where('name', 'Teacher')->first()->id]);
        $this->actingAs($user);

        $attendance = Attendance::factory()->create([
            'status' => 'present',
            'remarks' => null,
        ]);

        $payload = [
            'status' => 'absent',
            'remarks' => 'Sick',
        ];

        $response = $this->putJson("/api/attendances/{$attendance->id}", $payload);

        $response->assertStatus(200)
            ->assertJsonFragment([
                'id' => $attendance->id,
                'status' => 'absent',
                'remarks' => 'Sick',
            ]);

        $this->assertDatabaseHas('attendances', [
            'id' => $attendance->id,
            'status' => 'absent',
            'remarks' => 'Sick',
        ]);
    }

    public function test_can_delete_attendance()
    {
        $user = User::factory()->create(['role_id' => Role::where('name', 'Teacher')->first()->id]);
        $this->actingAs($user);

        $attendance = Attendance::factory()->create();

        $response = $this->deleteJson("/api/attendances/{$attendance->id}");

        $response->assertStatus(200)
            ->assertJson(['message' => 'Attendance deleted successfully']);

        $this->assertDatabaseMissing('attendances', [
            'id' => $attendance->id,
        ]);
    }
}
