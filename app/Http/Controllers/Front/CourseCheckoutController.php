<?php

namespace App\Http\Controllers\Front;

use App\Enums\CourseOrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\CourseOrder;
use App\Services\Payment\CoursePaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CourseCheckoutController extends Controller
{
    public function checkoutFromCart(Request $request, CoursePaymentService $payment)
    {
        $user = $request->user();
        $courseId = (int) $request->session()->get('cart.course');

        if (! $courseId) {
            return redirect()->route('front.cart.index')->with('error', 'سبد خرید شما خالی است.');
        }

        $course = Course::query()->find($courseId);

        if (! $course || ! $course->is_active) {
            $request->session()->forget('cart.course');

            return redirect()
                ->route('front.courses.index')
                ->with('error', 'این دوره در حال حاضر برای خرید فعال نیست.');
        }

        $existing = CourseOrder::query()
            ->where('user_id', $user->id)
            ->where('course_id', $course->id)
            ->whereIn('status', [CourseOrderStatus::Completed, CourseOrderStatus::PayWaiting])
            ->latest()
            ->first();

        if ($existing && $existing->status === CourseOrderStatus::Completed) {
            $request->session()->forget('cart.course');

            return redirect()
                ->route('user.course-orders.show', $existing)
                ->with('success', 'شما قبلاً این دوره را خریداری کرده‌اید.');
        }

        if ($existing && $existing->status === CourseOrderStatus::PayWaiting) {
            $result = $payment->start($existing, $user);

            if (! $result['ok']) {
                return redirect()->route('front.cart.index')->with('error', $result['message']);
            }

            $request->session()->forget('cart.course');

            return redirect()->away($result['url']);
        }

        $totalPrice = (int) $course->price;
        $discount = min((int) $course->discount_amount, $totalPrice);
        $payAmount = max(0, $totalPrice - $discount);

        if ($payAmount <= 0) {
            return redirect()
                ->route('front.cart.index')
                ->with('error', 'مبلغ قابل پرداخت برای این دوره نامعتبر است.');
        }

        try {
            $order = DB::transaction(function () use ($user, $course, $totalPrice, $discount, $payAmount) {
                return CourseOrder::create([
                    'course_id' => $course->id,
                    'user_id' => $user->id,
                    'track_number' => $this->uniqueTrackNumber(),
                    'total_price' => $totalPrice,
                    'discount_amount' => $discount,
                    'pay_amount' => $payAmount,
                    'status' => CourseOrderStatus::PayWaiting,
                ]);
            });
        } catch (\Throwable $exception) {
            report($exception);

            return redirect()
                ->route('front.cart.index')
                ->with('error', 'ثبت سفارش انجام نشد. لطفاً دوباره تلاش کنید.');
        }

        $result = $payment->start($order, $user);

        if (! $result['ok']) {
            $order->delete();

            return redirect()
                ->route('front.cart.index')
                ->with('error', $result['message']);
        }

        $request->session()->forget('cart.course');

        return redirect()->away($result['url']);
    }

    public function success(Request $request, CourseOrder $courseOrder)
    {
        abort_unless(
            $request->user()->hasRole('super-admin')
                || (int) $courseOrder->user_id === (int) $request->user()->id,
            404
        );

        if ($courseOrder->status !== CourseOrderStatus::Completed) {
            return redirect()
                ->route('user.course-orders.index')
                ->with('error', 'این سفارش هنوز تایید نشده است.');
        }

        $courseOrder->load(['course', 'spotPlayerLicence', 'successfulUserPay']);

        return view('front.payments.course-success', compact('courseOrder'));
    }

    private function uniqueTrackNumber(): string
    {
        do {
            $trackNumber = strtoupper(Str::random(10));
        } while (CourseOrder::query()->where('track_number', $trackNumber)->exists());

        return $trackNumber;
    }
}
