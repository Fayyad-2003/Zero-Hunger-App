<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('claims', function (Blueprint $table) {
            $table->string('pickup_code_hash')->nullable();
            $table->timestamp('picked_up_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->text('notes')->nullable();

            $table->index(['donation_id', 'status']);
            $table->index(['volunteer_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::table('claims', function (Blueprint $table) {
            $table->dropIndex(['donation_id', 'status']);
            $table->dropIndex(['volunteer_id', 'status']);
            $table->dropColumn(['pickup_code_hash', 'picked_up_at', 'delivered_at', 'cancelled_at', 'notes']);
        });
    }
};