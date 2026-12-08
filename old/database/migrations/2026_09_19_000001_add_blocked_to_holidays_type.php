<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void {
        DB::statement("ALTER TABLE holidays MODIFY COLUMN type ENUM('national','state','optional','blocked') NOT NULL DEFAULT 'national'");
    }

    public function down(): void {
        DB::statement("ALTER TABLE holidays MODIFY COLUMN type ENUM('national','state','optional') NOT NULL DEFAULT 'national'");
    }
};
