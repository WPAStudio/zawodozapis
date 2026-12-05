<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void { Schema::table('payment_settings', function (Blueprint $table) { $table->string('service_id', 32)->nullable()->after('pos_id'); $table->string('hash_algorithm', 10)->nullable()->after('service_id'); }); }
    public function down(): void { Schema::table('payment_settings', function (Blueprint $table) { $table->dropColumn(['service_id', 'hash_algorithm']); }); }
};
