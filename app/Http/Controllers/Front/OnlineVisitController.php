<?php

namespace App\Http\Controllers\Front;

use App\Enums\MamaFiled;
use App\Enums\Status;
use App\Http\Controllers\Controller;
use App\Models\MamaType;
use App\Models\Plan;
use Illuminate\Http\Request;

class OnlineVisitController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('q', ''));

        $mamas = MamaType::query()
            ->activeOfType(MamaFiled::OnlineVisit)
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

        $plan = $this->onlineVisitPlan();

        return view('front.online-visits.index', compact('mamas', 'search', 'plan'));
    }

    public function show(MamaType $mamaType)
    {
        $this->ensurePublicOnlineVisit($mamaType);

        $mamaType->load(['user.mamaInformation', 'approvedComments.user']);

        $ratingAverage = round((float) $mamaType->approvedComments()->avg('rate'), 1);

        $commentsCount = $mamaType->approvedComments()->count();

        $plan = $this->onlineVisitPlan();

        return view('front.online-visits.show', compact('mamaType', 'ratingAverage', 'commentsCount', 'plan'));
    }

    public function storeComment(Request $request, MamaType $mamaType)
    {
        $this->ensurePublicOnlineVisit($mamaType);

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
            ->route('front.online-visits.show', $mamaType)
            ->with('comment_success', 'نظر شما ثبت شد و پس از تایید مدیر در سایت نمایش داده می‌شود.');
    }

    private function ensurePublicOnlineVisit(MamaType $mamaType): void
    {
        abort_unless(
            $mamaType->type === MamaFiled::OnlineVisit
                && $mamaType->status === Status::Active
                && $mamaType->user?->hasRole('mama'),
            404
        );
    }

    private function onlineVisitPlan(): ?Plan
    {
        return Plan::query()
            ->where('type', MamaFiled::OnlineVisit)
            ->where('is_active', true)
            ->first();
    }
}
