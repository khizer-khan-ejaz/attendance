<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Issue / return history of assets, written by the portal integration API
 * (POST /api/integration/assets/issue and /assets/return).
 */
return new class extends Migration {
    public function up(): void {
        Schema::create('asset_issue_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_id')->constrained()->cascadeOnDelete();
            $table->foreignId('employee_id')->nullable()->constrained()->nullOnDelete();
            $table->enum('action', ['issue', 'return']);
            $table->date('action_date');
            $table->string('remarks', 1000)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void {
        Schema::dropIfExists('asset_issue_logs');
    }
};
