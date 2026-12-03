<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TABLES = [
        'departments',
        'areas',
        'positions',
        'devices',
        'break_rules',
        'timetables',
        'shifts',
        'holidays',
        'department_schedules',
    ];

    public function up(): void
    {
        foreach (self::TABLES as $tableName) {
            $exists = DB::select("SHOW COLUMNS FROM `{$tableName}` LIKE 'is_demo'");
            if (empty($exists)) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->boolean('is_demo')->default(false);
                });
            }
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $tableName) {
            $exists = DB::select("SHOW COLUMNS FROM `{$tableName}` LIKE 'is_demo'");
            if (! empty($exists)) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->dropColumn('is_demo');
                });
            }
        }
    }
};
