<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A complimentary plan (pro or premium) granted by an administrator, and overrides that replace one limit of the
 * account's plan (0 = unlimited, null = the plan's limit).
 */
return new class () extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('comp_plan', 20)->nullable();
            $table->unsignedInteger('limit_feeds')->nullable();
            $table->unsignedInteger('limit_starred')->nullable();
            $table->unsignedInteger('limit_shared')->nullable();
            $table->unsignedInteger('limit_ai_per_day')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['comp_plan', 'limit_feeds', 'limit_starred', 'limit_shared', 'limit_ai_per_day']);
        });
    }
};
