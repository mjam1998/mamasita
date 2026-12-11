<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('calls', function (Blueprint $table) {
            $table->timestamp('mama_reminded_at')->nullable()->after('expire_at')
                ->comment('زمان ارسال پیامک یادآوری به ماما برای تماس انجام‌نشده');
        });
    }

    public function down(): void
    {
        Schema::table('calls', function (Blueprint $table) {
            $table->dropColumn('mama_reminded_at');
        });
    }
};
