<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_settings', function (Blueprint $table) {
            $table->id(); $table->string('provider', 30)->unique(); $table->boolean('enabled')->default(false);
            $table->string('environment', 20)->default('sandbox'); $table->unsignedBigInteger('merchant_id')->nullable(); $table->unsignedBigInteger('pos_id')->nullable();
            $table->text('crc_encrypted')->nullable(); $table->text('secret_encrypted')->nullable(); $table->timestamps();
        });
        Schema::create('payments', function (Blueprint $table) {
            $table->id(); $table->foreignId('order_id')->constrained('orders')->restrictOnDelete(); $table->string('provider', 30);
            $table->string('session_id', 100); $table->unsignedBigInteger('operator_order_id')->nullable(); $table->unsignedBigInteger('amount_minor'); $table->char('currency', 3);
            $table->string('status', 30)->default('created'); $table->string('provider_token')->nullable(); $table->unsignedInteger('provider_method_id')->nullable();
            $table->text('last_error')->nullable(); $table->timestamp('verified_at')->nullable(); $table->timestamps();
            $table->unique(['provider', 'session_id']); $table->index(['order_id', 'status']);
        });
        Schema::create('payment_events', function (Blueprint $table) {
            $table->id(); $table->foreignId('payment_id')->constrained()->restrictOnDelete(); $table->string('event_key', 180)->unique();
            $table->json('payload'); $table->timestamp('received_at');
        });
    }
    public function down(): void { Schema::dropIfExists('payment_events'); Schema::dropIfExists('payments'); Schema::dropIfExists('payment_settings'); }
};
