<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use Illuminate\Support\Facades\DB;

try {
    DB::unprepared("ALTER TABLE user MODIFY COLUMN role ENUM('admin', 'reseller', 'subreseller', 'user') NOT NULL DEFAULT 'reseller'");
    echo "Role enum updated successfully!\n";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
