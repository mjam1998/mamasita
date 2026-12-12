@extends('front.layout.master')

@section('content')

    <section class="page-hero">
        <div class="container">
            <nav class="page-breadcrumb" aria-label="breadcrumb">
                <a href="{{ route('home') }}">صفحه اصلی</a>
                <i class="bi bi-chevron-left"></i>
                <span>نتیجه پرداخت</span>
            </nav>

            <h1 class="page-hero-title">پرداخت با موفقیت انجام شد</h1>
            <p class="page-hero-sub">دوره ویدیویی شما فعال شد و کلید دسترسی اسپات پلیر در ادامه نمایش داده شده است.</p>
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

                        <p class="fs-4 fw-bold text-primary" dir="ltr">{{ $courseOrder->track_number }}</p>

                        @if($courseOrder->successfulUserPay?->bank_ref_number)
                            <p class="text-muted small mb-0">
                                شماره مرجع بانکی:
                                <span dir="ltr">{{ $courseOrder->successfulUserPay->bank_ref_number }}</span>
                            </p>
                        @endif

                        <div class="d-flex justify-content-center gap-4 flex-wrap my-3">
                            <div>
                                <span class="text-muted d-block small">دوره</span>
                                <strong>{{ $courseOrder->course?->name ?? 'دوره' }}</strong>
                            </div>
                            <div>
                                <span class="text-muted d-block small">مبلغ پرداخت‌شده</span>
                                <strong>{{ number_format((int) $courseOrder->pay_amount) }} تومان</strong>
                            </div>
                        </div>

                        <hr>

                        @if($courseOrder->spotPlayerLicence)
                            <h5 class="mb-3"><i class="bi bi-key ms-2"></i> کلید دسترسی اسپات پلیر</h5>

                            <div class="d-flex justify-content-center">
                                <code dir="ltr" class="user-select-all fs-6 d-inline-block p-2 rounded bg-light border">{{ $courseOrder->spotPlayerLicence->spot_key }}</code>
                            </div>

                            <p class="text-muted small mt-3 mb-0">
                                این کلید را در نرم‌افزار اسپات پلیر وارد کنید تا به ویدیوهای دوره دسترسی داشته باشید.
                            </p>

                            @if($courseOrder->spotPlayerLicence->spot_url)
                                <div class="mt-3">
                                    <a href="{{ $courseOrder->spotPlayerLicence->spot_url }}" target="_blank" rel="noopener noreferrer" class="btn btn-outline-primary-custom" dir="ltr">
                                        <i class="bi bi-box-arrow-up-right"></i> لینک پخش دوره
                                    </a>
                                </div>
                            @endif
                        @else
                            <div class="alert alert-warning mb-0">
                                پرداخت شما ثبت شد، اما کلید دسترسی هنوز صادر نشده است. تیم پشتیبانی به‌زودی لایسنس شما را فعال می‌کند و از بخش سفارش‌های دوره قابل مشاهده خواهد بود.
                            </div>
                        @endif

                        <div class="d-flex justify-content-center gap-2 flex-wrap mt-4">
                            <a href="{{ route('user.course-orders.show', $courseOrder) }}" class="btn btn-primary-custom">
                                <i class="bi bi-list-check"></i> مشاهده سفارش من
                            </a>
                            <a href="{{ route('front.courses.index') }}" class="btn btn-outline-secondary">
                                بازگشت به دوره‌ها
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

@endsection
