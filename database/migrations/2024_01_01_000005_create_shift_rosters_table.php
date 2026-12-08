<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Module 8 - per-employee shift overrides (rotational / split shift rosters). */
return new class extends Migration {
    public function up(): void {
        Schema::create('shift_rosters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->onDelete('cascade');
            $table->foreignId('shift_id')->constrained()->onDelete('cascade');
            $table->date('date');
            $table->timestamps();
            $table->unique(['employee_id', 'date']);
        });
    }
    public function down(): void { Schema::dropIfExists('shift_rosters'); }
};
