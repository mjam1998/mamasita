<?php

namespace App\Http\Controllers\Front;

use App\Enums\MamaFiled;
use App\Enums\Status;
use App\Http\Controllers\Controller;
use App\Models\MamaType;
use App\Models\Plan;
use Illuminate\Http\Request;

class MonthlyMamaController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('q', ''));

        $mamas = MamaType::query()
            ->activeOfType(MamaFiled::MonthlySubscription)
            ->whereHas('user', fn ($query) => $query->role('mama'))
            ->with(['user.mamaInformation'])
            ->when($search !== '', function ($query) use ($search) {
                $query->whereHas('user', function ($query) use ($search) {
                    $query->where('first_name', 'like', "%{$search}%")
                        ->orWhere('last_name', 'like', "%{$search}%")
                        ->orWhereRaw("CONCAT(first_name, ' ', last_name) LIKE ?", ["%{$search}%"]);
                });
            })
            ->withCount(['approvedComments as approved_comments_count'])
            ->withAvg('approvedComments as approved_comments_avg', 'rate')
            ->latest()
            ->paginate(9)
            ->withQueryString();

        $plans = $this->monthlyPlans();

        $minPlanPrice = $plans
            ->map(fn (Plan $plan) => max(0, (int) $plan->price - (int) $plan->discount_amount))
            ->min();

        return view('front.monthly-mamas.index', compact('mamas', 'search', 'plans', 'minPlanPrice'));
    }

    public function show(MamaType $mamaType)
    {
        $this->ensurePublicMonthly($mamaType);

        $mamaType->load(['user.mamaInformation', 'approvedComments.user']);

        $ratingAverage = round((float) $mamaType->approvedComments()->avg('rate'), 1);

        $commentsCount = $mamaType->approvedComments()->count();

        $plans = $this->monthlyPlans();

        return view('front.monthly-mamas.show', compact('mamaType', 'ratingAverage', 'commentsCount', 'plans'));
    }

    public function storeComment(Request $request, MamaType $mamaType)
    {
        $this->ensurePublicMonthly($mamaType);

        $validated = $request->validate([
            'rate' => ['nullable', 'integer', 'between:0,5'],
            'body' => ['required', 'string', 'max:255'],
        ], [
            'body.required' => 'متن نظر الزامی است.',
            'body.max' => 'متن نظر نمی‌تواند بیشتر از ۲۵۵ کاراکتر باشد.',
            'rate.between' => 'امتیاز انتخاب‌شده معتبر نیست.',
        ]);

        $mamaType->comments()->create([
            'user_id' => $request->user()->id,
            'rate' => $validated['rate'] ?? 0,
            'body' => $validated['body'],
            'status' => Status::Pending,
        ]);

        return redirect()
            ->route('front.monthly-mamas.show', $mamaType)
            ->with('comment_success', 'نظر شما ثبت شد و پس از تایید مدیر در سایت نمایش داده می‌شود.');
    }

    private function ensurePublicMonthly(MamaType $mamaType): void
    {
        abort_unless(
            $mamaType->type === MamaFiled::MonthlySubscription
                && $mamaType->status === Status::Active
                && $mamaType->user?->hasRole('mama'),
            404
        );
    }

    private function monthlyPlans()
    {
        return Plan::query()
            ->where('type', MamaFiled::MonthlySubscription)
            ->where('is_active', true)
            ->orderBy('month_period')
            ->get();
    }
}
