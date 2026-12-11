@extends('panel.layout.master')

@section('content')
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<div class="panel-page py-3">
    <div class="panel-page__header">
        <h4 class="panel-page__title"><i class="bi bi-card-list ms-2"></i>جزئیات {{ $title }}</h4>
        <div class="d-flex gap-2">
            @if($type === 'online-visits' && $record->status === \App\Enums\SubscriptionStatus::PayWaiting)
                <form method="POST" action="{{ route('user.subscriptions.online-visits.pay', $record->id) }}">
                    @csrf
                    <button type="submit" class="btn btn-success">
                        <i class="bi bi-credit-card ms-1"></i>پرداخت و فعال‌سازی
                    </button>
                </form>
            @endif
            @if($type === 'doula' && $record->status === \App\Enums\DoulaSubscriptionStatus::PayWaiting)
                <form method="POST" action="{{ route('user.subscriptions.doula.pay', $record->id) }}">
                    @csrf
                    <button type="submit" class="btn btn-success">
                        <i class="bi bi-credit-card ms-1"></i>پرداخت و فعال‌سازی
                    </button>
                </form>
            @endif
            @if($type === 'monthly' && $record->status === \App\Enums\SubscriptionStatus::PayWaiting)
                <form method="POST" action="{{ route('user.subscriptions.monthly.pay', $record->id) }}">
                    @csrf
                    <button type="submit" class="btn btn-success">
                        <i class="bi bi-credit-card ms-1"></i>پرداخت و فعال‌سازی
                    </button>
                </form>
            @endif
            <a href="{{ route($listRoute) }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-right ms-1"></i>بازگشت به فهرست</a>
        </div>
    </div>

    <div class="panel-card mb-4"><div class="panel-card__body">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
            <div><div class="text-muted small">کد پیگیری</div><strong dir="ltr" class="text-primary">{{ $record->track_number }}</strong></div>
            <span class="badge bg-light text-dark border px-3 py-2">{{ $record->status->label() }}</span>
        </div>
        <div class="row g-3">
            <div class="col-12 col-md-6"><div class="small text-muted">پلن</div><strong>{{ $record->plan?->name ?? '—' }}</strong></div>
            <div class="col-12 col-md-6"><div class="small text-muted">ماما</div><strong>{{ $record->mama ? $record->mama->first_name.' '.$record->mama->last_name : 'هنوز تعیین نشده' }}
                    @if($type === 'doula' && $record->status !== \App\Enums\DoulaSubscriptionStatus::PayWaiting && $record->status !== \App\Enums\DoulaSubscriptionStatus::Canceled) {{$record->mama->mobile}} @endif
                </strong></div>
            <div class="col-12 col-md-6"><div class="small text-muted">تاریخ ثبت</div><strong>{{ \Morilog\Jalali\Jalalian::fromDateTime($record->created_at)->format('Y/m/d H:i') }}</strong></div>
            @if($type === 'monthly')
                <div class="col-12 col-md-6"><div class="small text-muted">مدت اشتراک</div><strong>{{ $record->month_period }} ماه</strong></div>
                @if($record->starts_at)<div class="col-12 col-md-6"><div class="small text-muted">شروع اشتراک</div><strong>{{ \Morilog\Jalali\Jalalian::fromDateTime($record->starts_at)->format('Y/m/d') }}</strong></div>@endif
                @if($record->ends_at)<div class="col-12 col-md-6"><div class="small text-muted">پایان اشتراک</div><strong>{{ \Morilog\Jalali\Jalalian::fromDateTime($record->ends_at)->format('Y/m/d') }}</strong></div>@endif
            @endif
            @if($type === 'doula')
                <div class="col-12 col-md-6"><div class="small text-muted">محدوده</div><strong>{{ $record->province?->name ?? '—' }}، {{ $record->city?->name ?? '—' }}</strong></div>
                @if($record->doula_date)<div class="col-12 col-md-6"><div class="small text-muted">تاریخ درخواستی</div><strong>{{ \Morilog\Jalali\Jalalian::fromDateTime($record->doula_date)->format('Y/m/d') }}</strong></div>@endif
                @if($record->address)<div class="col-12"><div class="small text-muted">نشانی</div><strong>{{ $record->address }}</strong></div>@endif
                @if($record->user_description)<div class="col-12"><div class="small text-muted">توضیحات شما</div><p class="mb-0">{{ $record->user_description }}</p></div>@endif
                @if($record->mama_confirmed_at)<div class="col-12 col-md-6"><div class="small text-muted">تأیید انجام زایمان توسط ماما</div><strong>{{ \Morilog\Jalali\Jalalian::fromDateTime($record->mama_confirmed_at)->format('Y/m/d H:i') }}</strong></div>@endif
                @if($record->mom_confirmed_at)<div class="col-12 col-md-6"><div class="small text-muted">تأیید شما</div><strong>{{ \Morilog\Jalali\Jalalian::fromDateTime($record->mom_confirmed_at)->format('Y/m/d H:i') }}</strong></div>@endif
                @if($record->funds_released_at)<div class="col-12 col-md-6"><div class="small text-muted">آزادسازی مبلغ ماما</div><strong>{{ \Morilog\Jalali\Jalalian::fromDateTime($record->funds_released_at)->format('Y/m/d H:i') }}</strong></div>@endif
                @if($record->status === \App\Enums\DoulaSubscriptionStatus::MomWaiting)
                    <div class="col-12">
                        <div class="alert alert-info mb-2">ماما تایید کرده است که زایمان انجام شده است و در خدمتتون بود، ایا مورد تایید هست؟ </div>
                        <form method="POST" action="{{ route('user.subscriptions.doula.status', $record->id) }}" class="d-flex flex-wrap gap-2">
                            @csrf
                            <button class="btn btn-success" name="status" value="{{ \App\Enums\DoulaSubscriptionStatus::Completed->value }}">تأیید </button>
                            <button class="btn btn-outline-danger" name="status" value="{{ \App\Enums\DoulaSubscriptionStatus::MomRejected->value }}">رد </button>
                        </form>
                    </div>
                @endif
            @endif
            @if($record->ticket)
                <div class="col-12"><div class="small text-muted">تیکت مرتبط</div><a href="{{ route('user.tickets.show', $record->ticket) }}">{{ $record->ticket->title }} ({{ $record->ticket->track_number }})</a></div>
            @endif
        </div>
    </div></div>

    <div class="panel-card mb-4"><div class="panel-card__body">
        <h5 class="mb-3">مبالغ</h5>
        <div class="row g-3">
            @foreach(['مبلغ کل' => $record->total_price, 'تخفیف' => $record->discount_amount, 'مبلغ پرداختی' => $record->pay_amount] as $label => $amount)
                <div class="col-12 col-sm-4"><div class="rounded bg-light p-3"><div class="small text-muted">{{ $label }}</div><strong>{{ number_format($amount ?? 0) }} تومان</strong></div></div>
            @endforeach
        </div>
    </div></div>

    <div class="panel-table-card mb-4">
        <div class="p-3"><h5 class="mb-0">پرداخت‌های این اشتراک</h5></div>
        <div class="table-responsive"><table class="table table-custom align-middle mb-0">
            <thead><tr><th class="text-center">کد پرداخت</th><th class="text-center">مبلغ</th><th class="text-center">وضعیت</th><th class="text-center">تاریخ پرداخت</th></tr></thead>
            <tbody>
            @forelse($record->userPay as $payment)
                <tr><td class="text-center" dir="ltr">{{ $payment->track_number ?? '—' }}</td><td class="text-center">{{ number_format($payment->amount) }} تومان</td><td class="text-center">{{ $payment->is_paid ? 'پرداخت‌شده' : 'ناموفق یا در انتظار پرداخت' }}</td><td class="text-center">{{ $payment->paid_at ? \Morilog\Jalali\Jalalian::fromDateTime($payment->paid_at)->format('Y/m/d H:i') : '—' }}</td></tr>
            @empty <tr><td colspan="4" class="text-center text-muted py-3">پرداختی برای این اشتراک ثبت نشده است.</td></tr> @endforelse
            </tbody>
        </table></div>
    </div>

    @if($type === 'monthly')
        <div class="panel-table-card mb-4">
            <div class="p-3"><h5 class="mb-0">تماس‌های اشتراک</h5></div>
            <div class="table-responsive"><table class="table table-custom align-middle mb-0">
                <thead><tr><th class="text-center">وضعیت</th><th class="text-center">تاریخ تماس</th><th class="text-center">مهلت تماس ماما</th><th class="text-center">مبلغ</th><th class="text-center">جزئیات</th></tr></thead>
                <tbody>
                @forelse($record->calls as $call)
                    <tr>
                        <td class="text-center">{{ $call->status?->label() ?? '—' }}</td>
                        <td class="text-center">{{ $call->called_at ? \Morilog\Jalali\Jalalian::fromDateTime($call->called_at)->format('Y/m/d H:i') : '—' }}</td>
                        <td class="text-center">{{ $call->expire_at ? \Morilog\Jalali\Jalalian::fromDateTime($call->expire_at)->format('Y/m/d H:i') : '—' }}</td>
                        <td class="text-center">{{ number_format($call->pay_amount ?? 0) }} تومان</td>
                        <td class="text-center"><a class="btn btn-sm btn-action text-decoration-none" href="{{ route('user.subscriptions.calls.show', [$record->id, $call->id]) }}"><i class="bi bi-eye ms-1"></i>مشاهده</a></td>
                    </tr>
                @empty <tr><td colspan="5" class="text-center py-3 text-muted">تماسی برای این اشتراک ثبت نشده است.</td></tr> @endforelse
                </tbody>
            </table></div>
        </div>
        <div class="panel-table-card">
            <div class="p-3"><h5 class="mb-0">ویدیوهای هفتگی</h5></div>
            <div class="table-responsive"><table class="table table-custom align-middle mb-0">
                <thead><tr><th class="text-center">عنوان ویدیو</th><th class="text-center">تاریخ انتشار</th><th class="text-center">وضعیت مشاهده</th><th class="text-center">جزئیات</th></tr></thead>
                <tbody>
                @forelse($record->WeeklyVideos as $weeklyVideo)
                    @php($isPublished = $weeklyVideo->show_date && $weeklyVideo->show_date->lte(now()))
                    <tr>
                        <td class="text-center">{{ $isPublished ? ($weeklyVideo->video?->title ?? 'ویدیو در دسترس نیست') : 'در انتظار انتشار' }}</td>
                        <td class="text-center">{{ $weeklyVideo->show_date ? \Morilog\Jalali\Jalalian::fromDateTime($weeklyVideo->show_date)->format('Y/m/d') : '—' }}</td>
                        <td class="text-center">
                            @if(! $isPublished)
                                <span class="badge bg-light text-dark border">در انتظار انتشار</span>
                            @else
                                <span class="badge {{ $weeklyVideo->is_seen ? 'bg-success' : 'bg-light text-dark border' }}">{{ $weeklyVideo->is_seen ? 'مشاهده شده' : 'مشاهده نشده' }}</span>
                            @endif
                        </td>
                        <td class="text-center">
                            @if($isPublished)
                                <a class="btn btn-sm btn-action text-decoration-none" href="{{ route('user.subscriptions.weekly-videos.show', [$record->id, $weeklyVideo->id]) }}"><i class="bi bi-eye ms-1"></i>مشاهده</a>
                            @else
                                <span class="text-muted small">—</span>
                            @endif
                        </td>
                    </tr>
                @empty <tr><td colspan="4" class="text-center py-3 text-muted">ویدیویی برای این اشتراک ثبت نشده است.</td></tr> @endforelse
                </tbody>
            </table></div>
        </div>
    @endif
</div>
@endsection
