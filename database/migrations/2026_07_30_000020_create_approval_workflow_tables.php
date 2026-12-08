<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('approval_workflows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->onDelete('cascade');
            $table->enum('request_type', ['leave', 'wfh', 'od', 'correction']);
            $table->foreignId('department_id')->nullable()->constrained()->onDelete('cascade');
            $table->foreignId('location_id')->nullable()->constrained()->onDelete('cascade');
            $table->string('name');
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('approval_workflow_steps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workflow_id')->constrained('approval_workflows')->onDelete('cascade');
            $table->unsignedInteger('step_order');
            $table->enum('approver_role', ['manager', 'hr', 'admin'])->default('manager');
            $table->boolean('is_parallel')->default(false);
            $table->unsignedInteger('escalation_hours')->nullable(); // auto-escalate/remind after X hours
            $table->timestamps();
        });

        // Generic polymorphic-style approval action log usable by leave/wfh/od/correction
        Schema::create('approval_actions', function (Blueprint $table) {
            $table->id();
            $table->enum('request_type', ['leave', 'wfh', 'od', 'correction']);
            $table->unsignedBigInteger('request_id');
            $table->unsignedInteger('step_order');
            $table->foreignId('approver_id')->nullable()->constrained('users')->onDelete('set null');
            $table->foreignId('delegated_to')->nullable()->constrained('users')->onDelete('set null');
            $table->enum('action', ['pending', 'approved', 'rejected', 'delegated'])->default('pending');
            $table->text('comments')->nullable();
            $table->timestamp('acted_at')->nullable();
            $table->timestamps();
            $table->index(['request_type', 'request_id']);
        });
    }
    public function down(): void {
        Schema::dropIfExists('approval_actions');
        Schema::dropIfExists('approval_workflow_steps');
        Schema::dropIfExists('approval_workflows');
    }
};
