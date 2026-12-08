<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void {
        // Add the new value alongside, migrate rows, then drop 'blocked'.
        DB::statement("ALTER TABLE holidays MODIFY COLUMN type ENUM('national','state','optional','blocked','present_required') NOT NULL DEFAULT 'national'");
        DB::table('holidays')->where('type', 'blocked')->update(['type' => 'present_required']);
        DB::statement("ALTER TABLE holidays MODIFY COLUMN type ENUM('national','state','optional','present_required') NOT NULL DEFAULT 'national'");
    }

    public function down(): void {
        DB::statement("ALTER TABLE holidays MODIFY COLUMN type ENUM('national','state','optional','present_required','blocked') NOT NULL DEFAULT 'national'");
        DB::table('holidays')->where('type', 'present_required')->update(['type' => 'blocked']);
        DB::statement("ALTER TABLE holidays MODIFY COLUMN type ENUM('national','state','optional','blocked') NOT NULL DEFAULT 'national'");
    }
};
