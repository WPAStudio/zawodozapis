<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void { Schema::table('payments', function (Blueprint $table) { $table->string('provider_payment_id', 120)->nullable()->after('session_id'); $table->string('idempotency_key', 45)->nullable()->after('provider_payment_id'); $table->index(['provider', 'provider_payment_id']); }); }
    public function down(): void { Schema::table('payments', function (Blueprint $table) { $table->dropIndex(['provider', 'provider_payment_id']); $table->dropColumn(['provider_payment_id', 'idempotency_key']); }); }
};
