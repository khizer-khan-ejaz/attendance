<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** The portal's own asset id — used only by the asset issue / return API to find the asset. */
return new class extends Migration {
    public function up(): void {
        Schema::table('assets', function (Blueprint $table) {
            if (!Schema::hasColumn('assets', 'asset_portal_id')) {
                $table->string('asset_portal_id', 100)->nullable()->unique()->after('id');
            }
        });
    }

    public function down(): void {
        Schema::table('assets', function (Blueprint $table) {
            $table->dropUnique(['asset_portal_id']);
            $table->dropColumn('asset_portal_id');
        });
    }
};
