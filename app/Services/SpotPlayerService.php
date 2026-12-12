<?php

namespace App\Services;

use App\Models\Course;
use App\Models\CourseOrder;
use App\Models\SpotPlayerLicence;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * ساخت لایسنس دوره‌های ویدیویی در اسپات پلیر.
 *
 * مستندات: https://spotplayer.ir/help/api
 */
class SpotPlayerService
{
    /**
     * ساخت لایسنس و ذخیره آن برای سفارش (در صورت نبود لایسنس قبلی).
     *
     * @throws \RuntimeException وقتی ساخت لایسنس ناموفق باشد
     */
    public function issueLicenceForOrder(CourseOrder $order): SpotPlayerLicence
    {
        $existing = $order->spotPlayerLicence;

        if ($existing) {
            return $existing;
        }

        $licence = $this->createLicence($order);

        $record = SpotPlayerLicence::create([
            'course_id' => $order->course_id,
            'user_id' => $order->user_id,
            'course_order_id' => $order->id,
            'spot_licence_id' => $licence['id'],
            'spot_key' => $licence['key'],
            'spot_url' => $this->playUrl($licence['url']),
            'spot_payload' => (string) $order->track_number,
            'spot_response' => $licence['response'],
        ]);

        $order->update([
            'licence_issued_at' => now(),
            'licence_failed_at' => null,
        ]);

        return $record;
    }

    /**
     * ساخت لایسنس برای یک سفارش دوره.
     *
     * @return array{id: string, key: string, url: string, response: array}
     *
     * @throws \RuntimeException وقتی ساخت لایسنس ناموفق باشد
     */
    public function createLicence(CourseOrder $order): array
    {
        $order->loadMissing(['course.courseLimit', 'user']);

        $course = $order->course;
        $user = $order->user;

        if (! $course || empty($course->spot_player_code)) {
            throw new \RuntimeException('دوره یا کد اسپات پلیر دوره یافت نشد.');
        }

        $payload = $this->buildPayload($course, $user, $order);

        $response = Http::withHeaders([
            '$API' => (string) config('services.spotplayer.api_key'),
            '$LEVEL' => '-1',
        ])
            ->acceptJson()
            ->asJson()
            ->timeout(30)
            ->post($this->baseUrl().'/license/edit/', $payload);

        $body = (array) ($response->json() ?? []);

        if (! $response->successful() || isset($body['ex']) || empty($body['key'])) {
            $message = $body['ex']['msg'] ?? ('پاسخ نامعتبر از اسپات پلیر (HTTP '.$response->status().')');

            Log::error('SpotPlayer licence creation failed', [
                'course_order_id' => $order->id,
                'status' => $response->status(),
                'body' => $body,
            ]);

            throw new \RuntimeException($message);
        }

        return [
            'id' => (string) ($body['_id'] ?? ''),
            'key' => (string) $body['key'],
            'url' => (string) ($body['url'] ?? ''),
            'response' => $body,
        ];
    }

    /**
     * آدرس کامل پخش/دانلود لایسنس.
     */
    public function playUrl(string $path): string
    {
        if ($path === '') {
            return '';
        }

        return rtrim((string) config('services.spotplayer.download_base', 'https://dl.spotplayer.ir'), '/').'/'.ltrim($path, '/');
    }

    /**
     * @return array<string, mixed>
     */
    private function buildPayload(Course $course, ?User $user, CourseOrder $order): array
    {
        $limit = $course->courseLimit;

        $device = [
            'p0' => (int) ($limit?->p0_all_device ?? 0),
            'p1' => (int) ($limit?->p1_windows ?? 0),
            'p2' => (int) ($limit?->p2_macos ?? 0),
            'p3' => (int) ($limit?->p3_linux ?? 0),
            'p4' => (int) ($limit?->p4_android ?? 0),
            'p5' => (int) ($limit?->p5_ios ?? 0),
            'p6' => (int) ($limit?->p6_webapp ?? 0),
        ];

        // اگر ادمین هیچ محدودیتی تعیین نکرده باشد، حداقل یک دستگاه مجاز شود.
        if (array_sum($device) === 0) {
            $device['p0'] = 1;
        }

        return [
            'test' => (bool) config('services.spotplayer.test_mode', false),
            'course' => [$course->spot_player_code],
            'name' => $this->userName($user),
            'payload' => (string) $order->track_number,
            'offline' => (int) ($course->spot_offline ?? 30),
            'data' => [
                'confs' => 0,
                'limit' => [
                    $course->spot_player_code => '0-',
                ],
            ],
            'watermark' => [
                'position' => 511,
                'reposition' => 15,
                'margin' => 40,
                'texts' => [
                    [
                        'text' => (string) ($user?->mobile ?: $order->track_number),
                        'repeat' => 10,
                        'font' => 1,
                        'weight' => 1,
                        'color' => 2164260863,
                        'size' => 50,
                        'stroke' => ['color' => 2164260863, 'size' => 1],
                    ],
                ],
            ],
            'device' => $device,
        ];
    }

    private function userName(?User $user): string
    {
        $name = trim(($user?->first_name ?? '').' '.($user?->last_name ?? ''));

        return $name !== '' ? $name : 'کاربر';
    }

    private function baseUrl(): string
    {
        return rtrim((string) config('services.spotplayer.base_url', 'https://panel.spotplayer.ir'), '/');
    }
}
