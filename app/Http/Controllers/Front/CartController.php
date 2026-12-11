<?php

namespace App\Http\Controllers\Front;

use App\Enums\MamaFiled;
use App\Enums\Status;
use App\Http\Controllers\Controller;
use App\Models\MamaType;
use App\Models\Plan;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function index()
    {
        $mamaType = $this->cartMamaType();
        $plan = $this->onlineVisitPlan();
        $finalPrice = $plan ? max(0, (int) $plan->price - (int) $plan->discount_amount) : null;

        return view('front.cart.index', compact('mamaType', 'plan', 'finalPrice'));
    }

    public function addOnlineVisit(Request $request, MamaType $mamaType)
    {
        abort_unless(
            $mamaType->type === MamaFiled::OnlineVisit
                && $mamaType->status === Status::Active
                && $mamaType->user?->hasRole('mama'),
            404
        );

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
