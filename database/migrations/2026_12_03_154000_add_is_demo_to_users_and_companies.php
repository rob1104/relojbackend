<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $userCol = DB::select("SHOW COLUMNS FROM `users` LIKE 'is_demo'");
        if (empty($userCol)) {
            Schema::table('users', function (Blueprint $table) {
                $table->boolean('is_demo')->default(false)->after('active');
            });
        }

        $compCol = DB::select("SHOW COLUMNS FROM `companies` LIKE 'is_demo'");
        if (empty($compCol)) {
            Schema::table('companies', function (Blueprint $table) {
                $table->boolean('is_demo')->default(false)->after('active');
            });
        }
    }

    public function down(): void
    {
        $userCol = DB::select("SHOW COLUMNS FROM `users` LIKE 'is_demo'");
        if (! empty($userCol)) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('is_demo');
            });
        }

        $compCol = DB::select("SHOW COLUMNS FROM `companies` LIKE 'is_demo'");
        if (! empty($compCol)) {
            Schema::table('companies', function (Blueprint $table) {
                $table->dropColumn('is_demo');
            });
        }
    }
};
