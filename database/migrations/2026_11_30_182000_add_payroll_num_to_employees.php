<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $exists = DB::select("SHOW COLUMNS FROM `employees` LIKE 'payroll_num'");
        if (empty($exists)) {
            Schema::table('employees', function (Blueprint $table) {
                $table->string('payroll_num', 64)->nullable()->after('biotime_id');
            });
        }
    }

    public function down(): void
    {
        $exists = DB::select("SHOW COLUMNS FROM `employees` LIKE 'payroll_num'");
        if (! empty($exists)) {
            Schema::table('employees', function (Blueprint $table) {
                $table->dropColumn('payroll_num');
            });
        }
    }
};
