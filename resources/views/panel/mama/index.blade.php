@extends('panel.layout.master')

@section('content')

<div class="panel-page py-3">
    <div class="panel-page__header">
        <div>
            <h4 class="panel-page__title"><i class="bi bi-grid-1x2-fill ms-2"></i>داشبورد ماما</h4>
            <p class="text-muted small mb-0">خلاصه‌ای از درآمد، کیف پول و سفارش‌های شما</p>
        </div>
    </div>

    <div class="dash-grid mb-4">
        <div class="dash-stat">
            <div class="dash-stat__icon green"><i class="bi bi-wallet2"></i></div>
            <div class="dash-stat__copy">
                <span>موجودی قابل برداشت</span>
                <strong>{{ number_format($data['wallet']['available']) }}</strong>
                <small>تومان</small>
            </div>
        </div>

        <div class="dash-stat">
            <div class="dash-stat__icon peach"><i class="bi bi-lock"></i></div>
            <div class="dash-stat__copy">
                <span>موجودی بلوکه‌شده</span>
                <strong>{{ number_format($data['wallet']['blocked']) }}</strong>
                <small>تومان</small>
            </div>
        </div>

        <div class="dash-stat">
            <div class="dash-stat__icon pink"><i class="bi bi-cash-stack"></i></div>
            <div class="dash-stat__copy">
                <span>مجموع درآمد</span>
                <strong>{{ number_format($data['totalEarnings']) }}</strong>
                <small>تومان</small>
            </div>
        </div>

        <div class="dash-stat">
            <div class="dash-stat__icon blue"><i class="bi bi-camera-video"></i></div>
            <div class="dash-stat__copy">
                <span>ویزیت آنلاین</span>
                <strong>{{ number_format($data['onlineVisits']) }}</strong>
                <small>سفارش</small>
            </div>
        </div>

        <div class="dash-stat">
            <div class="dash-stat__icon purple"><i class="bi bi-calendar2-check"></i></div>
            <div class="dash-stat__copy">
                <span>اشتراک ماهانه</span>
                <strong>{{ number_format($data['monthly']) }}</strong>
                <small>سفارش</small>
            </div>
        </div>

        <div class="dash-stat">
            <div class="dash-stat__icon peach"><i class="bi bi-heart-pulse"></i></div>
            <div class="dash-stat__copy">
                <span>ماما همراه</span>
                <strong>{{ number_format($data['doula']) }}</strong>
                <small>سفارش</small>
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
                        <h5 class="mb-0"><i class="bi bi-graph-up-arrow ms-1"></i> درآمد ماهانه</h5>
                        <span class="text-muted small">۶ ماه اخیر</span>
                    </div>
                    <p class="text-muted small">مجموع واریزی‌های کیف پول شما در هر ماه</p>

                    @include('partials.dashboard.bar-chart', ['series' => $data['monthlyEarnings'], 'color' => '#8e44ad'])
                </div>
            </div>
        </div>

        <div class="col-12 col-xl-4">
            <div class="panel-card h-100">
                <div class="panel-card__body">
                    <h5 class="mb-3"><i class="bi bi-link-45deg ms-1"></i> دسترسی سریع</h5>

                    <div class="dash-links">
                        <a href="{{ route('mama.wallet.index') }}">
                            <i class="bi bi-wallet2"></i> کیف پول من
                        </a>
                        <a href="{{ route('mama.wallet.payments') }}">
                            <i class="bi bi-cash-coin"></i> درخواست پرداخت
                        </a>
                        <a href="{{ route('mama.subscriptions.online-visits') }}">
                            <i class="bi bi-camera-video"></i> ویزیت‌های آنلاین
                        </a>
                        <a href="{{ route('mama.subscriptions.monthly') }}">
                            <i class="bi bi-calendar2-check"></i> اشتراک‌های ماهانه
                        </a>
                        <a href="{{ route('mama.subscriptions.doula') }}">
                            <i class="bi bi-heart-pulse"></i> ماما همراه
                        </a>
                        <a href="{{ route('mama.tickets.index') }}">
                            <i class="bi bi-chat-dots"></i> تیکت‌های پشتیبانی
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@endsection
