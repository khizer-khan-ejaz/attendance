<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

// SQLite/MySQL-safe: enforce the FK now that the employees table exists
return new class extends Migration {
    public function up(): void {
        $driver = Schema::getConnection()->getDriverName();
        if ($driver !== 'sqlite') {
            Schema::table('departments', function ($table) {
                $table->foreign('head_employee_id')->references('id')->on('employees')->onDelete('set null');
            });
        }
        // SQLite: FK left unenforced at DB level (still usable via Eloquent relations); avoids doctrine/dbal requirement.
    }
    public function down(): void {
        $driver = Schema::getConnection()->getDriverName();
        if ($driver !== 'sqlite') {
            Schema::table('departments', function ($table) {
                $table->dropForeign(['head_employee_id']);
            });
        }
    }
};
