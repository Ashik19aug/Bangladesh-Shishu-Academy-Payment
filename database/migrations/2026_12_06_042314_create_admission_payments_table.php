<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('admission_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admission_submission_id')->unique()->constrained();
            $table->string('transaction_id', 30)->unique();
            $table->string('gateway_session_key', 50)->nullable();
            $table->string('validation_id', 50)->nullable();
            $table->string('bank_transaction_id', 80)->nullable();
            $table->unsignedInteger('amount_minor');
            $table->string('currency', 3);
            $table->boolean('sandbox');
            $table->string('status', 20)->default('pending');
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('last_checked_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'last_checked_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('admission_payments');
    }
};
