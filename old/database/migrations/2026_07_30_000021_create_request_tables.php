<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        // Module 4 - Attendance Correction Request
        Schema::create('attendance_corrections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->onDelete('cascade');
            $table->foreignId('attendance_id')->nullable()->constrained('attendances')->onDelete('set null');
            $table->date('attendance_date');
            $table->enum('correction_type', [
                'missed_punch', 'wrong_check_in', 'wrong_check_out', 'forgot_attendance',
                'biometric_failure', 'official_duty', 'network_failure', 'client_visit',
            ]);
            $table->time('requested_check_in')->nullable();
            $table->time('requested_check_out')->nullable();
            $table->text('reason');
            $table->text('remarks')->nullable();
            $table->string('attachment_path')->nullable();
            $table->enum('status', ['pending', 'manager_approved', 'approved', 'rejected'])->default('pending');
            $table->unsignedInteger('current_step')->default(1);
            $table->boolean('synced_to_payroll')->default(false);
            $table->timestamps();
        });

        // Module 6 - Work From Home
        Schema::create('wfh_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->onDelete('cascade');
            $table->enum('type', ['full_day', 'half_day', 'temporary', 'permanent']);
            $table->date('from_date');
            $table->date('to_date');
            $table->text('reason');
            $table->string('location')->nullable();
            $table->boolean('internet_availability')->default(true);
            $table->text('manager_comments')->nullable();
            $table->enum('status', ['pending', 'manager_approved', 'approved', 'rejected'])->default('pending');
            $table->unsignedInteger('current_step')->default(1);
            $table->timestamps();
        });

        // Module 7 - On Duty
        Schema::create('od_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->onDelete('cascade');
            $table->enum('type', ['client_visit', 'business_travel', 'official_meeting', 'training', 'conference', 'site_visit']);
            $table->date('from_date');
            $table->date('to_date');
            $table->string('location')->nullable();
            $table->text('reason');
            $table->enum('status', ['pending', 'manager_approved', 'approved', 'rejected'])->default('pending');
            $table->unsignedInteger('current_step')->default(1);
            $table->timestamps();
        });
    }
    public function down(): void {
        Schema::dropIfExists('od_requests');
        Schema::dropIfExists('wfh_requests');
        Schema::dropIfExists('attendance_corrections');
    }
};
