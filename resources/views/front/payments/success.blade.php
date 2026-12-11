@extends('front.layout.master')

@php
    $mamaName = trim(($onlineVisit->mama?->first_name ?? '').' '.($onlineVisit->mama?->last_name ?? '')) ?: 'ماما';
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
            <p class="page-hero-sub">ویزیت آنلاین شما ثبت شد و تیکت گفتگو با ماما ایجاد گردید.</p>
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

                        <p class="fs-4 fw-bold text-primary" dir="ltr">{{ $onlineVisit->track_number }}</p>

                        @if($onlineVisit->successfulUserPay?->bank_ref_number)
                            <p class="text-muted small mb-0">
                                شماره مرجع بانکی:
                                <span dir="ltr">{{ $onlineVisit->successfulUserPay->bank_ref_number }}</span>
                            </p>
                        @endif

                        <div class="d-flex justify-content-center gap-4 flex-wrap my-3">
                            <div>
                                <span class="text-muted d-block small">ماما</span>
                                <strong>{{ $mamaName }}</strong>
                            </div>
                            <div>
                                <span class="text-muted d-block small">مبلغ پرداخت‌شده</span>
                                <strong>{{ number_format((int) $onlineVisit->pay_amount) }} تومان</strong>
                            </div>
                            <div>
                                <span class="text-muted d-block small">تاریخ</span>
                                <strong>{{ jdate($onlineVisit->updated_at)->format('Y/m/d') }}</strong>
                            </div>
                        </div>

                        <div class="d-flex justify-content-center gap-2 flex-wrap mt-4">
                            @if($onlineVisit->ticket)
                                <a href="{{ route('user.tickets.show', $onlineVisit->ticket) }}" class="btn btn-primary-custom">
                                    <i class="bi bi-chat-dots"></i> ورود به گفتگو با ماما
                                </a>
                            @endif
                            <a href="{{ route('user.subscriptions.online-visits') }}" class="btn btn-outline-primary-custom">
                                <i class="bi bi-list-check"></i> ویزیت‌های آنلاین من
                            </a>
                            <a href="{{ route('front.online-visits.index') }}" class="btn btn-outline-secondary">
                                بازگشت به لیست ماماها
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

@endsection
