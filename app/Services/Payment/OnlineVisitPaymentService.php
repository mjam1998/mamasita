<?php

namespace App\Services\Payment;

use App\Models\OnlineVisit;
use App\Models\User;
use App\Models\UserPay;
use Illuminate\Support\Str;

/**
 * شروع/تکرار پرداخت یک ویزیت آنلاین از طریق درگاه مشترک.
 */
class OnlineVisitPaymentService
{
    public function __construct(private ZibalPaymentService $zibal) {}

    /**
     * یک رکورد پرداخت جدید برای ویزیت می‌سازد و کاربر را به درگاه می‌فرستد.
     *
     * @return array{ok: bool, url?: string, message?: string}
     */
    public function start(OnlineVisit $visit, User $user): array
    {
        $userPay = UserPay::create([
            'user_id' => $user->id,
            'amount' => (int) $visit->pay_amount,
            'authority' => '',
            'track_number' => $this->uniqueTrackNumber(),
            'is_paid' => false,
            'gateway' => 'zibal',
            'referenceable_type' => OnlineVisit::class,
            'referenceable_id' => $visit->id,
        ]);

        $callbackUrl = config('services.zibal.callback_url') ?: route('payments.zibal.callback');

        $response = $this->zibal->request(
            amountInRial: (int) $visit->pay_amount * 10,
            callbackUrl: $callbackUrl,
            description: 'ویزیت آنلاین - '.$visit->track_number,
            mobile: $user->mobile,
            orderId: $userPay->track_number,
        );

        if (! $this->zibal->requestSucceeded($response)) {
            $userPay->delete();

            return [
                'ok' => false,
                'message' => 'اتصال به درگاه پرداخت برقرار نشد. لطفاً دوباره تلاش کنید.',
            ];
        }

        $userPay->update([
            'authority' => (string) $response['trackId'],
            'gateway_payload' => $response,
        ]);

        return [
            'ok' => true,
            'url' => $this->zibal->startUrl($response['trackId']),
        ];
    }

    private function uniqueTrackNumber(): string
    {
        do {
            $trackNumber = strtoupper(Str::random(10));
        } while (UserPay::query()->where('track_number', $trackNumber)->exists());

        return $trackNumber;
    }
}
