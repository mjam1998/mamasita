<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('mama_types', function (Blueprint $table) {
            $table->text('description')->nullable()->after('status')
                ->comment('متن تاییدشده و منتشرشده حوزه فعالیت');
            $table->text('pending_description')->nullable()->after('description')
                ->comment('متن ارسال‌شده توسط ماما که در انتظار بررسی است');
            $table->tinyInteger('description_status')->nullable()->after('pending_description')
                ->comment('0-pending, 1-active, 2-inactive');
            $table->text('description_admin_review')->nullable()->after('description_status')
                ->comment('توضیحات ادمین هنگام رد یا اصلاح متن');
            $table->timestamp('description_submitted_at')->nullable()->after('description_admin_review');
            $table->timestamp('description_approved_at')->nullable()->after('description_submitted_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('mama_types', function (Blueprint $table) {
            $table->dropColumn([
                'description',
                'pending_description',
                'description_status',
                'description_admin_review',
                'description_submitted_at',
                'description_approved_at',
            ]);
        });
    }
};
