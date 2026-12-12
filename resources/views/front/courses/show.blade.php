@extends('front.layout.master')

@section('content')

    <!-- ===== COURSE DETAIL HERO ===== -->
    <section class="page-hero course-detail-hero">
        <div class="container">
            <nav class="page-breadcrumb" aria-label="breadcrumb">
                <a href="{{ route('home') }}">صفحه اصلی</a>
                <i class="bi bi-chevron-left"></i>
                <a href="{{ route('front.courses.index') }}">دوره‌های آموزشی</a>
                <i class="bi bi-chevron-left"></i>
                <span>{{ $course->name }}</span>
            </nav>

            <div class="row g-4 align-items-center">
                <div class="col-12 col-lg-6">
                    <div class="course-detail-thumb">
                        <img src="{{ asset('courses/'.$course->image) }}"
                             alt="{{ $course->image_alt }}" title="{{ $course->image_title }}"/>
                        <div class="play-btn"><i class="bi bi-play-fill"></i></div>

                        @if($course->discount_amount)
                            <span class="discount-ribbon">٪{{ $course->discount_percent }} تخفیف</span>
                        @endif
                    </div>
                </div>

                <div class="col-12 col-lg-6">
                    <h1 class="course-detail-title">{{ $course->name }}</h1>

                    <div class="course-detail-rating">
                        @if($commentsCount > 0)
                            <span class="course-detail-stars">
                                <i class="bi bi-star-fill"></i>
                                {{ number_format($ratingAverage, 1) }}
                            </span>
                            <span class="course-detail-rating-count">
                                از {{ number_format($commentsCount) }} نظر ثبت‌شده
                            </span>
                        @else
                            <span class="course-detail-rating-count">هنوز نظری برای این دوره ثبت نشده است.</span>
                        @endif
                    </div>

                    <div class="course-detail-price">
                        @if($course->discount_amount)
                            <span class="price-old">{{ number_format($course->price) }} تومان</span>
                            <span class="course-detail-price-final">
                                {{ number_format($course->final_price) }} تومان
                            </span>
                            <span class="course-detail-price-badge">٪{{ $course->discount_percent }} تخفیف</span>
                        @else
                            <span class="course-detail-price-final">{{ number_format($course->price) }} تومان</span>
                        @endif
                    </div>

                    @auth
                        <form method="POST" action="{{ route('front.cart.courses.store', $course) }}">
                            @csrf
                            <button type="submit" class="btn-buy-course">
                                <i class="bi bi-cart-plus"></i> افزودن به سبد خرید
                            </button>
                        </form>
                    @else
                        <a href="{{ route('login') }}" class="btn-buy-course text-decoration-none d-inline-block">
                            <i class="bi bi-cart-plus"></i> افزودن به سبد خرید
                        </a>
                    @endauth
                </div>
            </div>
        </div>
    </section>

    <!-- ===== COURSE CONTENT ===== -->
    <section class="section-course-detail py-5">
        <div class="container">
            <div class="row g-4">
                <div class="col-12 col-lg-8">
                    {{-- توضیحات --}}
                    <div class="course-panel">
                        <h2 class="course-panel-title">
                            <i class="bi bi-file-text"></i> توضیحات دوره
                        </h2>

                        @if(filled($course->description))
                            <div class="course-description">
                                {!! $course->description !!}
                            </div>
                        @else
                            <p class="text-muted mb-0">توضیحی برای این دوره ثبت نشده است.</p>
                        @endif
                    </div>

                    {{-- ویدیوهای رایگان دوره --}}
                    @if($freeVideos->count())
                        <div class="course-panel">
                            <h2 class="course-panel-title">
                                <i class="bi bi-play-btn"></i> ویدیوهای رایگان
                                <span class="course-panel-count">{{ number_format($freeVideos->count()) }}</span>
                            </h2>

                            <div class="free-videos-list">
                                @foreach($freeVideos as $video)
                                    <div class="free-video-card">
                                        <div class="free-video-head">
                                            <h3 class="free-video-title">
                                                {{ filled($video->title) ? $video->title : 'ویدیو رایگان' }}
                                            </h3>
                                            <span class="free-video-badge">رایگان</span>
                                        </div>

                                        @if(filled($video->description))
                                            <p class="free-video-desc">{{ $video->description }}</p>
                                        @endif

                                        <div class="free-video-player">
                                            <video class="course-free-video"
                                                   width="720" height="405"
                                                   controls playsinline preload="metadata">
                                                <source src="{{ asset('videos/courses/'.$video->file_path) }}">
                                                مرورگر شما از پخش ویدیو پشتیبانی نمی‌کند.
                                            </video>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    {{-- نظرات --}}
                    <div class="course-panel" id="comments">
                        <h2 class="course-panel-title">
                            <i class="bi bi-chat-dots"></i> نظرات
                            @if($commentsCount > 0)
                                <span class="course-panel-count">{{ number_format($commentsCount) }}</span>
                            @endif
                        </h2>

                        @if($course->approvedComments->count())
                            <div class="comments-list">
                                @foreach($course->approvedComments as $comment)
                                    <div class="comment-card">
                                        <div class="comment-head">
                                            <div class="comment-user">
                                                <span class="comment-avatar">
                                                    {{ mb_substr(($comment->user->first_name ?? 'کاربر'), 0, 1) }}
                                                </span>
                                                <div>
                                                    <strong class="comment-name">
                                                        {{ trim(($comment->user->first_name ?? '').' '.($comment->user->last_name ?? '')) ?: 'کاربر ماماسی تا' }}
                                                    </strong>
                                                    <span class="comment-date">
                                                        <i class="bi bi-calendar3"></i>
                                                        {{ jdate($comment->created_at)->format('Y/m/d') }}
                                                    </span>
                                                </div>
                                            </div>

                                            @if($comment->rate > 0)
                                                <div class="comment-stars" title="{{ $comment->rate }} از ۵">
                                                    @for($star = 1; $star <= 5; $star++)
                                                        <i class="bi {{ $star <= $comment->rate ? 'bi-star-fill' : 'bi-star' }}"></i>
                                                    @endfor
                                                </div>
                                            @endif
                                        </div>

                                        <p class="comment-body">{{ $comment->body }}</p>

                                        @if(filled($comment->admin_response))
                                            <div class="comment-admin-response">
                                                <strong><i class="bi bi-patch-check-fill"></i> پاسخ ماماسیتا:</strong>
                                                <p class="mb-0">{{ $comment->admin_response }}</p>
                                            </div>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <p class="text-muted">هنوز نظری برای این دوره منتشر نشده است. اولین نفر باشید!</p>
                        @endif

                        {{-- فرم ثبت نظر --}}
                        <div class="comment-form-wrap">
                            <h3 class="comment-form-title">
                                <i class="bi bi-pencil-square"></i> ثبت نظر
                            </h3>

                            @if(session('comment_success'))
                                <div class="alert alert-success">{{ session('comment_success') }}</div>
                            @endif

                            @auth
                                <form method="POST" action="{{ route('front.courses.comments.store', $course->slug) }}">
                                    @csrf

                                    <div class="row g-3">
                                        <div class="col-12 col-md-4">
                                            <label class="comment-label" for="rate">امتیاز شما</label>
                                            <select name="rate" id="rate"
                                                    class="form-select comment-input @error('rate') is-invalid @enderror">
                                                <option value="0" @selected(old('rate') == 0)>بدون امتیاز</option>
                                                @for($star = 1; $star <= 5; $star++)
                                                    <option value="{{ $star }}" @selected(old('rate') == $star)>
                                                        {{ $star }} ستاره
                                                    </option>
                                                @endfor
                                            </select>
                                            @error('rate') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                        </div>

                                        <div class="col-12">
                                            <label class="comment-label" for="body">متن نظر</label>
                                            <textarea name="body" id="body" rows="4" maxlength="255"
                                                      class="form-control comment-input @error('body') is-invalid @enderror"
                                                      placeholder="تجربه و نظر خود درباره این دوره را بنویسید...">{{ old('body') }}</textarea>
                                            @error('body') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                        </div>
                                    </div>

                                    <p class="comment-note">
                                        <i class="bi bi-info-circle"></i>
                                        نظر شما پس از تایید مدیر در سایت منتشر می‌شود.
                                    </p>

                                    <button type="submit" class="btn btn-primary-custom">
                                        <i class="bi bi-send"></i> ارسال نظر
                                    </button>
                                </form>
                            @else
                                <div class="comment-login-notice">
                                    <i class="bi bi-person-lock"></i>
                                    <p class="mb-3">برای ثبت نظر ابتدا وارد حساب کاربری خود شوید.</p>
                                    <a href="{{ route('login') }}" class="btn btn-primary-custom">
                                        <i class="bi bi-box-arrow-in-left"></i> ورود / ثبت‌نام
                                    </a>
                                </div>
                            @endauth
                        </div>
                    </div>
                </div>

                {{-- ستون کنار (خلاصه خرید) --}}
                <div class="col-12 col-lg-4">
                    <div class="course-panel course-panel--sticky">
                        <h2 class="course-panel-title">
                            <i class="bi bi-bag-heart"></i> خرید دوره
                        </h2>

                        <div class="course-detail-price mb-3">
                            @if($course->discount_amount)
                                <span class="price-old">{{ number_format($course->price) }} تومان</span>
                                <span class="course-detail-price-final">
                                    {{ number_format($course->final_price) }} تومان
                                </span>
                            @else
                                <span class="course-detail-price-final">{{ number_format($course->price) }} تومان</span>
                            @endif
                        </div>

                        @auth
                            <form method="POST" action="{{ route('front.cart.courses.store', $course) }}">
                                @csrf
                                <button type="submit" class="btn-buy-course">
                                    <i class="bi bi-cart-plus"></i> افزودن به سبد خرید
                                </button>
                            </form>
                        @else
                            <a href="{{ route('login') }}" class="btn-buy-course text-decoration-none d-inline-block">
                                <i class="bi bi-cart-plus"></i> افزودن به سبد خرید
                            </a>
                        @endauth

                        <ul class="course-panel-list">
                            <li><i class="bi bi-check-circle-fill"></i> دسترسی ویدیویی به دوره</li>
                            <li><i class="bi bi-check-circle-fill"></i> پشتیبانی در طول دوره</li>
                            <li><i class="bi bi-check-circle-fill"></i> پرداخت امن</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </section>

@endsection

