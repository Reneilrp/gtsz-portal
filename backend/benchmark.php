<?php

require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Role;
use App\Models\User;

// First, clean up roles if we are re-running
DB::statement('PRAGMA foreign_keys = OFF;');
Role::truncate();
DB::statement('PRAGMA foreign_keys = ON;');

// Create basic roles
$rolesToCreate = ['Admin', 'Teacher', 'Student'];
foreach ($rolesToCreate as $name) {
    Role::create(['name' => $name, 'description' => $name]);
}

// Add 1000 dummy roles to make O(N) vs O(1) obvious
$dummyRoles = [];
for ($i = 0; $i < 1000; $i++) {
    $dummyRoles[] = ['name' => 'DummyRole' . $i, 'description' => 'Dummy'];
}
Role::insert($dummyRoles);


$roles = Role::withCount('users')->get();

$iterations = 10000;

$startOriginal = microtime(true);
for ($i = 0; $i < $iterations; $i++) {
    $stats = [
        'admins' => $roles->where('name', 'Admin')->first()->users_count ?? 0,
        'teachers' => $roles->where('name', 'Teacher')->first()->users_count ?? 0,
        'students' => $roles->where('name', 'Student')->first()->users_count ?? 0,
    ];
}
$timeOriginal = microtime(true) - $startOriginal;

$startOptimized = microtime(true);
$rolesKeyed = $roles->keyBy('name');
for ($i = 0; $i < $iterations; $i++) {
    $stats = [
        'admins' => $rolesKeyed->get('Admin')?->users_count ?? 0,
        'teachers' => $rolesKeyed->get('Teacher')?->users_count ?? 0,
        'students' => $rolesKeyed->get('Student')?->users_count ?? 0,
    ];
}
$timeOptimized = microtime(true) - $startOptimized;

echo "Baseline Time: " . number_format($timeOriginal, 4) . " seconds\n";
echo "Optimized Time: " . number_format($timeOptimized, 4) . " seconds\n";
echo "Improvement: " . number_format((($timeOriginal - $timeOptimized) / $timeOriginal) * 100, 2) . "%\n";
