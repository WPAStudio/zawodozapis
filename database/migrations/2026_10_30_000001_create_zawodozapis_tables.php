<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('location_name')->nullable();
            $table->text('location_address')->nullable();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->dateTime('registration_opens_at')->nullable();
            $table->dateTime('registration_closes_at')->nullable();
            $table->string('status', 24)->default('draft');
            $table->boolean('registration_enabled')->default(false);
            $table->timestamps();
        });

        Schema::create('competitions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->restrictOnDelete();
            $table->string('name');
            $table->string('code', 50);
            $table->text('description')->nullable();
            $table->unsignedBigInteger('price_minor');
            $table->unsignedInteger('capacity')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['event_id', 'code']);
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->foreignId('event_id')->constrained()->restrictOnDelete();
            $table->string('payer_name');
            $table->string('payer_email');
            $table->string('payer_phone', 40)->nullable();
            $table->unsignedBigInteger('total_minor');
            $table->char('currency', 3)->default('PLN');
            $table->string('payment_method', 24)->default('manual');
            $table->string('status', 30)->default('pending_payment');
            $table->dateTime('expires_at')->nullable();
            $table->dateTime('paid_at')->nullable();
            $table->timestamps();
            $table->index(['event_id', 'status']);
            $table->index(['status', 'expires_at']);
        });

        Schema::create('registrations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->restrictOnDelete();
            $table->foreignId('event_id')->constrained()->restrictOnDelete();
            $table->string('first_name', 100);
            $table->string('last_name', 100);
            $table->string('club_name')->nullable();
            $table->string('status', 30)->default('pending');
            $table->timestamps();
            $table->index(['event_id', 'last_name']);
        });

        Schema::create('competition_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('registration_id')->constrained()->restrictOnDelete();
            $table->foreignId('competition_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('price_minor');
            $table->string('status', 24)->default('held');
            $table->dateTime('hold_expires_at')->nullable();
            $table->dateTime('confirmed_at')->nullable();
            $table->timestamps();
            $table->unique(['registration_id', 'competition_id']);
            $table->index(['competition_id', 'status', 'hold_expires_at'], 'entries_availability_idx');
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->restrictOnDelete();
            $table->foreignId('competition_entry_id')->constrained('competition_entries')->restrictOnDelete();
            $table->string('description');
            $table->unsignedBigInteger('amount_minor');
            $table->timestamp('created_at');
            $table->unique('competition_entry_id');
        });

        Schema::create('order_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30);
            $table->string('note')->nullable();
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        foreach (['order_status_histories', 'order_items', 'competition_entries', 'registrations', 'orders', 'competitions', 'events'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
