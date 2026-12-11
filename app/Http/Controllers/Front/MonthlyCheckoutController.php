<?php

namespace App\Http\Controllers\Front;

use App\Enums\MamaFiled;
use App\Enums\Status;
use App\Enums\SubscriptionStatus;
use App\Http\Controllers\Controller;
use App\Models\MamaType;
use App\Models\MonthlySubscription;
use App\Models\Plan;
use App\Services\Payment\MonthlySubscriptionPaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class MonthlyCheckoutController extends Controller
{
    public function checkout(Request $request, MamaType $mamaType, MonthlySubscriptionPaymentService $payment)
    {
        $user = $request->user();

        abort_unless(
            $mamaType->type === MamaFiled::MonthlySubscription
                && $mamaType->status === Status::Active
                && $mamaType->user?->hasRole('mama'),
            404
        );

        $validated = $request->validate([
            'plan_id' => ['required', 'integer'],
        ], [
            'plan_id.required' => 'پلن اشتراک را انتخاب کنید.',
        ]);

        $plan = Plan::query()
            ->where('type', MamaFiled::MonthlySubscription)
            ->where('is_active', true)
            ->find($validated['plan_id']);

        if (! $plan) {
            return back()->with('error', 'پلن انتخاب‌شده معتبر نیست.');
        }

        return $this->createAndPay($request, $user, $mamaType, $plan, $payment);
    }

    public function checkoutFromCart(Request $request, MonthlySubscriptionPaymentService $payment)
    {
        $user = $request->user();
        $cart = $request->session()->get('cart.monthly');

        if (! is_array($cart) || empty($cart['mama_type_id'])) {
            return redirect()->route('front.cart.index')->with('error', 'سبد خرید شما خالی است.');
        }

        $mamaType = MamaType::query()->with('user')->find($cart['mama_type_id']);

        if (! $mamaType
            || $mamaType->type !== MamaFiled::MonthlySubscription
            || $mamaType->status !== Status::Active
            || ! $mamaType->user?->hasRole('mama')) {
            $request->session()->forget('cart.monthly');

            return redirect()
                ->route('front.monthly-mamas.index')
                ->with('error', 'این ماما در حال حاضر برای اشتراک ماهانه فعال نیست.');
        }

        $plan = Plan::query()
            ->where('type', MamaFiled::MonthlySubscription)
            ->where('is_active', true)
            ->find($cart['plan_id'] ?? null);

        if (! $plan) {
            $request->session()->forget('cart.monthly');

            return redirect()->route('front.cart.index')->with('error', 'پلن انتخاب‌شده معتبر نیست.');
        }

        return $this->createAndPay($request, $user, $mamaType, $plan, $payment, true);
    }

    private function createAndPay(
        Request $request,
        $user,
        MamaType $mamaType,
        Plan $plan,
        MonthlySubscriptionPaymentService $payment,
        bool $fromCart = false,
    ) {
        $totalPrice = (int) $plan->price;
        $discount = min((int) $plan->discount_amount, $totalPrice);
        $payAmount = max(0, $totalPrice - $discount);

        // تخفیف از سهم سایت کم می‌شود و سهم ماما دست‌نخورده می‌ماند.
        $mamaShare = (int) $plan->mama_share;
        $siteShare = max(0, $totalPrice - $mamaShare - $discount);

        if ($payAmount <= 0) {
            return $fromCart
                ? redirect()->route('front.cart.index')->with('error', 'مبلغ قابل پرداخت برای این پلن نامعتبر است.')
                : back()->with('error', 'مبلغ قابل پرداخت برای این پلن نامعتبر است.');
        }

        try {
            $subscription = DB::transaction(function () use ($user, $mamaType, $plan, $totalPrice, $discount, $payAmount, $mamaShare, $siteShare) {
                return MonthlySubscription::create([
                    'user_id' => $user->id,
                    'mama_id' => $mamaType->user_id,
                    'plan_id' => $plan->id,
                    'track_number' => $this->uniqueTrackNumber(),
                    'status' => SubscriptionStatus::PayWaiting,
                    'total_price' => $totalPrice,
                    'discount_amount' => $discount,
                    'pay_amount' => $payAmount,
                    'mama_share' => $mamaShare,
                    'site_share' => $siteShare,
                    'month_period' => (int) $plan->month_period,
                ]);
            });
        } catch (\Throwable $exception) {
            report($exception);

            return $fromCart
                ? redirect()->route('front.cart.index')->with('error', 'ثبت سفارش انجام نشد. لطفاً دوباره تلاش کنید.')
                : back()->with('error', 'ثبت سفارش انجام نشد. لطفاً دوباره تلاش کنید.');
        }

        $result = $payment->start($subscription, $user);

        if (! $result['ok']) {
            $subscription->delete();

            return $fromCart
                ? redirect()->route('front.cart.index')->with('error', $result['message'])
                : back()->with('error', $result['message']);
        }

        if ($fromCart) {
            $request->session()->forget('cart.monthly');
        }

        return redirect()->away($result['url']);
    }

    public function success(Request $request, MonthlySubscription $monthlySubscription)
    {
        abort_unless(
            $request->user()->hasRole('super-admin')
                || (int) $monthlySubscription->user_id === (int) $request->user()->id,
            404
        );

        if ($monthlySubscription->status !== SubscriptionStatus::Active) {
            return redirect()
                ->route('front.monthly-mamas.index')
                ->with('error', 'این تراکنش هنوز تایید نشده است.');
        }

        $monthlySubscription->load(['mama', 'plan', 'ticket', 'successfulUserPay']);

        return view('front.payments.monthly-success', compact('monthlySubscription'));
    }

    private function uniqueTrackNumber(): string
    {
        do {
            $trackNumber = strtoupper(Str::random(10));
        } while (MonthlySubscription::query()->where('track_number', $trackNumber)->exists());

        return $trackNumber;
    }
}
