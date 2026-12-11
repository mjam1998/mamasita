<?php

namespace App\Http\Controllers\Mama;

use App\Enums\CallStatus;
use App\Enums\DoulaSubscriptionStatus;
use App\Enums\SubscriptionStatus;
use App\Http\Controllers\Controller;
use App\Models\Call;
use App\Models\DoulaSubscription;
use App\Models\MonthlySubscription;
use App\Models\OnlineVisit;
use Illuminate\Http\Request;
use Morilog\Jalali\Jalalian;

class SubscriptionController extends Controller
{
    public function onlineVisits()
    {
        return $this->index('online-visits');
    }

    public function doula()
    {
        return $this->index('doula');
    }

    public function monthly()
    {
        return $this->index('monthly');
    }

    private function index(string $type)
    {
        return view('panel.subscriptions.index', ['type' => $type, 'context' => 'mama']);
    }

    public function show(Request $request, string $type, int $subscription)
    {
        [$model, $relations, $title] = match ($type) {
            'online-visits' => [OnlineVisit::class, ['user', 'plan', 'ticket'], 'ویزیت آنلاین'],
            'doula' => [DoulaSubscription::class, ['user', 'plan', 'province', 'city'], 'ماما همراه'],
            'monthly' => [MonthlySubscription::class, ['user', 'plan', 'calls'], 'اشتراک ماهانه'],
            default => abort(404),
        };

        $record = $model::query()->where('mama_id', $request->user()->id)->with($relations)->findOrFail($subscription);

        if ($type === 'online-visits' && $record->status === SubscriptionStatus::PayWaiting) {
            abort(404);
        }

        if ($type === 'doula' && $record->status === DoulaSubscriptionStatus::PayWaiting) {
            abort(404);
        }

        if ($type === 'monthly' && $record->status === SubscriptionStatus::PayWaiting) {
            abort(404);
        }

        return view('panel.mama.subscriptions.show', compact('record', 'type', 'title'));
    }

    public function updateDoulaStatus(Request $request, int $subscription)
    {
        $doula = DoulaSubscription::query()->where('mama_id', $request->user()->id)->findOrFail($subscription);
        abort_unless($doula->status === DoulaSubscriptionStatus::MamaWaiting, 403, 'وضعیت این اشتراک قابل تغییر نیست.');
        $data = $request->validate(['status' => ['required', 'integer', 'in:2,5']]);

        $newStatus = DoulaSubscriptionStatus::from((int) $data['status']);

        if ($newStatus === DoulaSubscriptionStatus::MomWaiting) {
            if ($doula->doula_date && now()->lt($doula->doula_date)) {
                return back()->withErrors([
                    'status' => 'تایید انجام زایمان فقط بعد از تاریخ زایمان امکان‌پذیر است.',
                ]);
            }

            $doula->mama_confirmed_at = now();
        }

        $doula->status = $newStatus;
        $doula->save();

        return back()->with('success', 'وضعیت اشتراک ماما همراه ثبت شد.');
    }

    public function showCall(Request $request, int $subscription, Call $call)
    {
        $monthly = MonthlySubscription::query()->where('mama_id', $request->user()->id)->with('user')->findOrFail($subscription);
        abort_unless((int) $call->monthly_subscription_id === (int) $monthly->id, 404);

        return view('panel.mama.subscriptions.call', compact('monthly', 'call'));
    }

    public function updateCall(Request $request, int $subscription, Call $call)
    {
        MonthlySubscription::query()->where('mama_id', $request->user()->id)->findOrFail($subscription);
        abort_unless((int) $call->monthly_subscription_id === (int) $subscription, 404);

        $data = $request->validate([
            'status' => ['nullable', 'integer', 'in:1,3'],
            'called_at_date' => ['nullable', 'string'],
            'called_at_time' => ['nullable', 'date_format:H:i'],
        ]);

        if (isset($data['status'])) {
            abort_unless($call->status === CallStatus::MamaWaiting, 403, 'وضعیت این تماس قابل تغییر نیست.');
            $call->status = CallStatus::from((int) $data['status']);
        }

        if (array_key_exists('called_at_date', $data)) {
            $raw = trim((string) $data['called_at_date']);

            if ($raw === '') {
                $call->called_at = null;
            } else {
                // ارقام فارسی/عربی → لاتین
                $normalized = strtr($raw, [
                    '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
                    '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
                ]);
                // جداکنندهها → /
                $normalized = str_replace(['-', '.', ' '], '/', $normalized);

                if (! preg_match('/^(\d{4})\/(\d{1,2})\/(\d{1,2})$/', $normalized, $m)) {
                    return back()->withErrors(['called_at_date' => 'فرمت تاریخ نامعتبر است (مثال: ۱۴۰۳/۰۱/۰۱).'])->withInput();
                }

                $time = $data['called_at_time'] ?? '00:00';
                if (! preg_match('/^\d{2}:\d{2}$/', $time)) {
                    $time = '00:00';
                }

                [$y, $mo, $d] = [(int) $m[1], (int) $m[2], (int) $m[3]];
                [$hh, $mm] = array_map('intval', explode(':', $time));

                $jalali = Jalalian::fromFormat('Y/m/d H:i', sprintf('%04d/%02d/%02d %02d:%02d', $y, $mo, $d, $hh, $mm));
                $call->called_at = $jalali->toCarbon();
            }
        }

        $call->save();

        return back()->with('success', 'اطلاعات تماس بروزرسانی شد.');
    }

    public function updateDoulaDescription(Request $request, int $subscription)
    {
        $doula = DoulaSubscription::query()->where('mama_id', $request->user()->id)->findOrFail($subscription);
        $data = $request->validate(['mama_description' => ['nullable', 'string', 'max:4000']]);
        $doula->mama_description = $data['mama_description'] ?? null;
        $doula->save();

        return back()->with('success', 'توضیحات اشتراک ذخیره شد.');
    }
}
