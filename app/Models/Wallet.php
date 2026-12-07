<?php

namespace App\Models;

use App\Enums\AdminPayStatus;
use App\Enums\AdminPayType;
use App\Enums\TransactionType;
use Exception;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

class Wallet extends Model
{
    protected $fillable = [
        'user_id',
    ];

    protected static function booted(): void
    {
        static::deleting(function (Wallet $wallet) {
            throw new Exception('کیف پول مالی هرگز قابل حذف نیست.');
        });
    }

    /**
     * واریز و شارژ کیف پول
     */
    public function deposit(int $amount): void
    {
        if ($amount <= 0) {
            throw new InvalidArgumentException('مبلغ واریز باید بزرگتر از صفر باشد.');
        }

        // افزایش هم‌زمان کل موجودی و موجودی در دسترس
        $this->increment('total_balance', $amount);
        $this->increment('available_balance', $amount);
    }

    /**
     * برداشت یا خرید از کیف پول (از موجودی آزاد)
     */
    public function withdraw(int $amount): void
    {
        if ($amount <= 0) {
            throw new InvalidArgumentException('مبلغ برداشت باید بزرگتر از صفر باشد.');
        }

        if ($this->available_balance < $amount) {
            throw new Exception('موجودی قابل برداشت کیف پول کافی نیست.');
        }

        // کسر هم‌زمان از کل موجودی و موجودی در دسترس
        $this->decrement('available_balance', $amount);
        $this->decrement('total_balance', $amount);
    }

    /**
     * مسدود کردن بخشی از موجودی (مثلاً برای درخواست تسویه حساب یا گرویی)
     */
    public function blockFunds(int $amount): void
    {
        if ($amount <= 0) {
            throw new InvalidArgumentException('مبلغ مسدودی باید بزرگتر از صفر باشد.');
        }

        if ($this->available_balance < $amount) {
            throw new Exception('موجودی در دسترس برای مسدودسازی کافی نیست.');
        }

        $this->decrement('available_balance', $amount);
        $this->increment('blocked_balance', $amount);
    }

    /**
     * آزادسازی وجه مسدود شده (برگشت به موجودی در دسترس)
     */
    public function unblockFunds(int $amount, ?int $adminPayId = null): void
    {
        if ($amount <= 0) {
            throw new InvalidArgumentException('مبلغ آزادسازی باید بزرگتر از صفر باشد.');
        }

        $this->assertCanReleaseBlockedFunds($amount, $adminPayId);

        if ($this->blocked_balance < $amount) {
            throw new Exception('مبلغ درخواستی بیشتر از کل موجودی مسدود شده است.');
        }

        $this->decrement('blocked_balance', $amount);
        $this->increment('available_balance', $amount);
    }

    /**
     * واریز مستقیم وجه به حالت مسدود (مثلاً پول امن / اسکرو / ودیعه سفارش)
     */
    public function depositBlocked(int $amount): void
    {
        if ($amount <= 0) {
            throw new InvalidArgumentException('مبلغ واریزی باید بزرگتر از صفر باشد.');
        }

        // افزایش هم‌زمان کل موجودی و موجودی مسدود شده
        // available_balance بدون تغییر می‌ماند
        $this->increment('total_balance', $amount);
        $this->increment('blocked_balance', $amount);
    }

    /**
     * کسر مستقیم از وجه مسدود شده
     */
    public function settleBlocked(int $amount, ?int $adminPayId = null): void
    {
        if ($amount <= 0) {
            throw new InvalidArgumentException('مبلغ تسویه باید بزرگتر از صفر باشد.');
        }

        $this->assertCanReleaseBlockedFunds($amount, $adminPayId);

        if ($this->blocked_balance < $amount) {
            throw new Exception('مبلغ تسویه بیشتر از موجودی مسدود شده است.');
        }

        $this->decrement('blocked_balance', $amount);
        $this->decrement('total_balance', $amount);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function transactions()
    {
        return $this->hasMany(Transaction::class);
    }

    /** مبلغی که هنوز برای یک درخواست تسویه در این کیف پول رزرو است. */
    public function reservedForAdminPay(int $adminPayId): int
    {
        $reserved = $this->transactions()
            ->where('referenceable_type', AdminPay::class)
            ->where('referenceable_id', $adminPayId)
            ->whereIn('type', [
                TransactionType::Block->value,
                TransactionType::Unblock->value,
                TransactionType::Settle->value,
            ])
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN type = ? THEN amount ELSE -amount END), 0) AS reserved_amount',
                [TransactionType::Block->value]
            )
            ->value('reserved_amount');

        return max(0, (int) $reserved);
    }

    /** مبلغ بلوکه‌شده‌ای که برای درخواست‌های تسویه در انتظار رزرو نشده است. */
    public function unreservedBlockedBalance(): int
    {
        $pendingRequests = AdminPay::query()
            ->where('user_id', $this->user_id)
            ->where('type', AdminPayType::MamaShare->value)
            ->where('status', AdminPayStatus::Waiting->value)
            ->get(['id', 'amount']);

        if ($pendingRequests->isEmpty()) {
            return max(0, (int) $this->blocked_balance);
        }

        $reserved = 0;
        foreach ($pendingRequests as $request) {
            $requestReservation = $this->reservedForAdminPay((int) $request->id);

            // اگر مبلغ رزرو با درخواست هم‌خوان نباشد، آزادسازی عمومی را متوقف کن.
            if ($requestReservation !== (int) $request->amount) {
                return 0;
            }

            $reserved += $requestReservation;
        }

        return max(0, (int) $this->blocked_balance - $reserved);
    }

    private function assertCanReleaseBlockedFunds(int $amount, ?int $adminPayId): void
    {
        if ($adminPayId !== null) {
            $isPendingMamaPayout = AdminPay::query()
                ->whereKey($adminPayId)
                ->where('user_id', $this->user_id)
                ->where('type', AdminPayType::MamaShare->value)
                ->where('status', AdminPayStatus::Waiting->value)
                ->exists();

            if (! $isPendingMamaPayout) {
                throw new Exception('این درخواست تسویه برای این کیف پول معتبر یا در انتظار نیست.');
            }

            if ($this->reservedForAdminPay($adminPayId) !== $amount) {
                throw new Exception('مبلغ رزروشده با این درخواست تسویه هم‌خوانی ندارد.');
            }

            return;
        }

        if ($amount > $this->unreservedBlockedBalance()) {
            throw new Exception('این مبلغ برای درخواست‌های تسویه در انتظار رزرو شده است.');
        }
    }
}
