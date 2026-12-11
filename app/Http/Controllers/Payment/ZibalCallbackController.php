<?php

namespace App\Http\Controllers\Payment;

use App\Enums\PlatformRevenueDirection;
use App\Enums\PlatformRevenueType;
use App\Enums\SubscriptionStatus;
use App\Enums\TransactionDirection;
use App\Enums\TransactionType;
use App\Http\Controllers\Controller;
use App\Models\OnlineVisit;
use App\Models\PlatformRevenue;
use App\Models\Ticket;
use App\Models\Transaction;
use App\Models\User;
use App\Models\UserPay;
use App\Models\Wallet;
use App\Services\Payment\ZibalPaymentService;
use App\Services\SmsService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ZibalCallbackController extends Controller
{
    public function handle(Request $request, ZibalPaymentService $zibal, SmsService $sms)
    {
        $trackId = trim((string) $request->query('trackId', ''));

        if ($trackId === '') {
            return redirect()->route('home')->with('error', 'اطلاعات بازگشتی درگاه نامعتبر است.');
        }

        $userPay = UserPay::query()
            ->where('authority', $trackId)
            ->where('referenceable_type', OnlineVisit::class)
            ->first();

        if (! $userPay) {
            Log::warning('Zibal callback: user pay not found', ['trackId' => $trackId]);

            return redirect()->route('home')->with('error', 'تراکنش موردنظر یافت نشد.');
        }

        /** @var OnlineVisit|null $visit */
        $visit = $userPay->referenceable;

        if ($userPay->is_paid) {
            return $this->redirectToResult($visit, true);
        }

        $verify = $zibal->verify((int) $trackId);

        if (! $zibal->verifySucceeded($verify)) {
            $userPay->update(['gateway_payload' => $verify]);

            Log::info('Zibal verify unsuccessful', ['trackId' => $trackId, 'verify' => $verify]);

            return $this->redirectToResult($visit, false);
        }

        if ((int) ($verify['amount'] ?? 0) !== (int) $userPay->amount * 10) {
            Log::error('Zibal amount mismatch', [
                'trackId' => $trackId,
                'expected' => (int) $userPay->amount * 10,
                'received' => $verify['amount'] ?? null,
            ]);

            return $this->redirectToResult($visit, false);
        }

        try {
            $didProcess = DB::transaction(function () use ($userPay, $verify) {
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

                $lockedPay->update([
                    'is_paid' => true,
                    'paid_at' => ! empty($verify['paidAt']) ? Carbon::parse($verify['paidAt']) : now(),
                    'bank_ref_number' => isset($verify['refNumber']) ? (string) $verify['refNumber'] : null,
                    'gateway_payload' => $verify,
                ]);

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
        } catch (\Throwable $exception) {
            report($exception);

            return redirect()
                ->route('home')
                ->with('error', 'پرداخت دریافت شد اما پردازش سفارش با خطا مواجه شد. لطفاً با پشتیبانی تماس بگیرید.');
        }

        $visit?->refresh();

        if ($didProcess && $visit) {
            $visit->load(['user', 'mama']);
            $this->sendNotifications($visit, $sms);
        }

        return $this->redirectToResult($visit, true);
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

    private function sendNotifications(OnlineVisit $visit, SmsService $sms): void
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

    private function redirectToResult(?OnlineVisit $visit, bool $success)
    {
        if ($success && $visit) {
            return redirect()->route('front.online-visits.payment.success', $visit);
        }

        return redirect()->route('front.payments.failed', ['track' => $visit?->track_number]);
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
