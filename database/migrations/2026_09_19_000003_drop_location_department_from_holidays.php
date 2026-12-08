<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('holidays', function (Blueprint $table) {
            if (Schema::hasColumn('holidays', 'location_id'))   $table->dropColumn('location_id');
            if (Schema::hasColumn('holidays', 'department_id')) $table->dropColumn('department_id');
        });
    }

    public function down(): void {
        Schema::table('holidays', function (Blueprint $table) {
            $table->unsignedBigInteger('location_id')->nullable()->after('company_id');
            $table->unsignedBigInteger('department_id')->nullable()->after('location_id');
        });
    }
};
