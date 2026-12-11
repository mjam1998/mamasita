<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('weekly_videos', function (Blueprint $table) {
            $table->unsignedBigInteger('video_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('weekly_videos', function (Blueprint $table) {
            $table->unsignedBigInteger('video_id')->nullable(false)->change();
        });
    }
};
