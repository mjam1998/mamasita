<?php

namespace App\Services;

use App\Enums\VideoType;
use App\Models\Video;
use App\Models\WeeklyVideo;
use Carbon\CarbonInterface;

/**
 * تخصیص آخرین ویدیوی فعال نوع «اشتراک» به ویدیوهای هفتگی که موعد نمایش‌شان رسیده
 * و هنوز ویدیویی به آن‌ها اختصاص داده نشده است.
 */
class WeeklyVideoService
{
    public function assignLatestToDue(?CarbonInterface $until = null): int
    {
        $video = Video::query()
            ->where('type', VideoType::Subscription)
            ->where('is_active', true)
            ->latest('id')
            ->first();

        if (! $video) {
            return 0;
        }

        return WeeklyVideo::query()
            ->whereNull('video_id')
            ->where('show_date', '<=', $until ?? now())
            ->update(['video_id' => $video->id]);
    }
}
