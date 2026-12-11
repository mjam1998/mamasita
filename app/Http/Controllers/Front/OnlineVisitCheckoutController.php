<?php

namespace App\Http\Controllers\Front;

use App\Enums\MamaFiled;
use App\Enums\Status;
use App\Enums\SubscriptionStatus;
use App\Http\Controllers\Controller;
use App\Models\MamaType;
use App\Models\OnlineVisit;
use App\Models\Plan;
use App\Services\Payment\OnlineVisitPaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OnlineVisitCheckoutController extends Controller
{
    public function checkout(Request $request, OnlineVisitPaymentService $payment)
    {
        $user = $request->user();
        $mamaTypeId = (int) $request->session()->get('cart.online_visit');

        if (! $mamaTypeId) {
            return redirect()->route('front.cart.index')->with('error', 'سبد خرید شما خالی است.');
        }

        $mamaType = MamaType::query()->with('user')->find($mamaTypeId);

        if (! $mamaType
            || $mamaType->type !== MamaFiled::OnlineVisit
            || $mamaType->status !== Status::Active
            || ! $mamaType->user?->hasRole('mama')) {
            $request->session()->forget('cart.online_visit');

            return redirect()
                ->route('front.online-visits.index')
                ->with('error', 'این ماما در حال حاضر برای ویزیت آنلاین فعال نیست.');
        }

        $plan = Plan::query()
            ->where('type', MamaFiled::OnlineVisit)
            ->where('is_active', true)
            ->first();

        if (! $plan) {
            return redirect()
                ->route('front.online-visits.show', $mamaType)
                ->with('error', 'قیمت ویزیت آنلاین هنوز تعیین نشده است.');
        }

        $totalPrice = (int) $plan->price;
        $discount = min((int) $plan->discount_amount, $totalPrice);
        $payAmount = max(0, $totalPrice - $discount);

        // تخفیف از سهم سایت کم می‌شود و سهم ماما دست‌نخورده می‌ماند.
        $mamaShare = (int) $plan->mama_share;
        $siteShare = max(0, $totalPrice - $mamaShare - $discount);

        if ($payAmount <= 0) {
            return redirect()
                ->route('front.cart.index')
                ->with('error', 'مبلغ قابل پرداخت برای این ویزیت نامعتبر است.');
        }

        try {
            $visit = DB::transaction(function () use ($user, $mamaType, $plan, $totalPrice, $discount, $payAmount, $mamaShare, $siteShare) {
                return OnlineVisit::create([
                    'user_id' => $user->id,
                    'mama_id' => $mamaType->user_id,
                    'plan_id' => $plan->id,
                    'track_number' => $this->uniqueTrackNumber(OnlineVisit::class),
                    'status' => SubscriptionStatus::PayWaiting,
                    'total_price' => $totalPrice,
                    'discount_amount' => $discount,
                    'pay_amount' => $payAmount,
                    'mama_share' => $mamaShare,
                    'site_share' => $siteShare,
                ]);
            });
        } catch (\Throwable $exception) {
            report($exception);

            return redirect()
                ->route('front.cart.index')
                ->with('error', 'ثبت سفارش انجام نشد. لطفاً دوباره تلاش کنید.');
        }

        $result = $payment->start($visit, $user);

        if (! $result['ok']) {
            $visit->delete();

            return redirect()
                ->route('front.cart.index')
                ->with('error', $result['message']);
        }

        $request->session()->forget('cart.online_visit');

        return redirect()->away($result['url']);
    }

    public function success(Request $request, OnlineVisit $onlineVisit)
    {
        abort_unless(
            $request->user()->hasRole('super-admin')
                || (int) $onlineVisit->user_id === (int) $request->user()->id,
            404
        );

        if ($onlineVisit->status !== SubscriptionStatus::Active) {
            return redirect()
                ->route('front.online-visits.index')
                ->with('error', 'این تراکنش هنوز تایید نشده است.');
        }

        $onlineVisit->load(['mama', 'plan', 'ticket', 'successfulUserPay']);

        return view('front.payments.success', compact('onlineVisit'));
    }

    private function uniqueTrackNumber(string $modelClass): string
    {
        do {
            $trackNumber = strtoupper(Str::random(10));
        } while ($modelClass::query()->where('track_number', $trackNumber)->exists());

        return $trackNumber;
    }
}
