<?php

namespace App\Http\Controllers\Front;

use App\Enums\MamaFiled;
use App\Enums\Status;
use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\MamaType;
use App\Models\Plan;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function index()
    {
        $item = $this->onlineVisitItem() ?? $this->monthlyItem() ?? $this->courseItem();

        return view('front.cart.index', compact('item'));
    }

    public function addOnlineVisit(Request $request, MamaType $mamaType)
    {
        abort_unless(
            $mamaType->type === MamaFiled::OnlineVisit
                && $mamaType->status === Status::Active
                && $mamaType->user?->hasRole('mama'),
            404
        );

        $request->session()->forget(['cart.monthly', 'cart.course']);
        $request->session()->put('cart.online_visit', $mamaType->id);

        return redirect()
            ->route('front.cart.index')
            ->with('success', 'ویزیت آنلاین به سبد خرید اضافه شد.');
    }

    public function removeOnlineVisit(Request $request)
    {
        $request->session()->forget('cart.online_visit');

        return redirect()
            ->route('front.cart.index')
            ->with('success', 'سبد خرید خالی شد.');
    }

    public function addMonthly(Request $request, MamaType $mamaType)
    {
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

        $request->session()->forget(['cart.online_visit', 'cart.course']);
        $request->session()->put('cart.monthly', [
            'mama_type_id' => $mamaType->id,
            'plan_id' => $plan->id,
        ]);

        return redirect()
            ->route('front.cart.index')
            ->with('success', 'اشتراک ماهانه به سبد خرید اضافه شد.');
    }

    public function removeMonthly(Request $request)
    {
        $request->session()->forget('cart.monthly');

        return redirect()
            ->route('front.cart.index')
            ->with('success', 'سبد خرید خالی شد.');
    }

    public function addCourse(Request $request, Course $course)
    {
        abort_unless($course->is_active, 404);

        $request->session()->forget(['cart.online_visit', 'cart.monthly']);
        $request->session()->put('cart.course', $course->id);

        return redirect()
            ->route('front.cart.index')
            ->with('success', 'دوره ویدیویی به سبد خرید اضافه شد.');
    }

    public function removeCourse(Request $request)
    {
        $request->session()->forget('cart.course');

        return redirect()
            ->route('front.cart.index')
            ->with('success', 'سبد خرید خالی شد.');
    }

    private function onlineVisitItem(): ?array
    {
        $mamaType = $this->cartMamaType();

        if (! $mamaType) {
            return null;
        }

        $plan = $this->onlineVisitPlan();
        $base = $plan ? (int) $plan->price : null;
        $discount = $plan ? (int) $plan->discount_amount : 0;

        return [
            'title' => 'ویزیت آنلاین با '.$this->mamaName($mamaType),
            'subtitle' => 'مشاوره آنلاین و پاسخ به سوالات بارداری',
            'image' => $this->mamaAvatar($mamaType),
            'base' => $base,
            'discount' => $discount,
            'final' => $base !== null ? max(0, $base - $discount) : null,
            'payable' => $base !== null && $base > 0,
            'removeRoute' => route('front.cart.online-visits.destroy'),
            'checkoutRoute' => route('front.cart.checkout'),
            'backRoute' => route('front.online-visits.index'),
            'backLabel' => 'مشاهده ماماهای ویزیت آنلاین',
        ];
    }

    private function monthlyItem(): ?array
    {
        $cart = session('cart.monthly');

        if (! is_array($cart) || empty($cart['mama_type_id'])) {
            return null;
        }

        $mamaType = MamaType::query()
            ->with('user.mamaInformation')
            ->find($cart['mama_type_id']);

        if (! $mamaType || $mamaType->type !== MamaFiled::MonthlySubscription || $mamaType->status !== Status::Active) {
            session()->forget('cart.monthly');

            return null;
        }

        $plan = Plan::query()
            ->where('type', MamaFiled::MonthlySubscription)
            ->where('is_active', true)
            ->find($cart['plan_id'] ?? null);

        if (! $plan) {
            session()->forget('cart.monthly');

            return null;
        }

        $base = (int) $plan->price;
        $discount = (int) $plan->discount_amount;

        return [
            'title' => 'اشتراک ماهانه با '.$this->mamaName($mamaType),
            'subtitle' => $plan->name.($plan->month_period ? ' — '.$plan->month_period.' ماهه' : ''),
            'image' => $this->mamaAvatar($mamaType),
            'base' => $base,
            'discount' => $discount,
            'final' => max(0, $base - $discount),
            'payable' => $base > 0,
            'removeRoute' => route('front.cart.monthly.destroy'),
            'checkoutRoute' => route('front.cart.monthly.checkout'),
            'backRoute' => route('front.monthly-mamas.index'),
            'backLabel' => 'مشاهده ماماهای اشتراک ماهانه',
        ];
    }

    private function courseItem(): ?array
    {
        $courseId = session('cart.course');

        if (! $courseId) {
            return null;
        }

        $course = Course::query()->find($courseId);

        if (! $course || ! $course->is_active) {
            session()->forget('cart.course');

            return null;
        }

        $base = (int) $course->price;
        $discount = min((int) $course->discount_amount, $base);

        return [
            'title' => $course->name,
            'subtitle' => 'دوره ویدیویی',
            'image' => $course->image ? asset('courses/'.$course->image) : asset('front/assets/img/mom.png'),
            'base' => $base,
            'discount' => $discount,
            'final' => max(0, $base - $discount),
            'payable' => $base > 0,
            'removeRoute' => route('front.cart.courses.destroy'),
            'checkoutRoute' => route('front.cart.courses.checkout'),
            'backRoute' => route('front.courses.index'),
            'backLabel' => 'مشاهده دوره‌های آموزشی',
        ];
    }

    private function mamaName(MamaType $mamaType): string
    {
        return trim(($mamaType->user?->first_name ?? '').' '.($mamaType->user?->last_name ?? '')) ?: 'ماما';
    }

    private function mamaAvatar(MamaType $mamaType): string
    {
        $image = $mamaType->user?->mamaInformation?->image;

        return $image ? asset('mamas/images/'.$image) : asset('front/assets/img/mom.png');
    }

    private function cartMamaType(): ?MamaType
    {
        $mamaTypeId = session('cart.online_visit');

        if (! $mamaTypeId) {
            return null;
        }

        return MamaType::query()->with('user.mamaInformation')->find($mamaTypeId);
    }

    private function onlineVisitPlan(): ?Plan
    {
        return Plan::query()
            ->where('type', MamaFiled::OnlineVisit)
            ->where('is_active', true)
            ->first();
    }
}
