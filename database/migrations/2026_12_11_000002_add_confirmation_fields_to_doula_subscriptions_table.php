<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('doula_subscriptions', function (Blueprint $table) {
            $table->timestamp('mama_confirmed_at')->nullable()->after('doula_date')
                ->comment('زمان تایید ماما (بعد از تاریخ زایمان)');
            $table->timestamp('mom_confirmed_at')->nullable()->after('mama_confirmed_at')
                ->comment('زمان تایید مادر');
            $table->timestamp('funds_released_at')->nullable()->after('mom_confirmed_at')
                ->comment('زمان آزادسازی سهم ماما از موجودی بلوکه');
        });
    }

    public function down(): void
    {
        Schema::table('doula_subscriptions', function (Blueprint $table) {
            $table->dropColumn(['mama_confirmed_at', 'mom_confirmed_at', 'funds_released_at']);
        });
    }
};
