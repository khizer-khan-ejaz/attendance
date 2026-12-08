<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('holidays', function (Blueprint $table) {
            // Scope of the holiday: office-only, client-only, both, or null = all.
            $table->enum('location', ['office', 'client', 'both'])->nullable()->after('type');
        });
    }

    public function down(): void {
        Schema::table('holidays', function (Blueprint $table) {
            $table->dropColumn('location');
        });
    }
};
