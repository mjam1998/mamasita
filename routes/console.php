<?php

use App\Jobs\ReleaseDoulaFundsJob;
use Illuminate\Support\Facades\Schedule;

Schedule::job(new ReleaseDoulaFundsJob)
    ->hourly()
    ->name('release-doula-funds');
