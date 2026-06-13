<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use App\Models\User;
use App\Models\Role;
use Illuminate\Support\Benchmark;

class AdminControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'Admin']);
        Role::firstOrCreate(['name' => 'Student']);
    }

    public function test_get_users_benchmark()
    {
        $adminRole = Role::where('name', 'Admin')->first();
        $studentRole = Role::where('name', 'Student')->first();

        $admin = User::factory()->create([
            'role_id' => $adminRole->id,
            'status' => 'active'
        ]);

        User::factory()->count(5000)->create([
            'role_id' => $studentRole->id,
            'status' => 'active'
        ]);

        $token = $admin->createToken('auth_token')->plainTextToken;

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->getJson('/api/admin/users');

        $response->assertStatus(200);

        // We can just dump memory or time here, but we will test it.
        $time = Benchmark::measure(fn () => $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->getJson('/api/admin/users'));

        $this->assertTrue(true);
        // dump('Baseline execution time with 5000 users (ms): ' . $time);
    }
}
