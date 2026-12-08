<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('employees', function (Blueprint $table) {
            // When true the mobile app captures a face photo on punch; false skips it.
            $table->boolean('face_capture')->default(true)->after('geo_radius_check');
        });
    }

    public function down(): void {
        Schema::table('employees', function (Blueprint $table) {
            $table->dropColumn('face_capture');
        });
    }
};
