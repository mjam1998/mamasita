<?php

namespace App\Http\Controllers\User;

use App\Enums\CallStatus;
use App\Enums\DoulaSubscriptionStatus;
use App\Enums\Rate;
use App\Enums\SubscriptionStatus;
use App\Enums\VideoType;
use App\Http\Controllers\Controller;
use App\Models\Call;
use App\Models\DoulaSubscription;
use App\Models\MonthlySubscription;
use App\Models\OnlineVisit;
use App\Models\WeeklyVideo;
use App\Services\DoulaFundsService;
use App\Services\MonthlyFundsService;
use App\Services\Payment\DoulaPaymentService;
use App\Services\Payment\MonthlySubscriptionPaymentService;
use App\Services\Payment\OnlineVisitPaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class UserSubscriptionController extends Controller
{
    public function saveCallFeedback(Request $request, Call $call, MonthlyFundsService $funds)
    {
        abort_unless($call->monthlySubscription()->where('user_id', auth()->user()->id)->exists(), 404);

        $data = $request->validate([
            'rate' => ['nullable', 'integer', 'between:1,5'],
            'user_comment' => ['nullable', 'string', 'max:2000'],
            'status' => ['nullable', 'integer', 'in:2,3'],
        ]);

        if (isset($data['status'])) {
            abort_unless($call->status === CallStatus::MomWaiting, 422, 'وضعیت این تماس قابل تغییر نیست.');
            $newStatus = CallStatus::from((int) $data['status']);

            DB::transaction(function () use ($call, $newStatus, $funds) {
                $locked = Call::query()->whereKey($call->id)->lockForUpdate()->firstOrFail();

                if ($locked->status !== CallStatus::MomWaiting) {
                    throw new \RuntimeException('وضعیت این تماس قابل تغییر نیست.');
                }

                if ($newStatus === CallStatus::Approved) {
                    $funds->releaseCall($locked);
                }

                $locked->status = $newStatus;
                $locked->save();
            });

            return back()->with('success', 'وضعیت تماس ثبت شد.');
        }

        abort_if($call->rate !== null || filled($call->user_comment), 403, 'بازخورد این تماس قبلاً ثبت شده و قابل ویرایش نیست.');
        $data = $request->validate([
            'rate' => ['required', 'integer', 'between:1,5'],
            'user_comment' => ['nullable', 'string', 'max:2000'],
        ]);
        $call->rate = Rate::from((int) $data['rate']);
        $call->user_comment = $data['user_comment'] ?? null;
        $call->save();

        return back()->with('success', 'بازخورد تماس ثبت شد.');
    }

    public function saveWeeklyVideoFeedback(Request $request, WeeklyVideo $weeklyVideo)
    {
        abort_unless($weeklyVideo->monthlySubscription()->where('user_id', auth()->user()->id)->exists(), 404);
        abort_if($weeklyVideo->rate !== null || filled($weeklyVideo->user_comment), 403, 'بازخورد این ویدیو قبلاً ثبت شده و قابل ویرایش نیست.');
        $data = $request->validate([
            'rate' => ['required', 'integer', 'between:1,5'],
            'user_comment' => ['nullable', 'string', 'max:2000'],
        ]);
        $weeklyVideo->rate = (int) $data['rate'];
        $weeklyVideo->user_comment = $data['user_comment'] ?? null;
        $weeklyVideo->save();

        return back()->with('success', 'بازخورد ویدیو ثبت شد.');
    }

    public function streamWeeklyVideo(Request $request, WeeklyVideo $weeklyVideo): StreamedResponse
    {
        abort_unless($weeklyVideo->monthlySubscription()->where('user_id', auth()->user()->id)->exists(), 404);
        abort_unless($weeklyVideo->show_date && $weeklyVideo->show_date->lte(now()), 403, 'این ویدیو هنوز منتشر نشده است.');
        abort_unless($weeklyVideo->video_id, 404);
        $weeklyVideo->load('video');
        abort_unless($weeklyVideo->video && $weeklyVideo->video->type === VideoType::Subscription, 404);
        $path = 'videos/subscriptions/'.$weeklyVideo->video->file_path;
        abort_unless(Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path);
    }

    public function markWeeklyVideoSeen(Request $request, WeeklyVideo $weeklyVideo)
    {
        abort_unless($weeklyVideo->monthlySubscription()->where('user_id', auth()->user()->id)->exists(), 404);
        $weeklyVideo->is_seen = true;
        $weeklyVideo->save();

        return response()->json(['status' => true]);
    }

    public function showCall(Request $request, int $subscription, Call $call)
    {
        $monthly = MonthlySubscription::query()->where('user_id', auth()->user()->id)->findOrFail($subscription);
        abort_unless($call->monthly_subscription_id === $monthly->id, 404);

        return view('panel.subscriptions.call', compact('monthly', 'call'));
    }

    public function showWeeklyVideo(Request $request, int $subscription, WeeklyVideo $weeklyVideo)
    {
        $monthly = MonthlySubscription::query()->where('user_id', auth()->user()->id)->findOrFail($subscription);
        abort_unless($weeklyVideo->monthly_subscription_id === $monthly->id, 404);
        abort_unless($weeklyVideo->show_date && $weeklyVideo->show_date->lte(now()), 403, 'این ویدیو هنوز منتشر نشده است.');
        $weeklyVideo->load('video');

        $weeklyVideo->update([
            'is_seen' => true,
        ]);

        return view('panel.subscriptions.weekly-video', compact('monthly', 'weeklyVideo'));
    }

    public function updateDoulaStatus(Request $request, int $subscription, DoulaFundsService $funds)
    {
        $doula = DoulaSubscription::query()->where('user_id', auth()->user()->id)->findOrFail($subscription);
        abort_unless($doula->status === DoulaSubscriptionStatus::MomWaiting, 403, 'وضعیت این اشتراک قابل تغییر نیست.');
        $data = $request->validate(['status' => ['required', 'integer', 'in:3,4']]);

        $newStatus = DoulaSubscriptionStatus::from((int) $data['status']);

        try {
            DB::transaction(function () use ($doula, $newStatus, $funds) {
                $locked = DoulaSubscription::query()->whereKey($doula->id)->lockForUpdate()->firstOrFail();

                if ($locked->status !== DoulaSubscriptionStatus::MomWaiting) {
                    throw new \RuntimeException('وضعیت این اشتراک قابل تغییر نیست.');
                }

                if ($newStatus === DoulaSubscriptionStatus::Completed) {
                    $funds->releaseToMama($locked);
                    $locked->funds_released_at = now();
                }

                $locked->mom_confirmed_at = now();
                $locked->status = $newStatus;
                $locked->save();
            });
        } catch (\Throwable $exception) {
            report($exception);

            return back()->withErrors(['status' => $exception->getMessage()]);
        }

        return back()->with('success', 'وضعیت اشتراک ماما همراه ثبت شد.');
    }

    public function onlineVisits()
    {
        return view('panel.subscriptions.index', ['type' => 'online-visits']);
    }

    public function payOnlineVisit(Request $request, OnlineVisit $onlineVisit, OnlineVisitPaymentService $payment)
    {
        abort_unless(
            $request->user()->hasRole('super-admin')
                || (int) $onlineVisit->user_id === (int) $request->user()->id,
            404
        );

        abort_unless(
            $onlineVisit->status === SubscriptionStatus::PayWaiting,
            422,
            'این سفارش در انتظار پرداخت نیست.'
        );

        $owner = $onlineVisit->user;
        abort_unless($owner, 404);

        $result = $payment->start($onlineVisit, $owner);

        if (! $result['ok']) {
            return back()->with('error', $result['message']);
        }

        return redirect()->away($result['url']);
    }

    public function doula()
    {
        return view('panel.subscriptions.index', ['type' => 'doula']);
    }

    public function payDoula(Request $request, DoulaSubscription $doulaSubscription, DoulaPaymentService $payment)
    {
        abort_unless(
            $request->user()->hasRole('super-admin')
                || (int) $doulaSubscription->user_id === (int) $request->user()->id,
            404
        );

        abort_unless(
            $doulaSubscription->status === DoulaSubscriptionStatus::PayWaiting,
            422,
            'این سفارش در انتظار پرداخت نیست.'
        );

        $owner = $doulaSubscription->user;
        abort_unless($owner, 404);

        $result = $payment->start($doulaSubscription, $owner);

        if (! $result['ok']) {
            return back()->with('error', $result['message']);
        }

        return redirect()->away($result['url']);
    }

    public function monthly()
    {
        return view('panel.subscriptions.index', ['type' => 'monthly']);
    }

    public function payMonthly(Request $request, MonthlySubscription $monthlySubscription, MonthlySubscriptionPaymentService $payment)
    {
        abort_unless(
            $request->user()->hasRole('super-admin')
                || (int) $monthlySubscription->user_id === (int) $request->user()->id,
            404
        );

        abort_unless(
            $monthlySubscription->status === SubscriptionStatus::PayWaiting,
            422,
            'این سفارش در انتظار پرداخت نیست.'
        );

        $owner = $monthlySubscription->user;
        abort_unless($owner, 404);

        $result = $payment->start($monthlySubscription, $owner);

        if (! $result['ok']) {
            return back()->with('error', $result['message']);
        }

        return redirect()->away($result['url']);
    }

    public function show(Request $request, string $type, int $subscription)
    {

        [$model, $relations, $title, $listRoute] = match ($type) {
            'online-visits' => [OnlineVisit::class, ['user', 'mama', 'plan', 'ticket', 'userPay'], 'ویزیت آنلاین', 'user.subscriptions.online-visits'],
            'doula' => [DoulaSubscription::class, ['user', 'mama', 'plan', 'province', 'city', 'userPay'], 'ماما همراه', 'user.subscriptions.doula'],
            'monthly' => [MonthlySubscription::class, ['user', 'mama', 'plan', 'ticket', 'userPay', 'calls', 'WeeklyVideos.video'], 'اشتراک ماهانه', 'user.subscriptions.monthly'],
            default => abort(404),
        };

        $record = $model::query()->where('user_id', auth()->user()->id)->with($relations)->findOrFail($subscription);

        return view('panel.subscriptions.show', compact('record', 'type', 'title', 'listRoute'));
    }
}
