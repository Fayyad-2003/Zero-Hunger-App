<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('claims', function (Blueprint $table) {
            $table->id();
            $table->foreignId('donation_id')
                ->constrained()
                ->restrictOnDelete();
            $table->foreignId('volunteer_id')
                ->constrained('users')
                ->restrictOnDelete();
            $table->string('status', 24)->default('active');
            $table->timestamps();

            $table->index('donation_id');
            $table->index('volunteer_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('claims');
    }
};
