<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Every administrator action. Names and emails are copied in, and the user IDs have no foreign keys, so entries stay
 * meaningful after the admin or the target account is deleted.
 */
return new class () extends Migration {
    public function up(): void
    {
        Schema::create('admin_audit_log', function (Blueprint $table) {
            $table->id();
            $table->timestamp('created_at')->index();
            $table->unsignedBigInteger('admin_user_id')->nullable();
            $table->string('admin_name');
            $table->string('admin_email')->nullable();
            $table->unsignedBigInteger('target_user_id')->nullable();
            $table->string('target_name')->nullable();
            $table->string('target_email')->nullable();
            $table->string('action', 40);
            $table->json('details')->nullable();
            $table->string('ip', 45)->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_audit_log');
    }
};
