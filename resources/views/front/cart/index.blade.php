@extends('front.layout.master')

@section('content')

    <section class="page-hero">
        <div class="container">
            <nav class="page-breadcrumb" aria-label="breadcrumb">
                <a href="{{ route('home') }}">صفحه اصلی</a>
                <i class="bi bi-chevron-left"></i>
                <span>سبد خرید</span>
            </nav>

            <h1 class="page-hero-title">سبد خرید</h1>
            <p class="page-hero-sub">سفارش خود را بررسی و برای پرداخت آماده کنید.</p>
        </div>
    </section>

    <section class="section-course-detail py-5">
        <div class="container">
            @if(session('error'))
                <div class="alert alert-danger">{{ session('error') }}</div>
            @endif
            @if(session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif

            @if($item)
                <div class="row g-4">
                    <div class="col-12 col-lg-8">
                        <div class="course-panel">
                            <h2 class="course-panel-title">
                                <i class="bi bi-bag-heart"></i> اقلام سبد خرید
                            </h2>

                            <div class="d-flex align-items-center gap-3 flex-wrap flex-sm-nowrap">
                                <img src="{{ $item['image'] }}" alt="{{ $item['title'] }}"
                                     style="width:72px;height:72px;border-radius:50%;object-fit:cover;">

                                <div class="flex-grow-1">
                                    <strong class="d-block">{{ $item['title'] }}</strong>
                                    <span class="text-muted small">{{ $item['subtitle'] }}</span>
                                </div>

                                <div class="text-center">
                                    @if($item['base'] !== null)
                                        @if(($item['discount'] ?? 0) > 0)
                                            <span class="price-old d-block">{{ number_format($item['base']) }} تومان</span>
                                        @endif
                                        <strong class="course-detail-price-final">{{ number_format($item['final']) }} تومان</strong>
                                    @else
                                        <span class="text-muted small">قیمت نامشخص</span>
                                    @endif
                                </div>

                                <form method="POST" action="{{ $item['removeRoute'] }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-outline-danger btn-sm" title="حذف از سبد">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <div class="col-12 col-lg-4">
                        <div class="course-panel course-panel--sticky">
                            <h2 class="course-panel-title">
                                <i class="bi bi-receipt"></i> خلاصه سفارش
                            </h2>

                            <div class="d-flex justify-content-between mb-2">
                                <span class="text-muted">مبلغ کل</span>
                                <span>{{ $item['base'] !== null ? number_format($item['base']) : '—' }} تومان</span>
                            </div>
                            @if(($item['discount'] ?? 0) > 0)
                                <div class="d-flex justify-content-between mb-2 text-success">
                                    <span>تخفیف</span>
                                    <span>{{ number_format($item['discount']) }} تومان</span>
                                </div>
                            @endif
                            <hr>
                            <div class="d-flex justify-content-between mb-3">
                                <strong>مبلغ قابل پرداخت</strong>
                                <strong class="course-detail-price-final">
                                    {{ $item['final'] !== null ? number_format($item['final']) : '—' }} تومان
                                </strong>
                            </div>

                            @if($item['payable'])
                                <form method="POST" action="{{ $item['checkoutRoute'] }}">
                                    @csrf
                                    <button type="submit" class="btn-buy-course">
                                        <i class="bi bi-credit-card"></i> پرداخت و تکمیل خرید
                                    </button>
                                </form>
                            @else
                                <button type="button" class="btn-buy-course" disabled>
                                    قیمت این محصول تعیین نشده است
                                </button>
                            @endif
                        </div>
                    </div>
                </div>
            @else
                <div class="course-empty">
                    <i class="bi bi-bag-x"></i>
                    <p class="mb-3">سبد خرید شما خالی است.</p>
                    <div class="d-flex gap-2 justify-content-center flex-wrap">
                        <a href="{{ route('front.online-visits.index') }}" class="btn-outline-primary-custom">
                            ماماهای ویزیت آنلاین
                        </a>
                        <a href="{{ route('front.monthly-mamas.index') }}" class="btn-outline-primary-custom">
                            ماماهای اشتراک ماهانه
                        </a>
                        <a href="{{ route('front.courses.index') }}" class="btn-outline-primary-custom">
                            دوره‌های آموزشی
                        </a>
                    </div>
                </div>
            @endif
        </div>
    </section>

@endsection
