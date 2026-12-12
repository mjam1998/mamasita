<?php

namespace App\Jobs;

use App\Enums\CallStatus;
use App\Enums\SubscriptionStatus;
use App\Models\Call;
use App\Services\SmsService;
use Illuminate\Support\Facades\Log;
use Morilog\Jalali\Jalalian;

/**
 * یادآوری به ماما برای تماس‌هایی که مهلتشان گذشته و هنوز انجام نشده‌اند.
 */
class RemindMissedCallsJob
{
    public function handle(SmsService $sms): void
    {
        Call::query()
            ->where('status', CallStatus::MamaWaiting->value)
            ->whereNull('mama_reminded_at')
            ->whereNotNull('expire_at')
            ->where('expire_at', '<', now())
            ->whereHas('monthlySubscription', fn ($query) => $query->where('status', SubscriptionStatus::Active->value))
            ->with(['monthlySubscription.mama'])
            ->chunkById(100, function ($calls) use ($sms) {
                foreach ($calls as $call) {
                    try {
                        $mama = $call->monthlySubscription?->mama;

                        if ($mama?->mobile) {
                            $sms->sendTemplate($mama->mobile, config('sms.templates.monthly_call_reminder'), [
                                'NAME' => trim(($mama->first_name ?? '').' '.($mama->last_name ?? '')) ?: 'ماما',
                                'BUYER' => trim(($call->monthlySubscription?->user->first_name ?? '').' '.($call->monthlySubscription?->user->last_name ?? '')) ?: 'ماما',
                                'TYPE' => 'ماهانه',
                                'TRACK' => $call->monthlySubscription?->track_number ?? '',
                            ]);
                        }

                        $call->mama_reminded_at = now();
                        $call->save();
                    } catch (\Throwable $exception) {
                        Log::error('RemindMissedCallsJob failed', [
                            'call_id' => $call->id,
                            'message' => $exception->getMessage(),
                        ]);
                    }
                }
            });
    }
}
