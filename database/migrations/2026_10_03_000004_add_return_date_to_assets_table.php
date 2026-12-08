<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Date the asset was last returned by the employee. */
return new class extends Migration {
    public function up(): void {
        Schema::table('assets', function (Blueprint $table) {
            if (!Schema::hasColumn('assets', 'return_date')) $table->date('return_date')->nullable()->after('issue_date');
        });
    }

    public function down(): void {
        Schema::table('assets', function (Blueprint $table) {
            $table->dropColumn('return_date');
        });
    }
};
