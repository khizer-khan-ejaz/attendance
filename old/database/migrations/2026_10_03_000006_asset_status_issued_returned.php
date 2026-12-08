<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Asset status is now just issued / returned (driven by the portal issue/return API).
 * assigned → issued; available / repair / retired → returned.
 */
return new class extends Migration {
    public function up(): void {
        DB::statement("ALTER TABLE assets MODIFY COLUMN status ENUM('available','assigned','repair','retired','issued','returned') NOT NULL DEFAULT 'issued'");
        DB::table('assets')->where('status', 'assigned')->update(['status' => 'issued']);
        DB::table('assets')->whereIn('status', ['available', 'repair', 'retired'])->update(['status' => 'returned']);
        DB::statement("ALTER TABLE assets MODIFY COLUMN status ENUM('issued','returned') NOT NULL DEFAULT 'issued'");
    }

    public function down(): void {
        DB::statement("ALTER TABLE assets MODIFY COLUMN status ENUM('available','assigned','repair','retired','issued','returned') NOT NULL DEFAULT 'available'");
        DB::table('assets')->where('status', 'issued')->update(['status' => 'assigned']);
        DB::table('assets')->where('status', 'returned')->update(['status' => 'available']);
        DB::statement("ALTER TABLE assets MODIFY COLUMN status ENUM('available','assigned','repair','retired') NOT NULL DEFAULT 'available'");
    }
};
