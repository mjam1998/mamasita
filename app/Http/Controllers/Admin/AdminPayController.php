<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AdminPayStatus;
use App\Enums\AdminPayType;
use App\Enums\CallStatus;
use App\Enums\CourseOrderStatus;
use App\Enums\DoulaSubscriptionStatus;
use App\Enums\PlatformRevenueDirection;
use App\Enums\PlatformRevenueType;
use App\Enums\SubscriptionStatus;
use App\Enums\TransactionDirection;
use App\Enums\TransactionType;
use App\Http\Controllers\Controller;
use App\Models\AdminPay;
use App\Models\CourseOrder;
use App\Models\DoulaSubscription;
use App\Models\MonthlySubscription;
use App\Models\OnlineVisit;
use App\Models\PlatformRevenue;
use App\Models\Ticket;
use App\Models\Transaction;
use App\Models\User;
use App\Models\UserPay;
use App\Models\Wallet;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Morilog\Jalali\Jalalian;

class AdminPayController extends Controller
{
    public function index()
    {
        return view('admin.pay.index');
    }

    public function create()
    {
        return view('admin.pay.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'type' => 'required|in:1,2',
            'user_id' => 'required|exists:users,id',
            'user_pay_id' => 'required_if:type,2|nullable|exists:user_pays,id',
            'amount' => 'required|integer|min:1000|max:999999999999999',
            'bank_name' => 'required|string|max:100',
            'iban_number' => 'required|string|max:24',
            'card_number' => 'required|string|max:16',
            'paid_at' => 'required|date',
        ], [
            'user_id.required' => 'انتخاب کاربر/ماما الزامی است.',
            'user_pay_id.required_if' => 'در حالت بازگشت وجه، انتخاب تراکنش کاربر الزامی است.',
            'paid_at.required' => 'ثبت تاریخ پرداخت الزامی است.',
        ]);

        if ((int) $validated['type'] === AdminPayType::MamaShare->value
            && ! User::role('mama')->whereKey($validated['user_id'])->exists()) {
            return back()->withInput()->with('error', 'تسویه سهم فقط برای حساب ماما قابل ثبت است.');
        }

        try {
            DB::transaction(function () use ($validated) {
                $trackNumber = strtoupper(Str::random(6));

                // 1. ثبت رکورد پرداخت ادمین (وضعیت پیش‌فرض پرداخت‌شده: status = 1)
                $adminPay = AdminPay::create([
                    'user_id' => $validated['user_id'],
                    'user_pay_id' => $validated['type'] == AdminPayType::Refund->value ? $validated['user_pay_id'] : null,
                    'track_number' => $trackNumber,
                    'amount' => $validated['amount'],
                    'type' => $validated['type'],
                    'status' => AdminPayStatus::Paid, // پرداخت شده
                    'bank_name' => $validated['bank_name'],
                    'iban_number' => $validated['iban_number'],
                    'card_number' => $validated['card_number'],
                    'paid_at' => Jalalian::fromFormat('Y/n/j', $validated['paid_at'])->toCarbon(),
                ]);

                // حالت اول: سهم ماما (کسر از کیف پول)
                if ($validated['type'] == AdminPayType::MamaShare->value) {
                    $wallet = Wallet::where('user_id', $validated['user_id'])->lockForUpdate()->firstOrFail();

                    if ($wallet->available_balance < $validated['amount']) {
                        throw new Exception('موجودی آزاد کیف پول ماما کمتر از مبلغ پرداختی است!');
                    }

                    // کسر از موجودی
                    $wallet->withdraw($validated['amount']);
                    $wallet->refresh();

                    // ثبت تراکنش کیف پول
                    Transaction::create([
                        'wallet_id' => $wallet->id,
                        'amount' => $validated['amount'],
                        'track_number' => strtoupper(Str::random(6)),
                        'direction' => TransactionDirection::Debit, // بدهکار / Debit
                        'type' => TransactionType::Withdraw, // برداشت / Withdraw
                        'total_balance_after' => $wallet->total_balance,
                        'available_balance_after' => $wallet->available_balance,
                        'blocked_balance_after' => $wallet->blocked_balance,
                        'referenceable_type' => AdminPay::class,
                        'referenceable_id' => $adminPay->id,
                        'description' => 'تسویه سهم ماما به شماره تراکنش: '.$adminPay->track_number,
                    ]);
                }

                // حالت دوم: بازگشت وجه (کسر از درآمد پلتفرم)
                if ($validated['type'] == AdminPayType::Refund->value) {

                    $userPay = UserPay::find($validated['user_pay_id']);

                    if (! $userPay->is_paid) {
                        throw new Exception('فقط پرداخت‌های موفق قابل بازگشت وجه هستند.');
                    }

                    if ($userPay->refunded_at !== null) {
                        throw new Exception('این تراکنش قبلاً به‌طور کامل عودت داده شده است.');
                    }

                    if ($validated['amount'] > $userPay->amount) {
                        throw new Exception('مبلغ پرداختی بازگشتی نمیتواند بیشتر از پرداختی کاربر باشد.');
                    }

                    $sumUserPay = AdminPay::query()->where('user_pay_id', $validated['user_pay_id'])
                        ->where('type', AdminPayType::Refund->value)
                        ->where('status', AdminPayStatus::Paid->value)
                        ->sum('amount');

                    if ($userPay->amount < $validated['amount'] + $sumUserPay) {
                        throw new Exception('برای این تراکنش کاربر قبلا تراکنش های بازگشتی ثبت شده و مبلغ وارد شده به همراه مبالغ پرداختی قبلی به کاربر بیشتر از پرداختی خود کاربر میباشد.');
                    }

                    $alreadyRefunded = (int) AdminPay::query()
                        ->where('user_pay_id', $userPay->id)
                        ->where('type', AdminPayType::Refund->value)
                        ->where('status', AdminPayStatus::Paid->value)
                        ->sum('amount');

                    $totalRefunded = $alreadyRefunded + (int) $validated['amount'];

                    if ($totalRefunded >= (int) $userPay->amount) {
                        $userPay->update(['refunded_at' => now()]);
                        $this->cancelReferencedService($userPay);
                    }

                    PlatformRevenue::create([
                        'type' => PlatformRevenueType::Refund, // بازگشت وجه / Refund
                        'direction' => PlatformRevenueDirection::Debit, // کسر / Debit
                        'amount' => $validated['amount'],
                        'description' => 'بازگشت وجه تراکنش کاربر با کد رهگیری: '.$adminPay->track_number,
                        'referenceable_type' => AdminPay::class,
                        'referenceable_id' => $adminPay->id,
                    ]);
                }
            });

            return redirect()->route('admin.pay.index')->with('success', 'پرداخت با موفقیت ثبت شد و اثرات مالی اعمال گردید.');

        } catch (Exception $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function show(AdminPay $adminPay)
    {
        $adminPay->load(['user', 'userPay']);

        return view('admin.pay.show', compact('adminPay'));
    }

    // ایجکس جستجوی ماماها به همراه موجودی آزاد کیف‌پول
    public function searchMamas(Request $request): JsonResponse
    {
        $q = trim($request->input('q', ''));

        if (mb_strlen($q) < 2) {
            return response()->json([]);
        }

        $mamas = User::role('mama')
            ->where(function ($query) use ($q) {
                $query->where('mobile', 'like', "%{$q}%")
                    ->orWhere('first_name', 'like', "%{$q}%")
                    ->orWhere('last_name', 'like', "%{$q}%")
                    ->orWhereRaw("CONCAT(first_name, ' ', last_name) LIKE ?", ["%{$q}%"]);
            })
            ->with('wallet')
            ->limit(15)
            ->get();

        $data = $mamas->map(function ($mama) {
            $fullName = trim("{$mama->first_name} {$mama->last_name}");
            $balance = $mama->wallet ? (int) $mama->wallet->available_balance : 0;

            return [
                'value' => (string) $mama->id,
                'label' => "{$fullName} ({$mama->mobile}) - موجودی آزاد: ".number_format($balance).' تومان',
                'customProperties' => [
                    'user_id' => $mama->id,
                    'balance' => $balance,
                ],
            ];
        });

        return response()->json($data);
    }

    public function searchUserPays(Request $request): JsonResponse
    {
        $q = trim($request->input('q', ''));

        if (mb_strlen($q) < 2) {
            return response()->json([]);
        }

        $pays = UserPay::where('track_number', 'like', "%{$q}%")
            ->where('is_paid', true)
            ->whereNull('refunded_at')
            ->with('user')
            ->limit(15)
            ->get();

        $data = $pays->map(function ($p) {
            $userName = trim(($p->user?->first_name ?? '').' '.($p->user?->last_name ?? '').' '.$p->user->mobile);

            return [
                'value' => (string) $p->id,
                'label' => "کد: {$p->track_number} | کاربر: {$userName} | مبلغ: ".number_format($p->amount).' تومان',
                'customProperties' => [
                    'user_id' => $p->user_id,
                    'amount' => $p->amount,
                ],
            ];
        });

        return response()->json($data);
    }

    public function editStatus(AdminPay $adminPay)
    {
        // پرداخت‌های تایید و پرداخت‌شده غیرقابل تغییر وضعیت هستند
        if ($adminPay->status !== AdminPayStatus::Waiting) {
            return redirect()->route('admin.pay.show', $adminPay)
                ->with('error', 'این پرداخت قبلاً تعیین وضعیت شده و وضعیت آن غیرقابل تغییر است.');
        }

        return view('admin.pay.edit-status', [
            'adminPay' => $adminPay,
            'statuses' => AdminPayStatus::cases(),
        ]);
    }

    public function updateStatus(Request $request, AdminPay $adminPay)
    {
        if ($adminPay->status !== AdminPayStatus::Waiting) {
            return back()->with('error', 'این پرداخت قبلاً تعیین وضعیت شده و وضعیت آن غیرقابل تغییر است.');
        }

        $validated = $request->validate([
            'status' => ['required', 'integer', 'in:'.implode(',', array_column(AdminPayStatus::cases(), 'value'))],
            'paid_at' => ['required_if:status,'.AdminPayStatus::Paid->value, 'nullable', 'string'],
        ], [
            'status.required' => 'انتخاب وضعیت الزامی است.',
            'paid_at.required_if' => 'در صورت انتخاب وضعیت پرداخت شده، وارد کردن تاریخ پرداخت الزامی است.',
        ]);

        $newStatus = AdminPayStatus::from((int) $validated['status']);

        try {
            DB::transaction(function () use ($adminPay, $newStatus, $validated) {
                // قفل کردن رکورد پرداختی جهت جلوگیری از ریس کاندیشن
                $adminPay = AdminPay::where('id', $adminPay->id)->lockForUpdate()->firstOrFail();

                if ($adminPay->status !== AdminPayStatus::Waiting) {
                    throw new Exception('این پرداخت قبلاً تعیین وضعیت شده و وضعیت آن غیرقابل تغییر است.');
                }

                // اگر تغییری در وضعیت ایجاد نشده، کاری انجام ندهد
                if ($adminPay->status === $newStatus) {
                    return;
                }

                $wallet = null;
                if ($adminPay->type === AdminPayType::MamaShare) {
                    $wallet = Wallet::query()
                        ->where('user_id', $adminPay->user_id)
                        ->lockForUpdate()
                        ->first();

                    if (! $wallet || $wallet->reservedForAdminPay($adminPay->id) !== (int) $adminPay->amount) {
                        throw new Exception('رزرو این درخواست با مبلغ آن هم‌خوانی ندارد؛ وضعیت پرداخت تغییر نکرد.');
                    }
                }

                // ==========================================
                // ۱. وضعیت تغییر به کنسل (برگشت وجه به کیف پول)
                // ==========================================
                if ($newStatus === AdminPayStatus::Canceled) {
                    if ($adminPay->type === AdminPayType::MamaShare) {
                        $wallet->unblockFunds((int) $adminPay->amount, (int) $adminPay->id);
                        $wallet->refresh();

                        // ثبت سند تراکنش واریزی / بازگشت وجه
                        Transaction::create([
                            'wallet_id' => $wallet->id,
                            'track_number' => $this->uniqueTransactionTrackNumber(),
                            'amount' => $adminPay->amount,
                            'direction' => TransactionDirection::Credit,
                            'type' => TransactionType::Unblock,
                            'total_balance_after' => $wallet->total_balance,
                            'available_balance_after' => $wallet->available_balance,
                            'blocked_balance_after' => $wallet->blocked_balance,
                            'referenceable_type' => AdminPay::class,
                            'referenceable_id' => $adminPay->id,
                            'description' => 'آزادسازی مبلغ درخواست تسویه لغوشده با کد پیگیری: '.$adminPay->track_number,
                        ]);
                    }

                    $adminPay->update([
                        'status' => AdminPayStatus::Canceled,
                        'paid_at' => null,
                    ]);
                }

                // ==========================================
                // ۲. وضعیت تغییر به پرداخت شده (نهایی کردن تسویه)
                // ==========================================
                elseif ($newStatus === AdminPayStatus::Paid) {

                    if ($adminPay->type === AdminPayType::MamaShare) {
                        $wallet->settleBlocked((int) $adminPay->amount, (int) $adminPay->id);
                        $wallet->refresh();
                        Transaction::create([
                            'wallet_id' => $wallet->id,
                            'track_number' => $this->uniqueTransactionTrackNumber(),
                            'amount' => $adminPay->amount,
                            'direction' => TransactionDirection::Debit,
                            'type' => TransactionType::Settle,
                            'total_balance_after' => $wallet->total_balance,
                            'available_balance_after' => $wallet->available_balance,
                            'blocked_balance_after' => $wallet->blocked_balance,
                            'referenceable_type' => AdminPay::class,
                            'referenceable_id' => $adminPay->id,
                            'description' => 'تسویه درخواست پرداخت با کد پیگیری '.$adminPay->track_number,
                        ]);
                    }

                    $adminPay->update([
                        'status' => AdminPayStatus::Paid,
                        'paid_at' => Jalalian::fromFormat('Y/n/j', $validated['paid_at'])->toCarbon(),
                    ]);
                }

            });

            return redirect()->route('admin.pay.index')->with('success', 'وضعیت پرداخت با موفقیت بروزرسانی شد.');

        } catch (Exception $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    /**
     * پس از عودت کامل وجه، سرویس خریداری‌شده لغو می‌شود، تیکت‌های مرتبط بسته
     * می‌شوند و در صورت امکان سهم ماما از کیف پول او برگشت داده می‌شود.
     */
    private function cancelReferencedService(UserPay $userPay): void
    {
        $reference = $userPay->referenceable;

        if (! $reference) {
            return;
        }

        if ($reference instanceof OnlineVisit) {
            $reference->status = SubscriptionStatus::Canceled;
            $reference->save();
            $this->closeTicket($reference->ticket_id);
            $this->reverseMamaAvailableShare($reference->mama_id, (int) $reference->mama_share, $reference);

            return;
        }

        if ($reference instanceof MonthlySubscription) {
            $this->reverseMonthlyBlockedFunds($reference);
            $reference->status = SubscriptionStatus::Canceled;
            $reference->save();
            $this->closeTicket($reference->ticket_id);

            return;
        }

        if ($reference instanceof DoulaSubscription) {
            $this->reverseDoulaFunds($reference);
            $reference->status = DoulaSubscriptionStatus::Canceled;
            $reference->save();

            return;
        }

        if ($reference instanceof CourseOrder) {
            $reference->status = CourseOrderStatus::Canceled;
            $reference->save();
        }
    }

    private function closeTicket(?int $ticketId): void
    {
        if (! $ticketId) {
            return;
        }

        $ticket = Ticket::query()->find($ticketId);

        if ($ticket && $ticket->status !== 'closed') {
            $ticket->close();
        }
    }

    private function reverseMonthlyBlockedFunds(MonthlySubscription $subscription): void
    {
        $mamaShare = (int) $subscription->mama_share;

        if ($mamaShare <= 0) {
            return;
        }

        $released = (int) $subscription->calls()
            ->where('status', CallStatus::Approved->value)
            ->sum('pay_amount');

        $remaining = $mamaShare - $released;

        if ($remaining <= 0) {
            return;
        }

        $wallet = Wallet::query()->where('user_id', $subscription->mama_id)->lockForUpdate()->first();

        if (! $wallet) {
            return;
        }

        try {
            $wallet->settleBlocked($remaining);
            $wallet->refresh();

            Transaction::create([
                'wallet_id' => $wallet->id,
                'track_number' => $this->uniqueTransactionTrackNumber(),
                'amount' => $remaining,
                'direction' => TransactionDirection::Debit,
                'type' => TransactionType::Settle,
                'total_balance_after' => $wallet->total_balance,
                'available_balance_after' => $wallet->available_balance,
                'blocked_balance_after' => $wallet->blocked_balance,
                'referenceable_type' => MonthlySubscription::class,
                'referenceable_id' => $subscription->id,
                'description' => 'برگشت سهم ماما از اشتراک ماهانه لغوشده با کد پیگیری '.$subscription->track_number,
            ]);
        } catch (\Throwable $exception) {
            Log::warning('Reverse monthly blocked funds failed', [
                'monthly_subscription_id' => $subscription->id,
                'message' => $exception->getMessage(),
            ]);
        }
    }

    private function reverseDoulaFunds(DoulaSubscription $subscription): void
    {
        $amount = (int) $subscription->mama_share;

        if ($amount <= 0) {
            return;
        }

        $wallet = Wallet::query()->where('user_id', $subscription->mama_id)->lockForUpdate()->first();

        if (! $wallet) {
            return;
        }

        try {
            if ($subscription->funds_released_at === null) {
                $wallet->settleBlocked($amount);
                $transactionType = TransactionType::Settle;
            } else {
                $wallet->withdraw($amount);
                $transactionType = TransactionType::Withdraw;
            }

            $wallet->refresh();

            Transaction::create([
                'wallet_id' => $wallet->id,
                'track_number' => $this->uniqueTransactionTrackNumber(),
                'amount' => $amount,
                'direction' => TransactionDirection::Debit,
                'type' => $transactionType,
                'total_balance_after' => $wallet->total_balance,
                'available_balance_after' => $wallet->available_balance,
                'blocked_balance_after' => $wallet->blocked_balance,
                'referenceable_type' => DoulaSubscription::class,
                'referenceable_id' => $subscription->id,
                'description' => 'برگشت سهم ماما از ماما همراه زایمان لغوشده با کد پیگیری '.$subscription->track_number,
            ]);
        } catch (\Throwable $exception) {
            Log::warning('Reverse doula funds failed', [
                'doula_subscription_id' => $subscription->id,
                'message' => $exception->getMessage(),
            ]);
        }
    }

    private function reverseMamaAvailableShare(?int $mamaId, int $amount, OnlineVisit $visit): void
    {
        if (! $mamaId || $amount <= 0) {
            return;
        }

        $wallet = Wallet::query()->where('user_id', $mamaId)->lockForUpdate()->first();

        if (! $wallet) {
            return;
        }

        try {
            $wallet->withdraw($amount);
            $wallet->refresh();

            Transaction::create([
                'wallet_id' => $wallet->id,
                'track_number' => $this->uniqueTransactionTrackNumber(),
                'amount' => $amount,
                'direction' => TransactionDirection::Debit,
                'type' => TransactionType::Withdraw,
                'total_balance_after' => $wallet->total_balance,
                'available_balance_after' => $wallet->available_balance,
                'blocked_balance_after' => $wallet->blocked_balance,
                'referenceable_type' => OnlineVisit::class,
                'referenceable_id' => $visit->id,
                'description' => 'برگشت سهم ماما از ویزیت آنلاین لغوشده با کد پیگیری '.$visit->track_number,
            ]);
        } catch (\Throwable $exception) {
            Log::warning('Reverse online visit mama share failed', [
                'online_visit_id' => $visit->id,
                'message' => $exception->getMessage(),
            ]);
        }
    }

    private function uniqueTransactionTrackNumber(): string
    {
        do {
            $trackNumber = strtoupper(Str::random(10));
        } while (Transaction::query()->where('track_number', $trackNumber)->exists());

        return $trackNumber;
    }
}
