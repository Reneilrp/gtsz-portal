<?php

namespace Tests\Feature;

use App\Models\Student;
use App\Models\User;
use App\Models\SchoolYear;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class StudentControllerTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected function setUp(): void
    {
        parent::setUp();

        // Authenticate a user for the protected routes
        Sanctum::actingAs(
            User::factory()->create(),
            ['*']
        );
    }

    public function test_can_list_all_students(): void
    {
        Student::factory()->count(3)->create();

        $response = $this->getJson('/api/students');

        $response->assertStatus(200)
            ->assertJsonCount(3);
    }

    public function test_can_create_a_student(): void
    {
        $studentUser = User::factory()->create();
        $schoolYear = SchoolYear::factory()->create();

        $data = [
            'user_id' => $studentUser->id,
            'student_number' => 'STU-12345',
            'gender' => 'Female',
            'birth_date' => '2005-08-15',
            'address' => '123 Fake St',
            'guardian_name' => 'Jane Guardian',
            'guardian_contact' => '123-456-7890',
            'school_year_id' => $schoolYear->id,
        ];

        $response = $this->postJson('/api/students', $data);

        $response->assertStatus(201)
            ->assertJsonFragment([
                'student_number' => 'STU-12345',
                'gender' => 'Female',
                'guardian_name' => 'Jane Guardian',
            ]);

        $this->assertDatabaseHas('students', [
            'student_number' => 'STU-12345',
            'user_id' => $studentUser->id,
        ]);
    }

    public function test_cannot_create_student_with_invalid_data(): void
    {
        $data = [
            'gender' => 'Male', // Missing required fields
        ];

        $response = $this->postJson('/api/students', $data);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['user_id', 'student_number', 'birth_date']);
    }

    public function test_cannot_create_student_with_duplicate_student_number(): void
    {
        $existingStudent = Student::factory()->create([
            'student_number' => 'STU-99999',
        ]);

        $newStudentUser = User::factory()->create();
        $schoolYear = SchoolYear::factory()->create();

        $data = [
            'user_id' => $newStudentUser->id,
            'student_number' => 'STU-99999', // Duplicate
            'gender' => 'Male',
            'birth_date' => '2006-01-01',
            'address' => '456 Real St',
            'guardian_name' => 'John Guardian',
            'guardian_contact' => '098-765-4321',
            'school_year_id' => $schoolYear->id,
        ];

        $response = $this->postJson('/api/students', $data);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['student_number']);
    }

    public function test_can_show_a_student(): void
    {
        $student = Student::factory()->create([
            'student_number' => 'STU-ABCDE',
        ]);

        $response = $this->getJson("/api/students/{$student->id}");

        $response->assertStatus(200)
            ->assertJsonFragment([
                'student_number' => 'STU-ABCDE',
            ]);
    }

    public function test_returns_404_if_student_not_found(): void
    {
        $response = $this->getJson('/api/students/999');

        $response->assertStatus(404);
    }

    public function test_can_update_a_student(): void
    {
        $student = Student::factory()->create([
            'guardian_name' => 'Old Guardian',
        ]);

        $data = [
            'guardian_name' => 'New Guardian',
        ];

        $response = $this->putJson("/api/students/{$student->id}", $data);

        $response->assertStatus(200)
            ->assertJsonFragment([
                'guardian_name' => 'New Guardian',
            ]);

        $this->assertDatabaseHas('students', [
            'id' => $student->id,
            'guardian_name' => 'New Guardian',
        ]);
    }

    public function test_can_delete_a_student(): void
    {
        $student = Student::factory()->create();

        $response = $this->deleteJson("/api/students/{$student->id}");

        $response->assertStatus(200)
            ->assertJson(['message' => 'Student deleted successfully']);

        $this->assertDatabaseMissing('students', [
            'id' => $student->id,
        ]);
    }
}
