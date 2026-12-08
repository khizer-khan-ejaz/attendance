<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Accessories issued with an asset (laptop bag, mouse) — Yes/No. */
return new class extends Migration {
    public function up(): void {
        Schema::table('assets', function (Blueprint $table) {
            if (!Schema::hasColumn('assets', 'with_bag'))   $table->boolean('with_bag')->default(false)->after('serial_number');
            if (!Schema::hasColumn('assets', 'with_mouse')) $table->boolean('with_mouse')->default(false)->after('with_bag');
        });
    }

    public function down(): void {
        Schema::table('assets', function (Blueprint $table) {
            $table->dropColumn(['with_bag', 'with_mouse']);
        });
    }
};
