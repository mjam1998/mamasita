@extends('front.layout.master')

@php
    $mamaName = trim(($doulaSubscription->mama?->first_name ?? '').' '.($doulaSubscription->mama?->last_name ?? '')) ?: 'ماما';
@endphp

@section('content')

    <section class="page-hero">
        <div class="container">
            <nav class="page-breadcrumb" aria-label="breadcrumb">
                <a href="{{ route('home') }}">صفحه اصلی</a>
                <i class="bi bi-chevron-left"></i>
                <span>نتیجه پرداخت</span>
            </nav>

            <h1 class="page-hero-title">پرداخت با موفقیت انجام شد</h1>
            <p class="page-hero-sub">اشتراک ماما همراه زایمان شما ثبت شد و درخواست برای ماما ارسال گردید.</p>
        </div>
    </section>

    <section class="section-course-detail py-5">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-12 col-lg-8">
                    <div class="course-panel text-center">
                        <i class="bi bi-check-circle-fill" style="font-size:3rem;color:#28a745;"></i>

                        <h2 class="course-panel-title justify-content-center mt-3">
                            <i class="bi bi-receipt-cutoff"></i> کد پیگیری شما
                        </h2>

                        <p class="fs-4 fw-bold text-primary" dir="ltr">{{ $doulaSubscription->track_number }}</p>

                        @if($doulaSubscription->successfulUserPay?->bank_ref_number)
                            <p class="text-muted small mb-0">
                                شماره مرجع بانکی:
                                <span dir="ltr">{{ $doulaSubscription->successfulUserPay->bank_ref_number }}</span>
                            </p>
                        @endif

                        <div class="d-flex justify-content-center gap-4 flex-wrap my-3">
                            <div>
                                <span class="text-muted d-block small">ماما</span>
                                <strong>{{ $mamaName }}</strong>
                            </div>
                            <div>
                                <span class="text-muted d-block small">مبلغ پرداخت‌شده</span>
                                <strong>{{ number_format((int) $doulaSubscription->pay_amount) }} تومان</strong>
                            </div>
                            <div>
                                <span class="text-muted d-block small">تاریخ زایمان</span>
                                <strong>{{ $doulaSubscription->doula_date ? \Morilog\Jalali\Jalalian::fromDateTime($doulaSubscription->doula_date)->format('Y/m/d') : '—' }}</strong>
                            </div>
                        </div>

                        <div class="row g-3 text-start mt-2">
                            <div class="col-12 col-md-6">
                                <span class="text-muted d-block small">استان و شهر</span>
                                <strong>{{ $doulaSubscription->province?->name ?? '—' }}، {{ $doulaSubscription->city?->name ?? '—' }}</strong>
                            </div>
                            <div class="col-12 col-md-6">
                                <span class="text-muted d-block small">آدرس</span>
                                <strong>{{ $doulaSubscription->address ?? '—' }}</strong>
                            </div>
                        </div>

                        <div class="d-flex justify-content-center gap-2 flex-wrap mt-4">
                            <a href="{{ route('user.subscriptions.doula') }}" class="btn btn-primary-custom">
                                <i class="bi bi-list-check"></i> اشتراک‌های ماما همراه من
                            </a>
                            <a href="{{ route('front.doula-mamas.index') }}" class="btn btn-outline-secondary">
                                بازگشت به لیست ماماها
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

@endsection
