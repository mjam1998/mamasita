@extends('front.layout.master')

@section('content')

    <!-- ===== PAGE HERO + SEARCH ===== -->
    <section class="page-hero">
        <div class="container">
            <nav class="page-breadcrumb" aria-label="breadcrumb">
                <a href="{{ route('home') }}">صفحه اصلی</a>
                <i class="bi bi-chevron-left"></i>
                <span>وبلاگ</span>
            </nav>

            <h1 class="page-hero-title">وبلاگ ماماسیتا</h1>
            <p class="page-hero-sub">
                مقالات آموزشی و کاربردی درباره بارداری، زایمان و مراقبت از نوزاد.
            </p>

            <form method="GET" action="{{ route('front.blogs.index') }}" class="courses-search" role="search">
                <div class="courses-search-input">
                    <i class="bi bi-search"></i>
                    <input type="search" name="q" value="{{ $search }}"
                           placeholder="جست‌وجو در عنوان مقالات..."
                           aria-label="جست‌وجوی مقاله">
                </div>
                <button type="submit" class="btn btn-primary-custom courses-search-btn">
                    <i class="bi bi-search"></i> جست‌وجو
                </button>
                @if($search !== '')
                    <a href="{{ route('front.blogs.index') }}" class="courses-search-clear">
                        <i class="bi bi-x-circle"></i> حذف جست‌وجو
                    </a>
                @endif
            </form>
        </div>
    </section>

    <!-- ===== BLOGS LIST ===== -->
    <section class="section-courses-list py-5">
        <div class="container">
            <div class="section-header d-flex align-items-center justify-content-between mb-4">
                <div>
                    <h2 class="section-title">
                        {{ $search !== '' ? 'نتایج جست‌وجو' : 'همه مقالات' }}
                    </h2>
                    <p class="section-sub">
                        @if($search !== '')
                            {{ number_format($blogs->total()) }} مقاله برای «{{ $search }}» پیدا شد
                        @else
                            {{ number_format($blogs->total()) }} مقاله منتشر شده است
                        @endif
                    </p>
                </div>
            </div>

            @if($blogs->count())
                <div class="blogs-grid">
                    @foreach($blogs as $blog)
                        <a href="{{ route('front.blogs.show', $blog->slug) }}" class="blog-card">
                            <div class="blog-thumb">
                                <img src="{{ asset('blogs/'.$blog->image) }}"
                                     alt="{{ $blog->image_alt ?: $blog->title }}"
                                     title="{{ $blog->image_title }}"/>
                            </div>
                            <div class="blog-body">
                                <h3 class="blog-title">{{ $blog->title }}</h3>
                                <p class="blog-date">
                                    <i class="bi bi-calendar3"></i>
                                    {{ jdate($blog->created_at)->format('Y/m/d') }}
                                </p>
                                <p class="blog-excerpt">
                                    {{ \Illuminate\Support\Str::limit(trim(strip_tags($blog->description)), 90) }}
                                </p>
                            </div>
                        </a>
                    @endforeach
                </div>

                <div class="mt-5">
                    {{ $blogs->links('pagination::bootstrap-5') }}
                </div>
            @else
                <div class="course-empty">
                    <i class="bi bi-search"></i>
                    @if($search !== '')
                        <p class="mb-2">مقاله‌ای با عنوان «{{ $search }}» پیدا نشد.</p>
                        <a href="{{ route('front.blogs.index') }}" class="btn-outline-primary-custom">
                            مشاهده همه مقالات
                        </a>
                    @else
                        <p class="mb-0">در حال حاضر مقاله‌ای برای نمایش وجود ندارد.</p>
                    @endif
                </div>
            @endif
        </div>
    </section>

@endsection
