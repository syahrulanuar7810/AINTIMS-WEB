<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$mysqlCol = Illuminate\Support\Facades\Schema::getColumnListing('SY_0100');
echo "MYSQL SY_0100 COLUMNS:\n";
print_r($mysqlCol);

try {
    $sqlsrvCol = Illuminate\Support\Facades\DB::connection('sqlsrv')
        ->select("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_NAME = 'SY_0100'");
    echo "\nSQLSRV SY_0100 COLUMNS:\n";
    foreach ($sqlsrvCol as $c) {
        echo "- {$c->COLUMN_NAME}\n";
    }
} catch (\Exception $e) {
    echo "SQLSRV ERROR: " . $e->getMessage() . "\n";
}
