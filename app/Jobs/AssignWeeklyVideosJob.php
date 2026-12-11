<?php

namespace App\Jobs;

use App\Services\WeeklyVideoService;
use Illuminate\Support\Facades\Log;

/**
 * تخصیص آخرین ویدیوی نوع «اشتراک» به ویدیوهای هفتگی‌ای که موعد نمایش‌شان رسیده
 * و ادمین تا آن زمان ویدیوی جدیدی آپلود نکرده است.
 */
class AssignWeeklyVideosJob
{
    public function handle(WeeklyVideoService $weeklyVideos): void
    {
        try {
            $count = $weeklyVideos->assignLatestToDue();

            if ($count > 0) {
                Log::info('AssignWeeklyVideosJob: weekly videos updated', ['count' => $count]);
            }
        } catch (\Throwable $exception) {
            Log::error('AssignWeeklyVideosJob failed', ['message' => $exception->getMessage()]);
        }
    }
}
