<?php

namespace App\Services;

use App\Enums\TransactionDirection;
use App\Enums\TransactionType;
use App\Models\DoulaSubscription;
use App\Models\Transaction;
use App\Models\Wallet;
use Illuminate\Support\Str;

/**
 * مدیریت مالی سهم ماما در اشتراک ماما همراه زایمان:
 * - پس از پرداخت موفق: واریز به موجودی بلوکه
 * - پس از تایید مادر یا آزادسازی خودکار: انتقال از بلوکه به موجودی آزاد
 */
class DoulaFundsService
{
    public function blockForSubscription(DoulaSubscription $subscription): void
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
            'description' => 'واریز سهم ماما به موجودی بلوکه برای ماما همراه با کد پیگیری '.$subscription->track_number,
            'referenceable_type' => DoulaSubscription::class,
            'referenceable_id' => $subscription->id,
        ]);
    }

    public function releaseToMama(DoulaSubscription $subscription): void
    {
        $amount = (int) $subscription->mama_share;

        if ($amount <= 0) {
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
            'description' => 'آزادسازی سهم ماما از موجودی بلوکه برای ماما همراه با کد پیگیری '.$subscription->track_number,
            'referenceable_type' => DoulaSubscription::class,
            'referenceable_id' => $subscription->id,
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
