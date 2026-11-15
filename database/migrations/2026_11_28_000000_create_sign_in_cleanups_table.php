<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The identity provider users whose accounts were deleted here, kept until the operator removes them at the provider.
 * One row per identity: the app's auth_subject, the provider's user ID, the name and email as they were, the last
 * sign-in and who deleted the account. The row is removed when the identity signs in again or is marked as removed.
 */
return new class () extends Migration {
    public function up(): void
    {
        Schema::create('sign_in_cleanups', function (Blueprint $table) {
            $table->id();
            $table->string('auth_subject', 500)->unique();
            $table->string('provider_user_id', 500);
            $table->string('name')->nullable();
            $table->string('email')->nullable();
            $table->timestamp('last_signed_in_at')->nullable();
            $table->string('deleted_by', 10)->default('user');
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sign_in_cleanups');
    }
};
