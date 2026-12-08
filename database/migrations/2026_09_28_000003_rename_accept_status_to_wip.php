<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Replace the 'accept' status with 'wip' (Work In Progress). */
return new class extends Migration {
    public function up(): void {
        DB::statement("ALTER TABLE asset_requests MODIFY COLUMN status
            ENUM('pending','rejected','cancelled','accept','wip','approved','resolved','closed')
            NOT NULL DEFAULT 'pending'");

        DB::table('asset_requests')->where('status', 'accept')->update(['status' => 'wip']);

        DB::statement("ALTER TABLE asset_requests MODIFY COLUMN status
            ENUM('pending','rejected','cancelled','wip','approved','resolved','closed')
            NOT NULL DEFAULT 'pending'");
    }

    public function down(): void {
        DB::statement("ALTER TABLE asset_requests MODIFY COLUMN status
            ENUM('pending','rejected','cancelled','accept','wip','approved','resolved','closed')
            NOT NULL DEFAULT 'pending'");

        DB::table('asset_requests')->where('status', 'wip')->update(['status' => 'accept']);

        DB::statement("ALTER TABLE asset_requests MODIFY COLUMN status
            ENUM('pending','rejected','cancelled','accept','approved','resolved','closed')
            NOT NULL DEFAULT 'pending'");
    }
};
