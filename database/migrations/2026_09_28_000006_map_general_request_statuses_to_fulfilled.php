<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** General requests no longer use approved/resolved/closed — those become 'fulfilled'. */
return new class extends Migration {
    public function up(): void {
        DB::table('general_requests')
            ->whereIn('status', ['approved', 'resolved', 'closed'])
            ->update(['status' => 'fulfilled']);
    }

    public function down(): void {
        DB::table('general_requests')->where('status', 'fulfilled')->update(['status' => 'closed']);
    }
};
