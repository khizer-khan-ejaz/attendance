<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('shifts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->onDelete('cascade');
            $table->string('name');
            $table->enum('type', ['general', 'night', 'rotational', 'flexible', 'split'])->default('general');
            $table->time('start_time');
            $table->time('end_time');
            $table->integer('break_minutes')->default(60);
            $table->integer('grace_minutes')->default(15);
            $table->decimal('half_day_hours', 4, 2)->default(4.00);
            $table->decimal('full_day_hours', 4, 2)->default(8.00);
            $table->boolean('is_night_shift')->default(false);
            $table->json('week_off_days')->nullable(); // e.g. [0,6] Sun/Sat
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('shifts'); }
};
