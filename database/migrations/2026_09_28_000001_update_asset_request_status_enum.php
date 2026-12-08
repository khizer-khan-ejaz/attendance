<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Widen the asset_requests status set to:
 * pending, rejected, cancelled, accept, approved, resolved, closed.
 * The old 'fulfilled' value maps to 'resolved'.
 */
return new class extends Migration {
    public function up(): void {
        // Allow both old and new values while we remap, to avoid truncation errors.
        DB::statement("ALTER TABLE asset_requests MODIFY COLUMN status
            ENUM('pending','rejected','cancelled','accept','approved','resolved','closed','fulfilled')
            NOT NULL DEFAULT 'pending'");

        DB::table('asset_requests')->where('status', 'fulfilled')->update(['status' => 'resolved']);

        DB::statement("ALTER TABLE asset_requests MODIFY COLUMN status
            ENUM('pending','rejected','cancelled','accept','approved','resolved','closed')
            NOT NULL DEFAULT 'pending'");
    }

    public function down(): void {
        DB::statement("ALTER TABLE asset_requests MODIFY COLUMN status
            ENUM('pending','approved','rejected','fulfilled','cancelled','accept','resolved','closed')
            NOT NULL DEFAULT 'pending'");

        DB::table('asset_requests')->whereIn('status', ['resolved', 'closed'])->update(['status' => 'fulfilled']);
        DB::table('asset_requests')->where('status', 'accept')->update(['status' => 'approved']);

        DB::statement("ALTER TABLE asset_requests MODIFY COLUMN status
            ENUM('pending','approved','rejected','fulfilled','cancelled')
            NOT NULL DEFAULT 'pending'");
    }
};
