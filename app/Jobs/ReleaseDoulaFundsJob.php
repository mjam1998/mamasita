<?php

namespace App\Jobs;

use App\Enums\DoulaSubscriptionStatus;
use App\Models\DoulaSubscription;
use App\Services\DoulaFundsService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * آزادسازی خودکار سهم ماما از موجودی بلوکه:
 * اگر ماما بعد از تاریخ زایمان انجام زایمان را تایید کرده باشد و ۴۸ ساعت
 * از زمان تایید ماما گذشته باشد و مادر تایید نکرده باشد، مبلغ آزاد می‌شود
 * و وضعیت اشتراک «کامل شده» می‌گردد.
 */
class ReleaseDoulaFundsJob
{
    public function handle(DoulaFundsService $funds): void
    {
        $threshold = now()->subHours(48);

        DoulaSubscription::query()
            ->where('status', DoulaSubscriptionStatus::MomWaiting->value)
            ->whereNotNull('mama_confirmed_at')
            ->whereNull('funds_released_at')
            ->whereColumn('mama_confirmed_at', '>=', 'doula_date')
            ->where('mama_confirmed_at', '<=', $threshold)
            ->chunkById(100, function ($subscriptions) use ($funds) {
                foreach ($subscriptions as $subscription) {
                    try {
                        DB::transaction(function () use ($subscription, $funds) {
                            $locked = DoulaSubscription::query()
                                ->whereKey($subscription->id)
                                ->lockForUpdate()
                                ->first();

                            if (! $locked
                                || $locked->status !== DoulaSubscriptionStatus::MomWaiting
                                || $locked->funds_released_at !== null) {
                                return;
                            }

                            $funds->releaseToMama($locked);

                            $locked->status = DoulaSubscriptionStatus::Completed;
                            $locked->funds_released_at = now();
                            $locked->save();
                        });
                    } catch (\Throwable $exception) {
                        Log::error('ReleaseDoulaFundsJob failed', [
                            'doula_subscription_id' => $subscription->id,
                            'message' => $exception->getMessage(),
                        ]);
                    }
                }
            });
    }
}
