<?php

use App\Jobs\AssignWeeklyVideosJob;
use App\Jobs\ReleaseDoulaFundsJob;
use App\Jobs\RemindMissedCallsJob;
use Illuminate\Support\Facades\Schedule;

Schedule::job(new ReleaseDoulaFundsJob)
    ->hourly()
    ->name('release-doula-funds');

Schedule::job(new AssignWeeklyVideosJob)
    ->hourly()
    ->name('assign-weekly-videos');

Schedule::job(new RemindMissedCallsJob)
    ->hourly()
    ->name('remind-missed-calls');
