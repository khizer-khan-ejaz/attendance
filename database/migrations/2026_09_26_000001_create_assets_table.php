<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('assets', function (Blueprint $table) {
            $table->id();
            $table->string('name');                         // Dell Latitude 5420
            $table->string('asset_tag')->unique();          // SKY-LT-001
            $table->string('type')->nullable();             // Laptop / Phone / Monitor …
            $table->string('serial_number')->nullable();
            $table->foreignId('assigned_to')->nullable()    // employee currently holding it
                  ->constrained('employees')->nullOnDelete();
            $table->enum('status', ['available', 'assigned', 'repair', 'retired'])->default('available');
            $table->date('purchase_date')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void {
        Schema::dropIfExists('assets');
    }
};
