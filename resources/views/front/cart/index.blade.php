@extends('front.layout.master')

@php
    $mamaUser = $mamaType?->user;
    $mamaName = trim(($mamaUser->first_name ?? '').' '.($mamaUser->last_name ?? '')) ?: 'ماما';
    $mamaAvatar = $mamaUser?->mamaInformation?->image;
    $mamaAvatarUrl = $mamaAvatar
        ? asset('mamas/images/'.$mamaAvatar)
        : asset('front/assets/img/mom.png');
@endphp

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

            @if($mamaType)
                <div class="row g-4">
                    <div class="col-12 col-lg-8">
                        <div class="course-panel">
                            <h2 class="course-panel-title">
                                <i class="bi bi-bag-heart"></i> اقلام سبد خرید
                            </h2>

                            <div class="d-flex align-items-center gap-3 flex-wrap flex-sm-nowrap">
                                <img src="{{ $mamaAvatarUrl }}" alt="{{ $mamaName }}"
                                     style="width:72px;height:72px;border-radius:50%;object-fit:cover;">

                                <div class="flex-grow-1">
                                    <strong class="d-block">ویزیت آنلاین با {{ $mamaName }}</strong>
                                    <span class="text-muted small">مشاوره آنلاین و پاسخ به سوالات بارداری</span>
                                </div>

                                <div class="text-center">
                                    @if($plan)
                                        @if(($plan->discount_amount ?? 0) > 0)
                                            <span class="price-old d-block">{{ number_format($plan->price) }} تومان</span>
                                        @endif
                                        <strong class="course-detail-price-final">{{ number_format($finalPrice) }} تومان</strong>
                                    @else
                                        <span class="text-muted small">قیمت نامشخص</span>
                                    @endif
                                </div>

                                <form method="POST" action="{{ route('front.cart.online-visits.destroy') }}">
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
                                <span>{{ $plan ? number_format($plan->price) : '—' }} تومان</span>
                            </div>
                            @if($plan && ($plan->discount_amount ?? 0) > 0)
                                <div class="d-flex justify-content-between mb-2 text-success">
                                    <span>تخفیف</span>
                                    <span>{{ number_format($plan->discount_amount) }} تومان</span>
                                </div>
                            @endif
                            <hr>
                            <div class="d-flex justify-content-between mb-3">
                                <strong>مبلغ قابل پرداخت</strong>
                                <strong class="course-detail-price-final">
                                    {{ $plan ? number_format($finalPrice) : '—' }} تومان
                                </strong>
                            </div>

                            @if($plan)
                                <form method="POST" action="{{ route('front.cart.checkout') }}">
                                    @csrf
                                    <button type="submit" class="btn-buy-course">
                                        <i class="bi bi-credit-card"></i> پرداخت و تکمیل خرید
                                    </button>
                                </form>
                            @else
                                <button type="button" class="btn-buy-course" disabled>
                                    قیمت ویزیت آنلاین تعیین نشده است
                                </button>
                            @endif
                        </div>
                    </div>
                </div>
            @else
                <div class="course-empty">
                    <i class="bi bi-bag-x"></i>
                    <p class="mb-3">سبد خرید شما خالی است.</p>
                    <a href="{{ route('front.online-visits.index') }}" class="btn-outline-primary-custom">
                        مشاهده ماماهای ویزیت آنلاین
                    </a>
                </div>
            @endif
        </div>
    </section>

@endsection
