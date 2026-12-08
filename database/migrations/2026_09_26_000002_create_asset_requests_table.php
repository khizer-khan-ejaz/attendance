<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('asset_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->foreignId('asset_id')->nullable()      // set for repair/return of an existing asset
                  ->constrained('assets')->nullOnDelete();
            $table->enum('type', ['new', 'repair', 'return', 'other'])->default('new');
            $table->string('title');                        // "Laptop", "Replace charger" …
            $table->text('description')->nullable();
            $table->enum('status', ['pending', 'approved', 'rejected', 'fulfilled', 'cancelled'])->default('pending');
            $table->timestamps();
        });
    }

    public function down(): void {
        Schema::dropIfExists('asset_requests');
    }
};
