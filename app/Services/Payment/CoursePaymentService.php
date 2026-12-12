<?php

namespace App\Services\Payment;

use App\Models\CourseOrder;
use App\Models\User;
use App\Models\UserPay;
use Illuminate\Support\Str;

/**
 * شروع/تکرار پرداخت یک سفارش دوره ویدیویی از طریق درگاه مشترک.
 */
class CoursePaymentService
{
    public function __construct(private ZibalPaymentService $zibal) {}

    /**
     * @return array{ok: bool, url?: string, message?: string}
     */
    public function start(CourseOrder $order, User $user): array
    {
        $userPay = UserPay::create([
            'user_id' => $user->id,
            'amount' => (int) $order->pay_amount,
            'authority' => '',
            'track_number' => $this->uniqueTrackNumber(),
            'is_paid' => false,
            'gateway' => 'zibal',
            'referenceable_type' => CourseOrder::class,
            'referenceable_id' => $order->id,
        ]);

        $callbackUrl = config('services.zibal.callback_url') ?: route('payments.zibal.callback');

        $response = $this->zibal->request(
            amountInRial: (int) $order->pay_amount * 10,
            callbackUrl: $callbackUrl,
            description: 'دوره ویدیویی - '.$order->track_number,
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
