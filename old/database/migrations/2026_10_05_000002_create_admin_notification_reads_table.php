<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Which header-bell notifications each admin has already opened. */
return new class extends Migration {
    public function up(): void {
        Schema::create('admin_notification_reads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type', 30);
            $table->unsignedBigInteger('ref_id');
            $table->timestamp('read_at')->useCurrent();
            $table->unique(['user_id', 'type', 'ref_id']);
        });
    }

    public function down(): void {
        Schema::dropIfExists('admin_notification_reads');
    }
};
