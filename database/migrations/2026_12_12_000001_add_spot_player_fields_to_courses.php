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
        Schema::table('courses', function (Blueprint $table) {
            $table->unsignedSmallInteger('spot_offline')->nullable()->default(30)->after('spot_player_code');
        });

        Schema::table('course_orders', function (Blueprint $table) {
            $table->timestamp('licence_issued_at')->nullable()->after('status');
            $table->timestamp('licence_failed_at')->nullable()->after('licence_issued_at');
        });

        Schema::table('spot_player_licences', function (Blueprint $table) {
            $table->string('spot_payload')->nullable()->after('spot_url');
            $table->json('spot_response')->nullable()->after('spot_payload');
            $table->timestamp('revoked_at')->nullable()->after('spot_response');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('spot_player_licences', function (Blueprint $table) {
            $table->dropColumn(['spot_payload', 'spot_response', 'revoked_at']);
        });

        Schema::table('course_orders', function (Blueprint $table) {
            $table->dropColumn(['licence_issued_at', 'licence_failed_at']);
        });

        Schema::table('courses', function (Blueprint $table) {
            $table->dropColumn('spot_offline');
        });
    }
};
