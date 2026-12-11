<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('user_pays', function (Blueprint $table) {
            $table->string('gateway')->nullable()->after('bank_ref_number');
            $table->json('gateway_payload')->nullable()->after('gateway');
            $table->index('authority');
        });
    }

    public function down(): void
    {
        Schema::table('user_pays', function (Blueprint $table) {
            $table->dropIndex(['authority']);
            $table->dropColumn(['gateway', 'gateway_payload']);
        });
    }
};
