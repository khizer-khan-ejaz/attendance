<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** When the admin opened the request after an employee's chat message — drives the unread badge. */
return new class extends Migration {
    public function up(): void {
        Schema::table('asset_request_messages', function (Blueprint $table) {
            if (!Schema::hasColumn('asset_request_messages', 'read_at')) $table->timestamp('read_at')->nullable()->after('message');
        });
    }

    public function down(): void {
        Schema::table('asset_request_messages', function (Blueprint $table) {
            $table->dropColumn('read_at');
        });
    }
};
