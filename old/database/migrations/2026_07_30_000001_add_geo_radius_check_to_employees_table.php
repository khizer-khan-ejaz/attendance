<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('employees', function (Blueprint $table) {
            if (!Schema::hasColumn('employees', 'geo_radius_check')) {
                $table->boolean('geo_radius_check')->default(true)->after('geo_radius');
            }
        });
    }

    public function down(): void {
        Schema::table('employees', function (Blueprint $table) {
            if (Schema::hasColumn('employees', 'geo_radius_check')) {
                $table->dropColumn('geo_radius_check');
            }
        });
    }
};
