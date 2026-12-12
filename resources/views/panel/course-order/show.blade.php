@extends('panel.layout.master')

@section('content')
<div class="panel-page py-3">
    <div class="panel-page__header">
        <h4 class="panel-page__title"><i class="bi bi-card-list ms-2"></i>جزئیات سفارش دوره</h4>
        <a href="{{ route('user.course-orders.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-right ms-1"></i>بازگشت به فهرست</a>
    </div>

    <div class="panel-card mb-4">
        <div class="panel-card__body">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
                <div><div class="small text-muted">کد پیگیری سفارش</div><strong class="text-primary" dir="ltr">{{ $order->track_number }}</strong></div>
                <span class="badge bg-light text-dark border px-3 py-2">{{ $order->status->label() }}</span>
            </div>

            <h5 class="mb-3">دوره خریداری‌شده</h5>
            @if($order->course)
                <div class="row g-4 align-items-center">
                    <div class="col-12 col-md-4 col-lg-3">
                        @if($order->course->image)
                            <img src="{{ asset('courses/'.$order->course->image) }}" alt="{{ $order->course->image_alt ?: $order->course->name }}" class="img-fluid w-100 rounded" style="max-height:210px;object-fit:cover">
                        @else
                            <div class="d-flex align-items-center justify-content-center bg-light text-muted rounded" style="height:160px"><i class="bi bi-mortarboard fs-1"></i></div>
                        @endif
                    </div>
                    <div class="col-12 col-md-8 col-lg-9">
                        <div class="mb-3"><div class="small text-muted">عنوان دوره</div><strong class="fs-5">{{ $order->course->name }}</strong></div>
                        <div><div class="small text-muted">اسلاگ در سایت</div><code dir="ltr">{{ $order->course->slug }}</code></div>
                    </div>
                </div>
            @else
                <p class="text-muted mb-0">اطلاعات این دوره دیگر در دسترس نیست.</p>
            @endif
        </div>
    </div>

    <div class="panel-card mb-4">
        <div class="panel-card__body">
            <h5 class="mb-3">اطلاعات سفارش</h5>
            <div class="row g-3">
                <div class="col-12 col-md-4"><div class="small text-muted">مبلغ کل</div><strong>{{ number_format($order->total_price) }} تومان</strong></div>
                <div class="col-12 col-md-4"><div class="small text-muted">تخفیف</div><strong>{{ number_format($order->discount_amount) }} تومان</strong></div>
                <div class="col-12 col-md-4"><div class="small text-muted">مبلغ پرداختی</div><strong>{{ number_format($order->pay_amount) }} تومان</strong></div>
                <div class="col-12 col-md-4"><div class="small text-muted">تاریخ سفارش</div><strong>{{ \Morilog\Jalali\Jalalian::fromDateTime($order->created_at)->format('Y/m/d H:i') }}</strong></div>
            </div>
        </div>
    </div>

    @if($order->status === \App\Enums\CourseOrderStatus::PayWaiting)
        <div class="panel-card mb-4">
            <div class="panel-card__body d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div>
                    <strong class="d-block">این سفارش در انتظار پرداخت است.</strong>
                    <span class="text-muted small">با تکمیل پرداخت، کلید دسترسی اسپات پلیر برای شما صادر می‌شود.</span>
                </div>
                <form method="POST" action="{{ route('user.course-orders.pay', $order) }}">
                    @csrf
                    <button type="submit" class="btn btn-theme-primary"><i class="bi bi-credit-card ms-1"></i>پرداخت و فعال‌سازی</button>
                </form>
            </div>
        </div>
    @endif

    @if($order->status === \App\Enums\CourseOrderStatus::Completed)
        <div class="panel-card">
            <div class="panel-card__body">
                <h5 class="mb-3"><i class="bi bi-key ms-2"></i>لایسنس Spot Player</h5>
                @if($order->spotPlayerLicence)
                    <div class="row g-3">
                        <div class="col-12 col-md-6"><div class="small text-muted">کلید Spot Player</div><code dir="ltr" class="user-select-all">{{ $order->spotPlayerLicence->spot_key }}</code></div>
                        @if($order->spotPlayerLicence->spot_url)
                            <div class="col-12 col-md-6"><div class="small text-muted">لینک دسترسی</div><a href="{{ $order->spotPlayerLicence->spot_url }}" target="_blank" rel="noopener noreferrer" dir="ltr">{{ $order->spotPlayerLicence->spot_url }}</a></div>
                        @endif
                    </div>
                @else
                    <p class="text-muted mb-0">لایسنس برای این سفارش ثبت نشده است. در صورت نیاز با پشتیبانی تماس بگیرید.</p>
                @endif
            </div>
        </div>
    @endif
</div>
@endsection
