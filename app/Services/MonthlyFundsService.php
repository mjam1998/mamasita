<?php

namespace App\Services;

use App\Enums\TransactionDirection;
use App\Enums\TransactionType;
use App\Models\Call;
use App\Models\MonthlySubscription;
use App\Models\Transaction;
use App\Models\Wallet;
use Illuminate\Support\Str;

/**
 * مدیریت مالی سهم ماما در اشتراک ماهانه:
 * - پس از پرداخت موفق کل سهم ماما به موجودی بلوکه منتقل می‌شود.
 * - پس از تایید مادر برای هر تماس، مبلغ همان تماس از بلوکه آزاد می‌شود.
 */
class MonthlyFundsService
{
    public function blockForSubscription(MonthlySubscription $subscription): void
    {
        $amount = (int) $subscription->mama_share;

        if ($amount <= 0) {
            return;
        }

        $wallet = Wallet::query()->firstOrCreate(['user_id' => $subscription->mama_id]);
        $wallet = Wallet::query()->whereKey($wallet->id)->lockForUpdate()->firstOrFail();

        $wallet->depositBlocked($amount);
        $wallet->refresh();

        Transaction::create([
            'wallet_id' => $wallet->id,
            'track_number' => $this->uniqueTransactionTrackNumber(),
            'amount' => $amount,
            'direction' => TransactionDirection::Credit,
            'type' => TransactionType::DepositBlocked,
            'total_balance_after' => $wallet->total_balance,
            'available_balance_after' => $wallet->available_balance,
            'blocked_balance_after' => $wallet->blocked_balance,
            'description' => 'واریز سهم ماما به موجودی بلوکه برای اشتراک ماهانه با کد پیگیری '.$subscription->track_number,
            'referenceable_type' => MonthlySubscription::class,
            'referenceable_id' => $subscription->id,
        ]);
    }

    public function releaseCall(Call $call): void
    {
        $amount = (int) $call->pay_amount;

        if ($amount <= 0) {
            return;
        }

        $subscription = $call->monthlySubscription;

        if (! $subscription) {
            return;
        }

        $wallet = Wallet::query()->where('user_id', $subscription->mama_id)->lockForUpdate()->first();

        if (! $wallet) {
            return;
        }

        $wallet->unblockFunds($amount);
        $wallet->refresh();

        Transaction::create([
            'wallet_id' => $wallet->id,
            'track_number' => $this->uniqueTransactionTrackNumber(),
            'amount' => $amount,
            'direction' => TransactionDirection::Credit,
            'type' => TransactionType::Unblock,
            'total_balance_after' => $wallet->total_balance,
            'available_balance_after' => $wallet->available_balance,
            'blocked_balance_after' => $wallet->blocked_balance,
            'description' => 'آزادسازی سهم ماما از تماس اشتراک ماهانه با کد پیگیری '.$subscription->track_number,
            'referenceable_type' => Call::class,
            'referenceable_id' => $call->id,
        ]);
    }

    private function uniqueTransactionTrackNumber(): string
    {
        do {
            $trackNumber = strtoupper(Str::random(10));
        } while (Transaction::query()->where('track_number', $trackNumber)->exists());

        return $trackNumber;
    }
}
