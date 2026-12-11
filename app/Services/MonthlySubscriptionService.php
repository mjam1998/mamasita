<?php

namespace App\Services;

use App\Enums\CallStatus;
use App\Models\Call;
use App\Models\MonthlySubscription;
use App\Models\Ticket;
use App\Models\WeeklyVideo;
use Carbon\CarbonInterface;
use Illuminate\Support\Str;

/**
 * فعال‌سازی اشتراک ماهانه پس از پرداخت موفق:
 * - ساخت تیکت/صفحه چت
 * - ساخت تماس‌های هفتگی
 * - ساخت ویدیوهای هفتگی (بدون ویدیو تا زمان آپلود ادمین)
 */
class MonthlySubscriptionService
{
    public function activate(MonthlySubscription $subscription): void
    {
        $subscription->loadMissing(['mama', 'user']);

        $startsAt = $subscription->starts_at ?? now();
        $months = max(1, (int) $subscription->month_period);
        $endsAt = $subscription->ends_at ?? $startsAt->copy()->addMonths($months);

        $subscription->starts_at = $startsAt;
        $subscription->ends_at = $endsAt;

        if (! $subscription->ticket_id) {
            $ticket = $this->createTicket($subscription);
            $subscription->ticket_id = $ticket->id;
        }

        $subscription->save();

        if ($subscription->calls()->exists() || $subscription->WeeklyVideos()->exists()) {
            return;
        }

        $weeks = $this->weekRanges($startsAt, $endsAt);
        $weeksCount = count($weeks);

        if ($weeksCount === 0) {
            return;
        }

        $mamaShare = (int) $subscription->mama_share;
        $perCall = intdiv($mamaShare, $weeksCount);
        $remainder = $mamaShare - ($perCall * $weeksCount);

        $firstSaturday = $startsAt->copy()->startOfDay();
        while ((int) $firstSaturday->dayOfWeek !== CarbonInterface::SATURDAY) {
            $firstSaturday = $firstSaturday->addDay();
        }

        foreach ($weeks as $index => [$weekStart, $weekEnd]) {
            Call::create([
                'monthly_subscription_id' => $subscription->id,
                'status' => CallStatus::MamaWaiting,
                'pay_amount' => $perCall + ($index === $weeksCount - 1 ? $remainder : 0),
                'start_at' => $weekStart,
                'expire_at' => $weekEnd,
            ]);

            WeeklyVideo::create([
                'monthly_subscription_id' => $subscription->id,
                'video_id' => null,
                'is_seen' => false,
                'show_date' => $firstSaturday->copy()->addWeeks($index),
            ]);
        }
    }

    /**
     * بازه‌های هفتگی از شروع تا پایان اشتراک.
     *
     * @return array<int, array{0: CarbonInterface, 1: CarbonInterface}>
     */
    private function weekRanges(CarbonInterface $startsAt, CarbonInterface $endsAt): array
    {
        $ranges = [];
        $cursor = $startsAt->copy();

        while ($cursor->lt($endsAt)) {
            $next = $cursor->copy()->addDays(7);
            $weekEnd = $next->gt($endsAt) ? $endsAt->copy() : $next->copy()->subSecond();

            $ranges[] = [$cursor->copy(), $weekEnd];
            $cursor = $next;
        }

        return $ranges;
    }

    private function createTicket(MonthlySubscription $subscription): Ticket
    {
        $mamaName = trim(($subscription->mama?->first_name ?? '').' '.($subscription->mama?->last_name ?? '')) ?: 'ماما';

        $ticket = Ticket::create([
            'user_id' => $subscription->user_id,
            'mama_id' => $subscription->mama_id,
            'track_number' => $this->uniqueTicketTrackNumber(),
            'title' => 'اشتراک ماهانه - '.$mamaName,
            'message' => 'این تیکت پس از پرداخت موفق اشتراک ماهانه با کد پیگیری '.$subscription->track_number.' ایجاد شده است.',
            'status' => 'open',
        ]);

        $ticket->messages()->create([
            'user_id' => $subscription->user_id,
            'message' => 'سلام، اشتراک ماهانه من با کد پیگیری '.$subscription->track_number.' فعال شد.',
        ]);

        return $ticket;
    }

    private function uniqueTicketTrackNumber(): string
    {
        do {
            $trackNumber = strtoupper(Str::random(10));
        } while (Ticket::query()->where('track_number', $trackNumber)->exists());

        return $trackNumber;
    }
}
