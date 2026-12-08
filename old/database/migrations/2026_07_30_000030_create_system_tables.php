<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        // Laravel's standard database notifications table (Module 14)
        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        // Module 18 - Audit Trail
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->onDelete('set null');
            $table->string('action');           // login, logout, create, update, delete, approve, reject...
            $table->string('model_type')->nullable();
            $table->unsignedBigInteger('model_id')->nullable();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('device')->nullable();
            $table->string('browser')->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamps();
            $table->index(['model_type', 'model_id']);
        });

        // Company announcements (Module 2)
        Schema::create('announcements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->onDelete('cascade');
            $table->string('title');
            $table->text('body');
            $table->boolean('is_active')->default(true);
            $table->timestamp('published_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamps();
        });

        // Module 14 - Notification templates
        Schema::create('email_templates', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique(); // e.g. leave_approved, correction_rejected
            $table->string('subject');
            $table->longText('body_html');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('sms_templates', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('message');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Module 19 - Integration configuration (LDAP/SAP/Oracle/SMS/WhatsApp/Biometric/OAuth)
        Schema::create('integration_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique(); // ldap, sap, oracle_erp, dynamics, sms_gateway, whatsapp, biometric, google_oauth, microsoft_oauth
            $table->json('config')->nullable();
            $table->boolean('is_enabled')->default(false);
            $table->timestamps();
        });

        // Raw punches pushed from biometric / RFID devices before processing into attendances
        Schema::create('biometric_punches', function (Blueprint $table) {
            $table->id();
            $table->string('device_id')->nullable();
            $table->string('employee_code');
            // Nullable on purpose: as the first TIMESTAMP column, a NOT NULL
            // declaration would inherit MySQL/MariaDB's implicit
            // "DEFAULT current_timestamp() ON UPDATE current_timestamp()", which
            // silently rewrote punch_time on every row update. Always set in code.
            $table->timestamp('punch_time')->nullable();
            $table->enum('punch_type', ['in', 'out', 'unknown'])->default('unknown');
            $table->json('raw_payload')->nullable();
            $table->boolean('processed')->default(false);
            $table->timestamps();
        });

        // Mobile OTP login (Module 1)
        Schema::create('otp_codes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('code', 10);
            $table->string('purpose')->default('login'); // login, 2fa
            $table->timestamp('expires_at');
            $table->timestamp('used_at')->nullable();
            $table->timestamps();
        });
    }
    public function down(): void {
        Schema::dropIfExists('otp_codes');
        Schema::dropIfExists('biometric_punches');
        Schema::dropIfExists('integration_settings');
        Schema::dropIfExists('sms_templates');
        Schema::dropIfExists('email_templates');
        Schema::dropIfExists('announcements');
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('notifications');
    }
};
