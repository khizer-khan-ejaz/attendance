<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->onDelete('cascade');
            $table->date('date');
            $table->time('check_in')->nullable();
            $table->time('check_out')->nullable();
            $table->decimal('check_in_lat', 10, 8)->nullable();
            $table->decimal('check_in_lng', 11, 8)->nullable();
            $table->decimal('check_out_lat', 10, 8)->nullable();
            $table->decimal('check_out_lng', 11, 8)->nullable();
            $table->string('check_in_photo')->nullable();
            $table->string('check_out_photo')->nullable();
            $table->decimal('check_in_distance', 8, 2)->nullable();  // meters from office
            $table->decimal('check_out_distance', 8, 2)->nullable();

            // SOW: check-in location type
            $table->enum('check_in_type', ['office', 'wfh', 'client'])->default('office');
            // SOW: attendance capture source
            $table->enum('source', ['mobile', 'web', 'biometric', 'rfid', 'face', 'gps', 'qrcode', 'api'])->default('web');

            $table->enum('status', ['present', 'absent', 'late', 'half_day', 'leave', 'wfh', 'on_duty', 'holiday', 'week_off'])->default('present');
            $table->string('working_hours')->nullable();
            $table->integer('late_minutes')->default(0);
            $table->integer('early_leave_minutes')->default(0);
            $table->integer('overtime_minutes')->default(0);
            $table->boolean('is_locked')->default(false); // payroll lock
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['employee_id', 'date']);
        });
    }
    public function down(): void { Schema::dropIfExists('attendances'); }
};
