<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('waitlist_entries', function (Blueprint $table) {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->foreignId('event_id')->constrained()->restrictOnDelete();
            $table->foreignId('competition_id')->constrained()->restrictOnDelete();
            $table->string('first_name', 100);
            $table->string('last_name', 100);
            $table->string('club_name')->nullable();
            $table->string('email');
            $table->string('phone', 40)->nullable();
            // waiting → offered → accepted | expired ; waiting/offered → withdrawn | removed
            $table->string('status', 20)->default('waiting');
            $table->dateTime('offered_at')->nullable();
            $table->dateTime('offer_expires_at')->nullable();
            $table->unsignedSmallInteger('offers_count')->default(0);
            $table->foreignId('order_id')->nullable()->constrained('orders')->restrictOnDelete();
            $table->foreignId('privacy_document_id')->nullable()->constrained('legal_documents')->restrictOnDelete();
            $table->string('ip_address', 45)->nullable();
            $table->dateTime('anonymized_at')->nullable();
            $table->timestamps();
            $table->index(['competition_id', 'status', 'id'], 'waitlist_queue_idx');
            $table->index(['competition_id', 'status', 'offer_expires_at'], 'waitlist_offers_idx');
            $table->index(['event_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('waitlist_entries');
    }
};
