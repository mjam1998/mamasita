<?php

namespace App\Http\Controllers\Front;

use App\Enums\DoulaSubscriptionStatus;
use App\Enums\MamaFiled;
use App\Enums\Status;
use App\Http\Controllers\Controller;
use App\Models\DoulaSubscription;
use App\Models\MamaType;
use App\Models\Plan;
use App\Services\Payment\DoulaPaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Morilog\Jalali\Jalalian;

class DoulaCheckoutController extends Controller
{
    public function checkout(Request $request, MamaType $mamaType, DoulaPaymentService $payment)
    {
        $user = $request->user();

        abort_unless(
            $mamaType->type === MamaFiled::DoulaSubscription
                && $mamaType->status === Status::Active
                && $mamaType->user?->hasRole('mama'),
            404
        );

        $mamaType->load('user.mamaInformation');
        $mamaInfo = $mamaType->user?->mamaInformation;

        if (! $mamaInfo || ! $mamaInfo->province_id || ! $mamaInfo->city_id) {
            return back()->with('error', 'استان و شهر این ماما ثبت نشده است و امکان خرید وجود ندارد.');
        }

        $plan = Plan::query()
            ->where('type', MamaFiled::DoulaSubscription)
            ->where('is_active', true)
            ->first();

        if (! $plan) {
            return back()->with('error', 'قیمت ماما همراه زایمان هنوز تعیین نشده است.');
        }

        $validated = $request->validate([
            'address' => ['required', 'string', 'max:2000'],
            'doula_date' => ['required', 'string', 'max:20'],
            'user_description' => ['nullable', 'string', 'max:255'],
        ], [
            'address.required' => 'وارد کردن آدرس الزامی است.',
            'address.max' => 'آدرس نمی‌تواند بیشتر از ۲۰۰۰ کاراکتر باشد.',
            'doula_date.required' => 'تاریخ مورد نظر برای زایمان را وارد کنید.',
        ]);

        $doulaDate = $this->parseJalaliDate($validated['doula_date']);

        if (! $doulaDate) {
            return back()->withInput()->with('error', 'فرمت تاریخ نامعتبر است. نمونه: ۱۴۰۳/۰۵/۲۰');
        }

        if ($doulaDate->lt(now()->startOfDay())) {
            return back()->withInput()->with('error', 'تاریخ زایمان نمی‌تواند در گذشته باشد.');
        }

        $price = $mamaType->doulaPrice($plan);
        $basePrice = (int) $price['base'];
        $discount = (int) $price['discount'];
        $payAmount = (int) $price['final'];

        if ($basePrice <= 0 || $payAmount <= 0) {
            return back()->with('error', 'مبلغ قابل پرداخت برای این ماما نامعتبر است.');
        }

        $rawSiteShare = (int) $mamaInfo->doulaSiteShare($plan);
        $mamaShare = max(0, $basePrice - $rawSiteShare);
        $siteShare = max(0, $rawSiteShare - $discount);

        try {
            $subscription = DB::transaction(function () use ($user, $mamaType, $mamaInfo, $plan, $basePrice, $discount, $payAmount, $mamaShare, $siteShare, $doulaDate, $validated) {
                return DoulaSubscription::create([
                    'user_id' => $user->id,
                    'mama_id' => $mamaType->user_id,
                    'plan_id' => $plan->id,
                    'province_id' => $mamaInfo->province_id,
                    'city_id' => $mamaInfo->city_id,
                    'track_number' => $this->uniqueTrackNumber(),
                    'status' => DoulaSubscriptionStatus::PayWaiting,
                    'total_price' => $basePrice,
                    'discount_amount' => $discount,
                    'pay_amount' => $payAmount,
                    'mama_share' => $mamaShare,
                    'site_share' => $siteShare,
                    'mom_mobile_necessary' => (string) ($user->mobile ?? ''),
                    'user_description' => $validated['user_description'] ?? null,
                    'address' => $validated['address'],
                    'doula_date' => $doulaDate,
                ]);
            });
        } catch (\Throwable $exception) {
            report($exception);

            return back()->withInput()->with('error', 'ثبت سفارش انجام نشد. لطفاً دوباره تلاش کنید.');
        }

        $result = $payment->start($subscription, $user);

        if (! $result['ok']) {
            $subscription->delete();

            return back()->withInput()->with('error', $result['message']);
        }

        return redirect()->away($result['url']);
    }

    public function success(Request $request, DoulaSubscription $doulaSubscription)
    {
        abort_unless(
            $request->user()->hasRole('super-admin')
                || (int) $doulaSubscription->user_id === (int) $request->user()->id,
            404
        );

        if ($doulaSubscription->status === DoulaSubscriptionStatus::PayWaiting) {
            return redirect()
                ->route('front.doula-mamas.index')
                ->with('error', 'این تراکنش هنوز تایید نشده است.');
        }

        $doulaSubscription->load(['mama', 'plan', 'province', 'city', 'successfulUserPay']);

        return view('front.payments.doula-success', compact('doulaSubscription'));
    }

    private function parseJalaliDate(string $value): ?Carbon
    {
        $normalized = strtr(trim($value), [
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        ]);

        // هر جداکننده‌ای (اسلش، خط تیره، نقطه، فاصله یا کاراکتر نامرئی) پذیرفته می‌شود.
        if (! preg_match('/^(\d{4})\D+(\d{1,2})\D+(\d{1,2})\D*$/u', $normalized, $matches)) {
            Log::warning('Doula checkout: invalid doula_date format', ['raw' => $value]);

            return null;
        }

        $year = (int) $matches[1];
        $month = (int) $matches[2];
        $day = (int) $matches[3];

        if ($year < 1200 || $year > 1600 || $month < 1 || $month > 12 || $day < 1 || $day > 31) {
            return null;
        }

        try {
            $jalalian = new Jalalian($year, $month, $day);

            // round-trip check: اگر تاریخ نامعتبر بود (مثل 31 اسفند در سال غیرکبیسه)،
            // Jalalian ممکن است roll-over کند یا exception بدهد.
            // با format مقایسه میکنیم تا مطمئن شویم همان تاریخ است.
            if ((int) $jalalian->getYear() !== $year
                || (int) $jalalian->getMonth() !== $month
                || (int) $jalalian->getDay() !== $day) {
                return null;
            }

            return Carbon::instance($jalalian->toCarbon())->startOfDay();
        } catch (\Throwable) {
            return null;
        }
    }

    private function uniqueTrackNumber(): string
    {
        do {
            $trackNumber = strtoupper(Str::random(10));
        } while (DoulaSubscription::query()->where('track_number', $trackNumber)->exists());

        return $trackNumber;
    }
}
