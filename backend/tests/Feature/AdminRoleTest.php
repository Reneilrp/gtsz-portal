<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminRoleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'Super Admin', 'description' => 'Super Admin']);
        Role::firstOrCreate(['name' => 'Admin', 'description' => 'Admin']);
        Role::firstOrCreate(['name' => 'Student', 'description' => 'Student']);
    }

    public function test_student_cannot_access_admin_stats()
    {
        $role = Role::where('name', 'Student')->first();
        $user = User::factory()->create(['role_id' => $role->id]);

        $response = $this->actingAs($user)->getJson('/api/admin/stats');

        $response->assertStatus(403);
    }

    public function test_admin_can_access_admin_stats()
    {
        $role = Role::where('name', 'Admin')->first();
        $user = User::factory()->create(['role_id' => $role->id]);

        $response = $this->actingAs($user)->getJson('/api/admin/stats');

        $response->assertStatus(200);
    }

    public function test_super_admin_can_access_admin_stats()
    {
        $role = Role::where('name', 'Super Admin')->first();
        $user = User::factory()->create(['role_id' => $role->id]);

        $response = $this->actingAs($user)->getJson('/api/admin/stats');

        $response->assertStatus(200);
    }

    public function test_admin_cannot_create_admin()
    {
        $role = Role::where('name', 'Admin')->first();
        $user = User::factory()->create(['role_id' => $role->id]);

        $response = $this->actingAs($user)->postJson('/api/admin/create-admin', [
            'first_name' => 'Test',
            'last_name' => 'Admin',
            'email' => 'testadmin@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $response->assertStatus(403);
    }

    public function test_super_admin_can_create_admin()
    {
        $role = Role::where('name', 'Super Admin')->first();
        $user = User::factory()->create(['role_id' => $role->id]);

        $response = $this->actingAs($user)->postJson('/api/admin/create-admin', [
            'first_name' => 'Test',
            'last_name' => 'Admin',
            'email' => 'testadmin@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $response->assertStatus(201);
    }
}
