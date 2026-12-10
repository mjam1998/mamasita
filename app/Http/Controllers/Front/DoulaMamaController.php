<?php

namespace App\Http\Controllers\Front;

use App\Enums\MamaFiled;
use App\Enums\Status;
use App\Http\Controllers\Controller;
use App\Models\City;
use App\Models\MamaType;
use App\Models\Plan;
use App\Models\Province;
use Illuminate\Http\Request;

class DoulaMamaController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('q', ''));
        $provinceId = $request->integer('province_id') ?: null;
        $cityId = $request->integer('city_id') ?: null;

        $mamas = MamaType::query()
            ->activeOfType(MamaFiled::DoulaSubscription)
            ->whereHas('user', fn ($query) => $query->role('mama'))
            ->with(['user.mamaInformation.province', 'user.mamaInformation.city'])
            ->when($search !== '', function ($query) use ($search) {
                $query->whereHas('user', function ($query) use ($search) {
                    $query->where('first_name', 'like', "%{$search}%")
                        ->orWhere('last_name', 'like', "%{$search}%")
                        ->orWhereRaw("CONCAT(first_name, ' ', last_name) LIKE ?", ["%{$search}%"]);
                });
            })
            ->when($provinceId, function ($query) use ($provinceId) {
                $query->whereHas('user.mamaInformation', fn ($query) => $query->where('province_id', $provinceId));
            })
            ->when($cityId, function ($query) use ($cityId) {
                $query->whereHas('user.mamaInformation', fn ($query) => $query->where('city_id', $cityId));
            })
            ->withCount(['approvedComments as approved_comments_count'])
            ->withAvg('approvedComments as approved_comments_avg', 'rate')
            ->latest()
            ->paginate(9)
            ->withQueryString();

        $provinces = Province::query()->orderBy('name')->get(['id', 'name']);

        $cities = $provinceId
            ? City::query()->where('province_id', $provinceId)->orderBy('name')->get(['id', 'name'])
            : collect();

        $plan = $this->doulaPlan();

        return view('front.doula-mamas.index', compact(
            'mamas',
            'search',
            'provinces',
            'cities',
            'provinceId',
            'cityId',
            'plan'
        ));
    }

    public function show(MamaType $mamaType)
    {
        $this->ensurePublicDoula($mamaType);

        $mamaType->load([
            'user.mamaInformation.province',
            'user.mamaInformation.city',
            'approvedComments.user',
        ]);

        $ratingAverage = round((float) $mamaType->approvedComments()->avg('rate'), 1);

        $commentsCount = $mamaType->approvedComments()->count();

        $plan = $this->doulaPlan();

        $price = $mamaType->doulaPrice($plan);

        return view('front.doula-mamas.show', compact('mamaType', 'ratingAverage', 'commentsCount', 'plan', 'price'));
    }

    public function storeComment(Request $request, MamaType $mamaType)
    {
        $this->ensurePublicDoula($mamaType);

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
            ->route('front.doula-mamas.show', $mamaType)
            ->with('comment_success', 'نظر شما ثبت شد و پس از تایید مدیر در سایت نمایش داده می‌شود.');
    }

    private function ensurePublicDoula(MamaType $mamaType): void
    {
        abort_unless(
            $mamaType->type === MamaFiled::DoulaSubscription
                && $mamaType->status === Status::Active
                && $mamaType->user?->hasRole('mama'),
            404
        );
    }

    private function doulaPlan(): ?Plan
    {
        return Plan::query()
            ->where('type', MamaFiled::DoulaSubscription)
            ->where('is_active', true)
            ->first();
    }
}
