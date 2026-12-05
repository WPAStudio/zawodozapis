<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->string('short_name')->nullable()->after('name');
            $table->string('map_url')->nullable()->after('location_address');
            $table->string('organizer_name')->nullable()->after('map_url');
            $table->unsignedInteger('capacity')->nullable()->after('organizer_name');
            $table->index(['status', 'registration_enabled']);
        });

        Schema::table('competitions', function (Blueprint $table) {
            $table->text('rules')->nullable()->after('description');
            $table->boolean('allows_multiple_starts')->default(false)->after('capacity');
            $table->boolean('start_time_required')->default(false)->after('allows_multiple_starts');
            $table->boolean('waitlist_enabled')->default(false)->after('start_time_required');
        });

        Schema::create('start_slots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('competition_id')->constrained()->restrictOnDelete();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->unsignedInteger('capacity');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['competition_id', 'starts_at', 'ends_at']);
            $table->index(['competition_id', 'is_active', 'starts_at']);
        });

        Schema::table('competition_entries', function (Blueprint $table) {
            $table->foreignId('start_slot_id')->nullable()->after('competition_id')->constrained('start_slots')->restrictOnDelete();
            $table->index(['start_slot_id', 'status', 'hold_expires_at']);
        });
    }

    public function down(): void
    {
        Schema::table('competition_entries', function (Blueprint $table) {
            $table->dropForeign(['start_slot_id']);
            $table->dropIndex(['start_slot_id', 'status', 'hold_expires_at']);
            $table->dropColumn('start_slot_id');
        });
        Schema::dropIfExists('start_slots');
        Schema::table('competitions', function (Blueprint $table) {
            $table->dropColumn(['rules', 'allows_multiple_starts', 'start_time_required', 'waitlist_enabled']);
        });
        Schema::table('events', function (Blueprint $table) {
            $table->dropIndex(['status', 'registration_enabled']);
            $table->dropColumn(['short_name', 'map_url', 'organizer_name', 'capacity']);
        });
    }
};
