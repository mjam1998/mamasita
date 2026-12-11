<?php

namespace App\Services\Payment;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * سرویس مشترک درگاه بانکی زیبال.
 *
 * این سرویس فقط با درگاه صحبت می‌کند و منطق محصولات (ویزیت آنلاین،
 * اشتراک ماهانه، ماما همراه و دوره ویدیویی) در کنترلرها/سرویس‌های
 * جداگانه پیاده‌سازی می‌شود تا در آینده قابل استفاده مجدد باشد.
 *
 * مستندات: https://help.zibal.ir/ipg/
 */
class ZibalPaymentService
{
    public const RESULT_SUCCESS = 100;

    public const RESULT_ALREADY_VERIFIED = 201;

    /**
     * درخواست پرداخت و دریافت trackId.
     *
     * @param  int  $amountInRial  مبلغ به ریال (زیبال مبلغ را ریالی می‌گیرد)
     * @return array{result?: int, trackId?: int|string, message?: string}
     */
    public function request(
        int $amountInRial,
        string $callbackUrl,
        string $description = '',
        ?string $mobile = null,
        ?string $orderId = null,
    ): array {
        $payload = array_filter([
            'merchant' => $this->merchant(),
            'amount' => $amountInRial,
            'callbackUrl' => $callbackUrl,
            'description' => $description !== '' ? $description : null,
            'mobile' => $mobile ?: null,
            'orderId' => $orderId ?: null,
        ], fn ($value) => $value !== null);

        try {
            $response = Http::acceptJson()
                ->asJson()
                ->timeout(20)
                ->post($this->baseUrl().'/v1/request', $payload);

            if (! $response->successful()) {
                Log::error('Zibal request failed', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                return ['result' => -1, 'message' => 'gateway-unavailable'];
            }

            return (array) ($response->json() ?? ['result' => -1, 'message' => 'invalid-response']);
        } catch (\Throwable $exception) {
            Log::error('Zibal request exception', ['message' => $exception->getMessage()]);

            return ['result' => -1, 'message' => $exception->getMessage()];
        }
    }

    /**
     * تایید پرداخت.
     *
     * @return array{result?: int, amount?: int, refNumber?: int|string, paidAt?: string, message?: string}
     */
    public function verify(int $trackId): array
    {
        try {
            $response = Http::acceptJson()
                ->asJson()
                ->timeout(20)
                ->post($this->baseUrl().'/v1/verify', [
                    'merchant' => $this->merchant(),
                    'trackId' => $trackId,
                ]);

            if (! $response->successful()) {
                Log::error('Zibal verify failed', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                return ['result' => -1, 'message' => 'gateway-unavailable'];
            }

            return (array) ($response->json() ?? ['result' => -1, 'message' => 'invalid-response']);
        } catch (\Throwable $exception) {
            Log::error('Zibal verify exception', ['message' => $exception->getMessage()]);

            return ['result' => -1, 'message' => $exception->getMessage()];
        }
    }

    public function requestSucceeded(array $response): bool
    {
        return (int) ($response['result'] ?? -1) === self::RESULT_SUCCESS
            && ! empty($response['trackId']);
    }

    public function verifySucceeded(array $response): bool
    {
        return in_array((int) ($response['result'] ?? -1), [
            self::RESULT_SUCCESS,
            self::RESULT_ALREADY_VERIFIED,
        ], true);
    }

    public function startUrl(int|string $trackId): string
    {
        return $this->baseUrl().'/start/'.$trackId;
    }

    public function merchant(): string
    {
        return (string) config('services.zibal.merchant', 'zibal');
    }

    protected function baseUrl(): string
    {
        return rtrim((string) config('services.zibal.base_url', 'https://gateway.zibal.ir'), '/');
    }
}
