<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Create basic roles needed for the tests
        Role::firstOrCreate(['name' => 'Super Admin']);
        Role::firstOrCreate(['name' => 'Admin']);
        Role::firstOrCreate(['name' => 'Teacher']);
        Role::firstOrCreate(['name' => 'Student']);
    }

    public function test_get_users_returns_all_users()
    {
        $superAdminRole = Role::where('name', 'Super Admin')->first();
        $studentRole = Role::where('name', 'Student')->first();

        $superAdmin = User::factory()->create(['role_id' => $superAdminRole->id]);
        User::factory()->count(3)->create(['role_id' => $studentRole->id]);

        $this->actingAs($superAdmin);

        $response = $this->getJson('/api/admin/users');

        $response->assertStatus(200);
        $this->assertCount(4, $response->json());
    }

    public function test_create_admin_success()
    {
        $superAdminRole = Role::where('name', 'Super Admin')->first();
        $superAdmin = User::factory()->create(['role_id' => $superAdminRole->id]);

        $this->actingAs($superAdmin);

        $payload = [
            'first_name' => 'Admin',
            'last_name' => 'User',
            'email' => 'admin@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ];

        $response = $this->postJson('/api/admin/create-admin', $payload);

        $response->assertStatus(201)
            ->assertJsonPath('message', 'Admin account created successfully.')
            ->assertJsonPath('user.email', 'admin@example.com')
            ->assertJsonPath('user.role.name', 'Admin');

        $this->assertDatabaseHas('users', [
            'email' => 'admin@example.com',
            'first_name' => 'Admin',
            'last_name' => 'User'
        ]);
    }

    public function test_create_admin_validation_errors()
    {
        $superAdminRole = Role::where('name', 'Super Admin')->first();
        $superAdmin = User::factory()->create(['role_id' => $superAdminRole->id]);

        $this->actingAs($superAdmin);

        $payload = [
            'first_name' => '', // required
            'last_name' => 'User',
            'email' => 'not-an-email', // invalid email
            'password' => 'short', // min 8
            'password_confirmation' => 'mismatch', // confirmed
        ];

        $response = $this->postJson('/api/admin/create-admin', $payload);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['first_name', 'email', 'password']);
    }

    public function test_create_admin_unique_email_error()
    {
        $superAdminRole = Role::where('name', 'Super Admin')->first();
        $superAdmin = User::factory()->create(['role_id' => $superAdminRole->id]);

        $existingUser = User::factory()->create(['email' => 'existing@example.com']);

        $this->actingAs($superAdmin);

        $payload = [
            'first_name' => 'Admin',
            'last_name' => 'User',
            'email' => 'existing@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ];

        $response = $this->postJson('/api/admin/create-admin', $payload);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    public function test_get_stats_returns_correct_counts()
    {
        $superAdminRole = Role::where('name', 'Super Admin')->first();
        $adminRole = Role::where('name', 'Admin')->first();
        $teacherRole = Role::where('name', 'Teacher')->first();
        $studentRole = Role::where('name', 'Student')->first();

        $superAdmin = User::factory()->create(['role_id' => $superAdminRole->id]);

        User::factory()->count(2)->create(['role_id' => $adminRole->id]);
        User::factory()->count(3)->create(['role_id' => $teacherRole->id]);
        User::factory()->count(5)->create(['role_id' => $studentRole->id]);

        $this->actingAs($superAdmin);

        $response = $this->getJson('/api/admin/stats');

        $response->assertStatus(200)
            ->assertJson([
                'totalUsers' => 11, // 1 super admin + 2 admin + 3 teacher + 5 student
                'admins' => 2,
                'teachers' => 3,
                'students' => 5,
            ]);
    }
}
