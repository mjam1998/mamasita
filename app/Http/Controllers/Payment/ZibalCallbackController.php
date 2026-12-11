<?php

namespace App\Http\Controllers\Payment;

use App\Enums\DoulaSubscriptionStatus;
use App\Enums\PlatformRevenueDirection;
use App\Enums\PlatformRevenueType;
use App\Enums\SubscriptionStatus;
use App\Enums\TransactionDirection;
use App\Enums\TransactionType;
use App\Http\Controllers\Controller;
use App\Models\DoulaSubscription;
use App\Models\MonthlySubscription;
use App\Models\OnlineVisit;
use App\Models\PlatformRevenue;
use App\Models\Ticket;
use App\Models\Transaction;
use App\Models\User;
use App\Models\UserPay;
use App\Models\Wallet;
use App\Services\DoulaFundsService;
use App\Services\MonthlyFundsService;
use App\Services\MonthlySubscriptionService;
use App\Services\Payment\ZibalPaymentService;
use App\Services\SmsService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ZibalCallbackController extends Controller
{
    public function handle(
        Request $request,
        ZibalPaymentService $zibal,
        SmsService $sms,
        DoulaFundsService $doulaFunds,
        MonthlyFundsService $monthlyFunds,
        MonthlySubscriptionService $monthlyService,
    ) {
        $trackId = trim((string) $request->query('trackId', ''));

        if ($trackId === '') {
            return redirect()->route('home')->with('error', 'اطلاعات بازگشتی درگاه نامعتبر است.');
        }

        $userPay = UserPay::query()->where('authority', $trackId)->first();

        if (! $userPay) {
            Log::warning('Zibal callback: user pay not found', ['trackId' => $trackId]);

            return redirect()->route('home')->with('error', 'تراکنش موردنظر یافت نشد.');
        }

        /** @var Model|null $referenceable */
        $referenceable = $userPay->referenceable;

        if (! $referenceable instanceof OnlineVisit
            && ! $referenceable instanceof DoulaSubscription
            && ! $referenceable instanceof MonthlySubscription) {
            Log::warning('Zibal callback: unsupported reference type', ['trackId' => $trackId]);

            return redirect()->route('home')->with('error', 'نوع تراکنش پشتیبانی نمی‌شود.');
        }

        if ($userPay->is_paid) {
            return $this->redirectToResult($referenceable, true);
        }

        $verify = $zibal->verify((int) $trackId);

        if (! $zibal->verifySucceeded($verify)) {
            $userPay->update(['gateway_payload' => $verify]);

            Log::info('Zibal verify unsuccessful', ['trackId' => $trackId, 'verify' => $verify]);

            return $this->redirectToResult($referenceable, false);
        }

        if ((int) ($verify['amount'] ?? 0) !== (int) $userPay->amount * 10) {
            Log::error('Zibal amount mismatch', [
                'trackId' => $trackId,
                'expected' => (int) $userPay->amount * 10,
                'received' => $verify['amount'] ?? null,
            ]);

            return $this->redirectToResult($referenceable, false);
        }

        try {
            $didProcess = match (true) {
                $referenceable instanceof OnlineVisit => $this->processOnlineVisit($userPay, $verify),
                $referenceable instanceof DoulaSubscription => $this->processDoula($userPay, $verify, $doulaFunds),
                $referenceable instanceof MonthlySubscription => $this->processMonthly($userPay, $verify, $monthlyFunds, $monthlyService),
            };
        } catch (\Throwable $exception) {
            report($exception);

            return redirect()
                ->route('home')
                ->with('error', 'پرداخت دریافت شد اما پردازش سفارش با خطا مواجه شد. لطفاً با پشتیبانی تماس بگیرید.');
        }

        $referenceable->refresh();

        if ($didProcess) {
            match (true) {
                $referenceable instanceof OnlineVisit => $this->notifyOnlineVisit($referenceable->load(['user', 'mama']), $sms),
                $referenceable instanceof DoulaSubscription => $this->notifyDoula($referenceable->load(['user', 'mama']), $sms),
                $referenceable instanceof MonthlySubscription => $this->notifyMonthly($referenceable->load(['user', 'mama']), $sms),
            };
        }

        return $this->redirectToResult($referenceable, true);
    }

    private function processOnlineVisit(UserPay $userPay, array $verify): bool
    {
        return DB::transaction(function () use ($userPay, $verify) {
            $lockedPay = UserPay::query()->whereKey($userPay->id)->lockForUpdate()->first();

            if (! $lockedPay || $lockedPay->is_paid) {
                return false;
            }

            $visit = OnlineVisit::query()
                ->whereKey($lockedPay->referenceable_id)
                ->lockForUpdate()
                ->first();

            if (! $visit) {
                throw new \RuntimeException('Online visit not found for user pay '.$lockedPay->id);
            }

            $this->markPayAsPaid($lockedPay, $verify);

            $visit->update(['status' => SubscriptionStatus::Active]);

            if (! $visit->ticket_id) {
                $ticket = $this->createTicket($visit);
                $visit->update(['ticket_id' => $ticket->id]);
            }

            if ((int) $visit->site_share > 0) {
                PlatformRevenue::create([
                    'amount' => (int) $visit->site_share,
                    'direction' => PlatformRevenueDirection::Credit,
                    'type' => PlatformRevenueType::OnlineVisit,
                    'description' => 'سهم سایت از ویزیت آنلاین با کد پیگیری '.$visit->track_number,
                    'referenceable_type' => OnlineVisit::class,
                    'referenceable_id' => $visit->id,
                ]);
            }

            $this->creditMamaWallet($visit);

            return true;
        });
    }

    private function processDoula(UserPay $userPay, array $verify, DoulaFundsService $doulaFunds): bool
    {
        return DB::transaction(function () use ($userPay, $verify, $doulaFunds) {
            $lockedPay = UserPay::query()->whereKey($userPay->id)->lockForUpdate()->first();

            if (! $lockedPay || $lockedPay->is_paid) {
                return false;
            }

            $subscription = DoulaSubscription::query()
                ->whereKey($lockedPay->referenceable_id)
                ->lockForUpdate()
                ->first();

            if (! $subscription) {
                throw new \RuntimeException('Doula subscription not found for user pay '.$lockedPay->id);
            }

            $this->markPayAsPaid($lockedPay, $verify);

            $subscription->update(['status' => DoulaSubscriptionStatus::MamaWaiting]);

            // سهم ماما در موجودی بلوکه کیف پول قرار می‌گیرد تا پس از تایید آزاد شود.
            $doulaFunds->blockForSubscription($subscription);

            if ((int) $subscription->site_share > 0) {
                PlatformRevenue::create([
                    'amount' => (int) $subscription->site_share,
                    'direction' => PlatformRevenueDirection::Credit,
                    'type' => PlatformRevenueType::DoulaSubscription,
                    'description' => 'سهم سایت از ماما همراه زایمان با کد پیگیری '.$subscription->track_number,
                    'referenceable_type' => DoulaSubscription::class,
                    'referenceable_id' => $subscription->id,
                ]);
            }

            return true;
        });
    }

    private function processMonthly(
        UserPay $userPay,
        array $verify,
        MonthlyFundsService $monthlyFunds,
        MonthlySubscriptionService $monthlyService,
    ): bool {
        return DB::transaction(function () use ($userPay, $verify, $monthlyFunds, $monthlyService) {
            $lockedPay = UserPay::query()->whereKey($userPay->id)->lockForUpdate()->first();

            if (! $lockedPay || $lockedPay->is_paid) {
                return false;
            }

            $subscription = MonthlySubscription::query()
                ->whereKey($lockedPay->referenceable_id)
                ->lockForUpdate()
                ->first();

            if (! $subscription) {
                throw new \RuntimeException('Monthly subscription not found for user pay '.$lockedPay->id);
            }

            $this->markPayAsPaid($lockedPay, $verify);

            if ($subscription->status === SubscriptionStatus::Active) {
                return false;
            }

            $subscription->update(['status' => SubscriptionStatus::Active]);

            $monthlyService->activate($subscription);

            // سهم ماما در موجودی بلوکه قرار می‌گیرد و با تایید هر تماس آزاد می‌شود.
            $monthlyFunds->blockForSubscription($subscription);

            if ((int) $subscription->site_share > 0) {
                PlatformRevenue::create([
                    'amount' => (int) $subscription->site_share,
                    'direction' => PlatformRevenueDirection::Credit,
                    'type' => PlatformRevenueType::MonthlySubscription,
                    'description' => 'سهم سایت از اشتراک ماهانه با کد پیگیری '.$subscription->track_number,
                    'referenceable_type' => MonthlySubscription::class,
                    'referenceable_id' => $subscription->id,
                ]);
            }

            return true;
        });
    }

    private function notifyMonthly(MonthlySubscription $subscription, SmsService $sms): void
    {
        $buyer = $subscription->user;
        $mama = $subscription->mama;

        if ($buyer?->mobile) {
            $sms->sendTemplate($buyer->mobile, config('sms.templates.monthly_purchase'), [
                'NAME' => trim(($buyer->first_name ?? '').' '.($buyer->last_name ?? '')) ?: 'کاربر',
                'TRACK' => $subscription->track_number,
                'AMOUNT' => number_format((int) $subscription->pay_amount),
            ]);
        }

        if ($mama?->mobile) {
            $sms->sendTemplate($mama->mobile, config('sms.templates.monthly_mama'), [
                'NAME' => trim(($mama->first_name ?? '').' '.($mama->last_name ?? '')) ?: 'ماما',
                'TRACK' => $subscription->track_number,
                'AMOUNT' => number_format((int) $subscription->mama_share),
            ]);
        }

        $admins = User::query()
            ->whereHas('roles', fn ($query) => $query->whereIn('name', ['super-admin', 'manage-monthly-subscription']))
            ->whereNotNull('mobile')
            ->get(['id', 'first_name', 'last_name', 'mobile']);

        foreach ($admins as $admin) {
            $sms->sendTemplate($admin->mobile, config('sms.templates.monthly_admin'), [
                'NAME' => trim(($admin->first_name ?? '').' '.($admin->last_name ?? '')) ?: 'مدیر',
                'TRACK' => $subscription->track_number,
                'AMOUNT' => number_format((int) $subscription->pay_amount),
            ]);
        }
    }

    private function markPayAsPaid(UserPay $userPay, array $verify): void
    {
        $userPay->update([
            'is_paid' => true,
            'paid_at' => ! empty($verify['paidAt']) ? Carbon::parse($verify['paidAt']) : now(),
            'bank_ref_number' => isset($verify['refNumber']) ? (string) $verify['refNumber'] : null,
            'gateway_payload' => $verify,
        ]);
    }

    private function createTicket(OnlineVisit $visit): Ticket
    {
        $mamaName = trim(($visit->mama?->first_name ?? '').' '.($visit->mama?->last_name ?? '')) ?: 'ماما';

        $ticket = Ticket::create([
            'user_id' => $visit->user_id,
            'mama_id' => $visit->mama_id,
            'track_number' => $this->uniqueTicketTrackNumber(),
            'title' => 'ویزیت آنلاین - '.$mamaName,
            'message' => 'این تیکت پس از پرداخت موفق ویزیت آنلاین با کد پیگیری '.$visit->track_number.' ایجاد شده است.',
            'status' => 'open',
        ]);

        $ticket->messages()->create([
            'user_id' => $visit->user_id,
            'message' => 'سلام، درخواست ویزیت آنلاین من با کد پیگیری '.$visit->track_number.' ثبت شد.',
        ]);

        return $ticket;
    }

    private function creditMamaWallet(OnlineVisit $visit): void
    {
        if ((int) $visit->mama_share <= 0) {
            return;
        }

        $wallet = Wallet::query()->firstOrCreate(['user_id' => $visit->mama_id]);
        $wallet = Wallet::query()->whereKey($wallet->id)->lockForUpdate()->firstOrFail();

        $wallet->deposit((int) $visit->mama_share);
        $wallet->refresh();

        Transaction::create([
            'wallet_id' => $wallet->id,
            'track_number' => $this->uniqueTransactionTrackNumber(),
            'amount' => (int) $visit->mama_share,
            'direction' => TransactionDirection::Credit,
            'type' => TransactionType::Deposit,
            'total_balance_after' => $wallet->total_balance,
            'available_balance_after' => $wallet->available_balance,
            'blocked_balance_after' => $wallet->blocked_balance,
            'description' => 'واریز سهم ماما از ویزیت آنلاین با کد پیگیری '.$visit->track_number,
            'referenceable_type' => OnlineVisit::class,
            'referenceable_id' => $visit->id,
        ]);
    }

    private function notifyOnlineVisit(OnlineVisit $visit, SmsService $sms): void
    {
        $buyer = $visit->user;
        $mama = $visit->mama;

        if ($buyer?->mobile) {
            $sms->sendTemplate($buyer->mobile, config('sms.templates.online_visit_purchase'), [
                'NAME' => trim(($buyer->first_name ?? '').' '.($buyer->last_name ?? '')) ?: 'کاربر',
                'TRACK' => $visit->track_number,
                'AMOUNT' => number_format((int) $visit->pay_amount),
            ]);
        }

        if ($mama?->mobile) {
            $sms->sendTemplate($mama->mobile, config('sms.templates.online_visit_mama'), [
                'NAME' => trim(($mama->first_name ?? '').' '.($mama->last_name ?? '')) ?: 'ماما',
                'TRACK' => $visit->track_number,
                'AMOUNT' => number_format((int) $visit->mama_share),
            ]);
        }

        $admins = User::query()
            ->whereHas('roles', fn ($query) => $query->whereIn('name', ['super-admin', 'manage-online-visit']))
            ->whereNotNull('mobile')
            ->get(['id', 'first_name', 'last_name', 'mobile']);

        foreach ($admins as $admin) {
            $sms->sendTemplate($admin->mobile, config('sms.templates.online_visit_admin'), [
                'NAME' => trim(($admin->first_name ?? '').' '.($admin->last_name ?? '')) ?: 'مدیر',
                'TRACK' => $visit->track_number,
                'AMOUNT' => number_format((int) $visit->pay_amount),
            ]);
        }
    }

    private function notifyDoula(DoulaSubscription $subscription, SmsService $sms): void
    {
        $buyer = $subscription->user;
        $mama = $subscription->mama;

        if ($buyer?->mobile) {
            $sms->sendTemplate($buyer->mobile, config('sms.templates.doula_purchase'), [
                'NAME' => trim(($buyer->first_name ?? '').' '.($buyer->last_name ?? '')) ?: 'کاربر',
                'TRACK' => $subscription->track_number,
                'AMOUNT' => number_format((int) $subscription->pay_amount),
            ]);
        }

        if ($mama?->mobile) {
            $sms->sendTemplate($mama->mobile, config('sms.templates.doula_mama'), [
                'NAME' => trim(($mama->first_name ?? '').' '.($mama->last_name ?? '')) ?: 'ماما',
                'TRACK' => $subscription->track_number,
                'AMOUNT' => number_format((int) $subscription->mama_share),
            ]);
        }

        $admins = User::query()
            ->whereHas('roles', fn ($query) => $query->whereIn('name', ['super-admin', 'manage-doula-subscription']))
            ->whereNotNull('mobile')
            ->get(['id', 'first_name', 'last_name', 'mobile']);

        foreach ($admins as $admin) {
            $sms->sendTemplate($admin->mobile, config('sms.templates.doula_admin'), [
                'NAME' => trim(($admin->first_name ?? '').' '.($admin->last_name ?? '')) ?: 'مدیر',
                'TRACK' => $subscription->track_number,
                'AMOUNT' => number_format((int) $subscription->pay_amount),
            ]);
        }
    }

    private function redirectToResult(Model $referenceable, bool $success)
    {
        if ($success) {
            return match (true) {
                $referenceable instanceof OnlineVisit => redirect()->route('front.online-visits.payment.success', $referenceable),
                $referenceable instanceof DoulaSubscription => redirect()->route('front.doula-mamas.payment.success', $referenceable),
                $referenceable instanceof MonthlySubscription => redirect()->route('front.monthly-mamas.payment.success', $referenceable),
            };
        }

        return redirect()->route('front.payments.failed', ['track' => $referenceable->track_number]);
    }

    private function uniqueTicketTrackNumber(): string
    {
        do {
            $trackNumber = strtoupper(Str::random(10));
        } while (Ticket::query()->where('track_number', $trackNumber)->exists());

        return $trackNumber;
    }

    private function uniqueTransactionTrackNumber(): string
    {
        do {
            $trackNumber = strtoupper(Str::random(10));
        } while (Transaction::query()->where('track_number', $trackNumber)->exists());

        return $trackNumber;
    }
}
