<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('legal_documents', function (Blueprint $table) {
            $table->id();
            $table->string('type', 40);
            $table->foreignId('event_id')->nullable()->constrained()->restrictOnDelete();
            $table->unsignedInteger('version');
            $table->string('title');
            $table->longText('body');
            $table->boolean('is_required')->default(true);
            $table->dateTime('published_at')->nullable();
            $table->dateTime('superseded_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['type', 'event_id', 'version']);
            $table->index(['type', 'event_id', 'published_at', 'superseded_at'], 'legal_documents_current_idx');
        });

        Schema::create('order_consents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->restrictOnDelete();
            $table->foreignId('legal_document_id')->constrained()->restrictOnDelete();
            $table->string('document_type', 40);
            $table->unsignedInteger('document_version');
            $table->string('document_title');
            $table->char('content_hash', 64);
            $table->boolean('accepted');
            $table->dateTime('decided_at');
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->timestamps();
            $table->unique(['order_id', 'legal_document_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_consents');
        Schema::dropIfExists('legal_documents');
    }
};
