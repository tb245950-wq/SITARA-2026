<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('uat_payment_refund_simulations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('payment_id')->constrained('uat_payment_simulations')->restrictOnDelete();
            $table->unsignedBigInteger('amount_minor');
            $table->string('simulation_reference', 64)->unique();
            $table->string('idempotency_key', 64)->unique();
            $table->string('reason', 500);
            $table->string('status', 24)->default('simulated_refunded');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestampsTz();
            $table->index(['payment_id', 'status'], 'uat_payment_refund_payment_status_idx');
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('uat_payment_refund_simulations') && DB::table('uat_payment_refund_simulations')->exists()) {
            throw new RuntimeException('Refusing to drop synthetic payment refund history.');
        }

        Schema::dropIfExists('uat_payment_refund_simulations');
    }
};
