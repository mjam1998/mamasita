@extends('front.layout.master')

@section('content')

    <section class="page-hero">
        <div class="container">
            <nav class="page-breadcrumb" aria-label="breadcrumb">
                <a href="{{ route('home') }}">صفحه اصلی</a>
                <i class="bi bi-chevron-left"></i>
                <span>نتیجه پرداخت</span>
            </nav>

            <h1 class="page-hero-title">پرداخت ناموفق بود</h1>
            <p class="page-hero-sub">تراکنش شما تکمیل نشد. در صورت کسر مبلغ، طی ۷۲ ساعت به حساب شما بازمی‌گردد.</p>
        </div>
    </section>

    <section class="section-course-detail py-5">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-12 col-lg-8">
                    <div class="course-panel text-center">
                        <i class="bi bi-x-circle-fill" style="font-size:3rem;color:#dc3545;"></i>

                        <p class="mt-3 mb-2">پرداخت انجام نشد یا توسط شما لغو شد.</p>

                        @if(request()->query('track'))
                            <p class="text-muted small">
                                کد پیگیری سفارش:
                                <span dir="ltr" class="fw-bold">{{ request()->query('track') }}</span>
                            </p>
                        @endif

                        <div class="d-flex justify-content-center gap-2 flex-wrap mt-4">
                            <a href="{{ route('front.online-visits.index') }}" class="btn btn-primary-custom">
                                <i class="bi bi-arrow-repeat"></i> تلاش دوباره
                            </a>
                            <a href="{{ route('home') }}" class="btn btn-outline-secondary">
                                بازگشت به صفحه اصلی
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

@endsection
