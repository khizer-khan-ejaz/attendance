<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('employee_id')->unique();          // EMP001

            // Master data relations (nullable so existing free-text fields keep working)
            $table->foreignId('company_id')->nullable()->constrained()->onDelete('set null');
            $table->foreignId('department_id')->nullable()->constrained()->onDelete('set null');
            $table->foreignId('designation_id')->nullable()->constrained()->onDelete('set null');
            $table->foreignId('location_id')->nullable()->constrained()->onDelete('set null');
            $table->foreignId('shift_id')->nullable()->constrained()->onDelete('set null');
            $table->foreignId('manager_id')->nullable()->constrained('employees')->onDelete('set null');
            $table->foreignId('hr_id')->nullable()->constrained('employees')->onDelete('set null');

            $table->string('phone')->nullable();
            $table->string('department');   // free-text fallback (kept for backward compat)
            $table->string('designation');  // free-text fallback (kept for backward compat)
            $table->date('joining_date');
            $table->date('date_of_birth')->nullable();
            $table->enum('gender', ['male', 'female', 'other'])->nullable();
            $table->enum('employment_type', ['full_time', 'part_time', 'contract', 'intern'])->default('full_time');
            $table->string('address')->nullable();
            $table->string('photo')->nullable();              // stored face photo path
            $table->string('face_descriptor')->nullable();    // JSON face-api descriptor

            $table->decimal('office_lat', 10, 8)->nullable(); // Office GPS lat
            $table->decimal('office_lng', 11, 8)->nullable(); // Office GPS lng
            $table->integer('geo_radius')->default(200);      // meters allowed

            $table->string('emergency_contact_name')->nullable();
            $table->string('emergency_contact_phone')->nullable();

            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('employees'); }
};
