<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The donor must be able to read the pickup code until pickup,
 * so it is stored encrypted (reversible) instead of hashed.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('claims', function (Blueprint $table) {
            $table->dropColumn('pickup_code_hash');
        });

        Schema::table('claims', function (Blueprint $table) {
            $table->text('pickup_code')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('claims', function (Blueprint $table) {
            $table->dropColumn('pickup_code');
        });

        Schema::table('claims', function (Blueprint $table) {
            $table->string('pickup_code_hash')->nullable();
        });
    }
};