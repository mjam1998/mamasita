@extends('admin.layout.master')

@php
    $donutParts = [];
    $cursor = 0;
    foreach ($data['salesByType'] as $item) {
        $next = $cursor + $item['percent'];
        $donutParts[] = $item['color'].' '.$cursor.'% '.$next.'%';
        $cursor = $next;
    }
    $donutGradient = $donutParts ? 'conic-gradient('.implode(', ', $donutParts).')' : '#f3e3ec';
@endphp

@section('content')

    <div id="dashboardPage">
        <section class="welcome-row">
            <div>
                <p class="eyebrow">{{ jdate(now())->format('Y/m/d') }}</p>
                <h1>سلام {{ auth()->user()->first_name.' '.auth()->user()->last_name }}، روزت بخیر!</h1>
                <p>اینجا می‌توانی خلاصه‌ای از وضعیت فروش، درآمد و کاربران ماماسیتا را ببینی.</p>
            </div>
            <a href="{{ route('admin.courses.create') }}" class="primary-button" style="text-decoration:none;">
                <i class="bi bi-plus-lg"></i> افزودن دوره جدید
            </a>
        </section>

        <section class="row g-3 g-xl-4 mb-4">
            <div class="col-12 col-sm-6 col-xl-3">
                <article class="stat-card">
                    <div class="stat-icon pink"><i class="bi bi-wallet2"></i></div>
                    <div class="stat-copy">
                        <span>فروش کل</span>
                        <strong>{{ number_format($data['totalSales']) }}</strong>
                        <small>تومان</small>
                    </div>
                </article>
            </div>
            <div class="col-12 col-sm-6 col-xl-3">
                <article class="stat-card">
                    <div class="stat-icon green"><i class="bi bi-graph-up-arrow"></i></div>
                    <div class="stat-copy">
                        <span>درآمد خالص سایت</span>
                        <strong>{{ number_format($data['totalRevenue']) }}</strong>
                        <small>تومان</small>
                    </div>
                </article>
            </div>
            <div class="col-12 col-sm-6 col-xl-3">
                <article class="stat-card">
                    <div class="stat-icon blue"><i class="bi bi-person-check"></i></div>
                    <div class="stat-copy">
                        <span>کاربران</span>
                        <strong>{{ number_format($data['usersCount']) }}</strong>
                        <small>نفر</small>
                    </div>
                </article>
            </div>
            <div class="col-12 col-sm-6 col-xl-3">
                <article class="stat-card">
                    <div class="stat-icon purple"><i class="bi bi-bag-check"></i></div>
                    <div class="stat-copy">
                        <span>سفارش‌ها</span>
                        <strong>{{ number_format($data['ordersCount']) }}</strong>
                        <small>سفارش</small>
                    </div>
                </article>
            </div>
        </section>

        <section class="dash-grid mb-4">
            <div class="dash-stat">
                <div class="dash-stat__icon pink"><i class="bi bi-camera-video"></i></div>
                <div class="dash-stat__copy">
                    <span>ویزیت آنلاین</span>
                    <strong>{{ number_format($data['counts']['online_visits']) }}</strong>
                    <small>سفارش</small>
                </div>
            </div>
            <div class="dash-stat">
                <div class="dash-stat__icon purple"><i class="bi bi-calendar2-check"></i></div>
                <div class="dash-stat__copy">
                    <span>اشتراک ماهانه</span>
                    <strong>{{ number_format($data['counts']['monthly']) }}</strong>
                    <small>سفارش</small>
                </div>
            </div>
            <div class="dash-stat">
                <div class="dash-stat__icon peach"><i class="bi bi-heart-pulse"></i></div>
                <div class="dash-stat__copy">
                    <span>ماما همراه</span>
                    <strong>{{ number_format($data['counts']['doula']) }}</strong>
                    <small>سفارش</small>
                </div>
            </div>
            <div class="dash-stat">
                <div class="dash-stat__icon blue"><i class="bi bi-mortarboard"></i></div>
                <div class="dash-stat__copy">
                    <span>دوره ویدیویی</span>
                    <strong>{{ number_format($data['counts']['courses']) }}</strong>
                    <small>سفارش</small>
                </div>
            </div>
        </section>

        <section class="row g-3 g-xl-4 mb-4">
            <div class="col-12 col-xl-8">
                <article class="panel chart-panel">
                    <div class="panel-header">
                        <div>
                            <h2>فروش روزانه</h2>
                            <p>مبلغ پرداخت‌های موفق ۳۰ روز اخیر</p>
                        </div>
                    </div>
                    <div class="chart-summary">
                        <strong>{{ number_format($data['totalSales']) }}</strong>
                        <span>تومان فروش کل</span>
                    </div>
                    @include('partials.dashboard.bar-chart', ['series' => $data['dailySales'], 'color' => '#c0396e'])
                </article>
            </div>

            <div class="col-12 col-xl-4">
                <article class="panel category-panel">
                    <div class="panel-header">
                        <div>
                            <h2>دسته‌بندی فروش</h2>
                            <p>تفکیک فروش بر اساس نوع خدمت</p>
                        </div>
                    </div>

                    <div class="donut-wrap">
                        <div class="donut-chart" style="background: {{ $donutGradient }};">
                            <div>
                                <strong>{{ number_format($data['totalSales']) }}</strong>
                                <span>تومان</span>
                            </div>
                        </div>
                    </div>

                    <div class="category-list">
                        @foreach($data['salesByType'] as $item)
                            <div>
                                <span><i class="dot" style="background: {{ $item['color'] }};"></i>{{ $item['label'] }}</span>
                                <strong>{{ number_format($item['amount']) }} <small class="text-muted">({{ number_format($item['orders']) }})</small></strong>
                            </div>
                        @endforeach
                    </div>
                </article>
            </div>
        </section>

        <section class="row g-3 g-xl-4">
            <div class="col-12 col-xl-7">
                <article class="panel chart-panel">
                    <div class="panel-header">
                        <div>
                            <h2>درآمد سایت - ماهانه</h2>
                            <p>سهم سایت ۱۲ ماه اخیر (PlatformRevenue)</p>
                        </div>
                    </div>
                    @include('partials.dashboard.bar-chart', ['series' => $data['monthlyRevenue'], 'color' => '#8e44ad'])
                </article>
            </div>

            <div class="col-12 col-xl-5">
                <article class="panel chart-panel">
                    <div class="panel-header">
                        <div>
                            <h2>درآمد سایت - سالانه</h2>
                            <p>سهم سایت ۵ سال اخیر</p>
                        </div>
                    </div>
                    @include('partials.dashboard.bar-chart', ['series' => $data['yearlyRevenue'], 'color' => '#df8d54'])
                </article>
            </div>
        </section>
    </div>

@endsection
