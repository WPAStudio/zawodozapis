<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('form_fields', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->restrictOnDelete();
            $table->string('scope', 24);
            $table->string('key', 80);
            $table->string('label');
            $table->string('type', 24);
            $table->text('help_text')->nullable();
            $table->text('default_value')->nullable();
            $table->json('validation_rules')->nullable();
            $table->boolean('is_system')->default(false);
            $table->boolean('is_active')->default(true);
            $table->boolean('is_required')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['event_id', 'scope', 'key']);
            $table->index(['event_id', 'scope', 'is_active', 'sort_order']);
        });

        Schema::create('form_field_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('form_field_id')->constrained()->cascadeOnDelete();
            $table->string('value', 255);
            $table->string('label', 255);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['form_field_id', 'value']);
        });

        Schema::create('form_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->restrictOnDelete();
            $table->foreignId('form_field_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->foreignId('registration_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('competition_entry_id')->nullable()->constrained()->nullOnDelete();
            $table->string('scope', 24);
            $table->string('field_key', 80);
            $table->string('field_label');
            $table->string('field_type', 24);
            $table->text('value')->nullable();
            $table->timestamps();
            $table->index(['event_id', 'scope', 'field_key']);
            $table->index(['registration_id', 'form_field_id']);
        });

        Schema::create('registration_change_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('registration_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->json('changes');
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('registration_change_logs');
        Schema::dropIfExists('form_answers');
        Schema::dropIfExists('form_field_options');
        Schema::dropIfExists('form_fields');
    }
};
