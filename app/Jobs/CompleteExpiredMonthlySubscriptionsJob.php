<?php

namespace App\Jobs;

use App\Enums\SubscriptionStatus;
use App\Models\MonthlySubscription;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * بستن خودکار اشتراک‌های ماهانه‌ای که تاریخ پایان آن‌ها گذشته است:
 * وضعیت اشتراک به «کامل شده» تغییر می‌کند و تیکت مربوط به آن بسته می‌شود.
 */
class CompleteExpiredMonthlySubscriptionsJob
{
    public function handle(): void
    {
        MonthlySubscription::query()
            ->where('status', SubscriptionStatus::Active->value)
            ->whereNotNull('ends_at')
            ->where('ends_at', '<', now())
            ->chunkById(100, function ($subscriptions) {
                foreach ($subscriptions as $subscription) {
                    try {
                        DB::transaction(function () use ($subscription) {
                            $locked = MonthlySubscription::query()
                                ->whereKey($subscription->id)
                                ->lockForUpdate()
                                ->first();

                            if (! $locked || $locked->status !== SubscriptionStatus::Active) {
                                return;
                            }

                            $locked->status = SubscriptionStatus::Completed;
                            $locked->save();

                            if ($locked->ticket_id) {
                                $ticket = $locked->ticket()->first();

                                if ($ticket && $ticket->status !== 'closed') {
                                    $ticket->close();
                                }
                            }
                        });
                    } catch (\Throwable $exception) {
                        Log::error('CompleteExpiredMonthlySubscriptionsJob failed', [
                            'monthly_subscription_id' => $subscription->id,
                            'message' => $exception->getMessage(),
                        ]);
                    }
                }
            });
    }
}
