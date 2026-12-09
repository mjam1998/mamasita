@extends('front.layout.master')

@section('content')

    <!-- ===== PAGE HERO + SEARCH ===== -->
    <section class="page-hero">
        <div class="container">
            <nav class="page-breadcrumb" aria-label="breadcrumb">
                <a href="{{ route('home') }}">صفحه اصلی</a>
                <i class="bi bi-chevron-left"></i>
                <span>دوره‌های آموزشی</span>
            </nav>

            <h1 class="page-hero-title">دوره‌های ویدیویی ماماسی تا</h1>
            <p class="page-hero-sub">
                مجموعه‌ای از دوره‌های ویدیویی برای آگاهی و آماده‌شدن در مسیر بارداری، زایمان و مادری.
            </p>

            <form method="GET" action="{{ route('front.courses.index') }}" class="courses-search" role="search">
                <div class="courses-search-input">
                    <i class="bi bi-search"></i>
                    <input type="search" name="q" value="{{ $search }}"
                           placeholder="جستجو بر اساس عنوان یا اسلاگ دوره..."
                           aria-label="جستجوی دوره">
                </div>
                <button type="submit" class="btn btn-primary-custom courses-search-btn">
                    <i class="bi bi-search"></i> جستجو
                </button>
                @if($search !== '')
                    <a href="{{ route('front.courses.index') }}" class="courses-search-clear">
                        <i class="bi bi-x-circle"></i> حذف جستجو
                    </a>
                @endif
            </form>
        </div>
    </section>

    <!-- ===== COURSES LIST ===== -->
    <section class="section-courses-list py-5">
        <div class="container">
            <div class="section-header d-flex align-items-center justify-content-between mb-4">
                <div>
                    <h2 class="section-title">
                        {{ $search !== '' ? 'نتایج جستجو' : 'همه دوره‌های ویدیویی' }}
                    </h2>
                    <p class="section-sub">
                        @if($search !== '')
                            {{ number_format($courses->total()) }} دوره برای «{{ $search }}» پیدا شد
                        @else
                            {{ number_format($courses->total()) }} دوره در دسترس است
                        @endif
                    </p>
                </div>
            </div>

            @if($courses->count())
                <div class="courses-grid">
                    @foreach($courses as $course)
                        <div class="course-card">
                            <a class="course-thumb" href="{{ route('front.courses.show', $course->slug) }}">
                                <img src="{{ asset('courses/'.$course->image) }}"
                                     alt="{{ $course->image_alt }}" title="{{ $course->image_title }}"/>
                                <div class="play-btn"><i class="bi bi-play-fill"></i></div>

                                @if($course->discount_amount)
                                    <span class="discount-ribbon">٪{{ $course->discount_percent }} تخفیف</span>
                                @endif
                            </a>

                            <div class="course-body">
                                <h3 class="course-name">
                                    <a href="{{ route('front.courses.show', $course->slug) }}">{{ $course->name }}</a>
                                </h3>

                                <p class="course-meta">
                                    <i class="bi bi-chat-dots"></i>
                                    {{ number_format($course->approved_comments_count) }} نظر
                                </p>

                                @if($course->discount_amount)
                                    <div class="course-price-box">
                                        <span class="price-old">{{ number_format($course->price) }} تومان</span>
                                        <p class="course-price is-discounted">{{ number_format($course->final_price) }} تومان</p>
                                    </div>
                                @else
                                    <p class="course-price">{{ number_format($course->price) }} تومان</p>
                                @endif

                                <a href="{{ route('front.courses.show', $course->slug) }}" class="btn btn-course">
                                    مشاهده دوره
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="mt-5">
                    {{ $courses->links('pagination::bootstrap-5') }}
                </div>
            @else
                <div class="course-empty">
                    <i class="bi bi-search"></i>
                    @if($search !== '')
                        <p class="mb-2">دوره‌ای با عنوان یا اسلاگ «{{ $search }}» پیدا نشد.</p>
                        <a href="{{ route('front.courses.index') }}" class="btn-outline-primary-custom">
                            مشاهده همه دوره‌ها
                        </a>
                    @else
                        <p class="mb-0">در حال حاضر دوره‌ای برای نمایش وجود ندارد.</p>
                    @endif
                </div>
            @endif
        </div>
    </section>

@endsection
