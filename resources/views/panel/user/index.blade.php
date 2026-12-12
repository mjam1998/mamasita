@extends('panel.layout.master')

@section('content')

<div class="panel-page py-3">
    <div class="panel-page__header">
        <div>
            <h4 class="panel-page__title"><i class="bi bi-grid-1x2-fill ms-2"></i>داشبورد من</h4>
            <p class="text-muted small mb-0">خلاصه‌ای از خریدها و خدمات شما در ماماسیتا</p>
        </div>
    </div>

    <div class="dash-grid mb-4">
        <div class="dash-stat">
            <div class="dash-stat__icon pink"><i class="bi bi-wallet2"></i></div>
            <div class="dash-stat__copy">
                <span>مجموع پرداخت‌ها</span>
                <strong>{{ number_format($data['totalPaid']) }}</strong>
                <small>تومان</small>
            </div>
        </div>

        <div class="dash-stat">
            <div class="dash-stat__icon blue"><i class="bi bi-camera-video"></i></div>
            <div class="dash-stat__copy">
                <span>ویزیت آنلاین</span>
                <strong>{{ number_format($data['onlineVisits']['active']) }}</strong>
                <small>فعال از {{ number_format($data['onlineVisits']['total']) }} سفارش</small>
            </div>
        </div>

        <div class="dash-stat">
            <div class="dash-stat__icon purple"><i class="bi bi-calendar2-check"></i></div>
            <div class="dash-stat__copy">
                <span>اشتراک ماهانه</span>
                <strong>{{ number_format($data['monthly']['active']) }}</strong>
                <small>فعال از {{ number_format($data['monthly']['total']) }} سفارش</small>
            </div>
        </div>

        <div class="dash-stat">
            <div class="dash-stat__icon peach"><i class="bi bi-heart-pulse"></i></div>
            <div class="dash-stat__copy">
                <span>ماما همراه</span>
                <strong>{{ number_format($data['doula']['in_progress']) }}</strong>
                <small>{{ number_format($data['doula']['completed']) }} تکمیل‌شده</small>
            </div>
        </div>

        <div class="dash-stat">
            <div class="dash-stat__icon green"><i class="bi bi-mortarboard"></i></div>
            <div class="dash-stat__copy">
                <span>دوره‌های من</span>
                <strong>{{ number_format($data['courseOrders']['completed']) }}</strong>
                <small>{{ number_format($data['courseOrders']['waiting']) }} در انتظار پرداخت</small>
            </div>
        </div>

        <div class="dash-stat">
            <div class="dash-stat__icon pink"><i class="bi bi-chat-dots"></i></div>
            <div class="dash-stat__copy">
                <span>تیکت‌های باز</span>
                <strong>{{ number_format($data['openTickets']) }}</strong>
                <small>تیکت پشتیبانی</small>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-12 col-xl-8">
            <div class="panel-card h-100">
                <div class="panel-card__body">
                    <div class="d-flex align-items-center justify-content-between mb-1">
                        <h5 class="mb-0"><i class="bi bi-graph-up-arrow ms-1"></i> هزینه‌های من</h5>
                        <span class="text-muted small">۶ ماه اخیر</span>
                    </div>
                    <p class="text-muted small">مجموع پرداخت‌های موفق شما در هر ماه</p>

                    @include('partials.dashboard.bar-chart', ['series' => $data['monthlySpending'], 'color' => '#c0396e'])
                </div>
            </div>
        </div>

        <div class="col-12 col-xl-4">
            <div class="panel-card h-100">
                <div class="panel-card__body">
                    <h5 class="mb-3"><i class="bi bi-link-45deg ms-1"></i> دسترسی سریع</h5>

                    <div class="dash-links">
                        <a href="{{ route('user.subscriptions.online-visits') }}">
                            <i class="bi bi-camera-video"></i> ویزیت آنلاین من
                        </a>
                        <a href="{{ route('user.subscriptions.monthly') }}">
                            <i class="bi bi-calendar2-check"></i> اشتراک ماهانه من
                        </a>
                        <a href="{{ route('user.subscriptions.doula') }}">
                            <i class="bi bi-heart-pulse"></i> ماما همراه من
                        </a>
                        <a href="{{ route('user.course-orders.index') }}">
                            <i class="bi bi-mortarboard"></i> دوره‌های من
                        </a>
                        <a href="{{ route('user.pays.index') }}">
                            <i class="bi bi-receipt-cutoff"></i> پرداخت‌های من
                        </a>
                        <a href="{{ route('user.tickets.index') }}">
                            <i class="bi bi-chat-dots"></i> تیکت‌های پشتیبانی
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@endsection
