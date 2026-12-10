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
        Schema::table('mama_information', function (Blueprint $table) {
            $table->decimal('doula_site_share', 15, 0)->nullable()->after('doula_price')
                ->comment('سهم سایت از قیمت اختصاصی ماما همراه');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('mama_information', function (Blueprint $table) {
            $table->dropColumn('doula_site_share');
        });
    }
};
