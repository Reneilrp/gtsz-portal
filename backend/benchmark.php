<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Announcement;
use App\Models\User;
use App\Models\Role;
use Illuminate\Support\Facades\DB;

// Ensure database has a lot of announcements
echo "Setting up benchmark data...\n";
$role = Role::firstOrCreate(['name' => 'Admin']);
$user = User::firstOrCreate([
    'email' => 'benchmark@example.com',
], [
    'first_name' => 'Bench',
    'last_name' => 'Mark',
    'password' => bcrypt('password'),
    'role_id' => $role->id,
]);

$count = Announcement::count();
$target = 5000;
if ($count < $target) {
    echo "Creating announcements...\n";
    $insertData = [];
    for ($i = $count; $i < $target; $i++) {
        $insertData[] = [
            'user_id' => $user->id,
            'title' => "Announcement $i",
            'content' => "Content for announcement $i",
            'created_at' => now(),
            'updated_at' => now(),
        ];
        if (count($insertData) === 1000) {
            Announcement::insert($insertData);
            $insertData = [];
        }
    }
    if (!empty($insertData)) {
        Announcement::insert($insertData);
    }
}

echo "Database ready with " . Announcement::count() . " announcements.\n";

// Measure without pagination
$start = microtime(true);
$startMem = memory_get_usage();

$announcements = Announcement::with(['author', 'targetRole'])->get();
$json = $announcements->toJson();

$endMem = memory_get_usage();
$end = microtime(true);

$timeUnpaginated = $end - $start;
$memUnpaginated = $endMem - $startMem;

echo "Without Pagination:\n";
echo "Time: " . number_format($timeUnpaginated * 1000, 2) . " ms\n";
echo "Memory: " . number_format($memUnpaginated / 1024 / 1024, 2) . " MB\n";

// Measure with pagination
$start = microtime(true);
$startMem = memory_get_usage();

$announcements = Announcement::with(['author', 'targetRole'])->paginate(10);
$json = $announcements->toJson();

$endMem = memory_get_usage();
$end = microtime(true);

$timePaginated = $end - $start;
$memPaginated = $endMem - $startMem;

echo "With Pagination:\n";
echo "Time: " . number_format($timePaginated * 1000, 2) . " ms\n";
echo "Memory: " . number_format($memPaginated / 1024 / 1024, 2) . " MB\n";
