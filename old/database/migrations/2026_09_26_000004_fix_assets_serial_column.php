<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * An older `assets` table shipped the column as `serial_no`; the model and UI
 * use `serial_number`. Align any drifted database. Guarded so it is a no-op on
 * installs already created correctly by the create_assets_table migration.
 */
return new class extends Migration {
    public function up(): void {
        if (Schema::hasColumn('assets', 'serial_no') && !Schema::hasColumn('assets', 'serial_number')) {
            Schema::table('assets', function (Blueprint $table) {
                $table->renameColumn('serial_no', 'serial_number');
            });
        }
    }

    public function down(): void {
        if (Schema::hasColumn('assets', 'serial_number') && !Schema::hasColumn('assets', 'serial_no')) {
            Schema::table('assets', function (Blueprint $table) {
                $table->renameColumn('serial_number', 'serial_no');
            });
        }
    }
};
