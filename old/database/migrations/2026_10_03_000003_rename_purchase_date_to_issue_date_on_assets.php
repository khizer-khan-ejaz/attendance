<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\{DB, Schema};

/** assets.purchase_date → issue_date (the date the asset was issued to the employee). */
return new class extends Migration {
    public function up(): void {
        if (Schema::hasColumn('assets', 'purchase_date') && !Schema::hasColumn('assets', 'issue_date')) {
            DB::statement('ALTER TABLE assets CHANGE purchase_date issue_date DATE NULL');
        }
    }

    public function down(): void {
        if (Schema::hasColumn('assets', 'issue_date') && !Schema::hasColumn('assets', 'purchase_date')) {
            DB::statement('ALTER TABLE assets CHANGE issue_date purchase_date DATE NULL');
        }
    }
};
