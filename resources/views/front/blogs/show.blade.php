@extends('front.layout.master')

@section('content')

    <!-- ===== BLOG DETAIL HERO ===== -->
    <section class="page-hero course-detail-hero">
        <div class="container">
            <nav class="page-breadcrumb" aria-label="breadcrumb">
                <a href="{{ route('home') }}">صفحه اصلی</a>
                <i class="bi bi-chevron-left"></i>
                <a href="{{ route('front.blogs.index') }}">وبلاگ</a>
                <i class="bi bi-chevron-left"></i>
                <span>{{ $blog->title }}</span>
            </nav>

            <h1 class="course-detail-title">{{ $blog->title }}</h1>

            <div class="course-detail-rating">
                <span class="course-detail-rating-count">
                    <i class="bi bi-calendar3"></i>
                    {{ jdate($blog->created_at)->format('Y/m/d') }}
                    &nbsp;·&nbsp;
                    <i class="bi bi-chat-dots"></i>
                    {{ number_format($commentsCount) }} نظر
                </span>
            </div>
        </div>
    </section>

    <!-- ===== BLOG CONTENT ===== -->
    <section class="section-course-detail py-5">
        <div class="container">
            <div class="row g-4">
                <div class="col-12 col-lg-8">

                    <div class="course-panel">
                        @if($blog->image)
                            <img src="{{ asset('blogs/'.$blog->image) }}"
                                 alt="{{ $blog->image_alt ?: $blog->title }}"
                                 title="{{ $blog->image_title }}"
                                 class="blog-cover"/>
                        @endif

                        <div class="course-description blog-content">
                            {!! $blog->description !!}
                        </div>
                    </div>

                    {{-- نظرات --}}
                    <div class="course-panel" id="comments">
                        <h2 class="course-panel-title">
                            <i class="bi bi-chat-dots"></i> نظرات
                            @if($commentsCount > 0)
                                <span class="course-panel-count">{{ number_format($commentsCount) }}</span>
                            @endif
                        </h2>

                        @if($blog->approvedComments->count())
                            <div class="comments-list">
                                @foreach($blog->approvedComments as $comment)
                                    <div class="comment-card">
                                        <div class="comment-head">
                                            <div class="comment-user">
                                                <span class="comment-avatar">
                                                    {{ mb_substr(($comment->user->first_name ?? 'کاربر'), 0, 1) }}
                                                </span>
                                                <div>
                                                    <strong class="comment-name">
                                                        {{ trim(($comment->user->first_name ?? '').' '.($comment->user->last_name ?? '')) ?: 'کاربر ماماسیتا' }}
                                                    </strong>
                                                    <span class="comment-date">
                                                        <i class="bi bi-calendar3"></i>
                                                        {{ jdate($comment->created_at)->format('Y/m/d') }}
                                                    </span>
                                                </div>
                                            </div>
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
                            <p class="text-muted">هنوز نظری برای این مقاله منتشر نشده است. اولین نفر باشید!</p>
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
                                <form method="POST" action="{{ route('front.blogs.comments.store', $blog) }}">
                                    @csrf

                                    <div class="row g-3">
                                        <div class="col-12">
                                            <label class="comment-label" for="body">متن نظر</label>
                                            <textarea name="body" id="body" rows="4" maxlength="255"
                                                      class="form-control comment-input @error('body') is-invalid @enderror"
                                                      placeholder="نظر خود را درباره این مقاله بنویسید...">{{ old('body') }}</textarea>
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

                {{-- ستون کنار --}}
                <div class="col-12 col-lg-4">
                    <div class="course-panel course-panel--sticky">
                        <h2 class="course-panel-title">
                            <i class="bi bi-journal-text"></i> مقالات دیگر
                        </h2>

                        @forelse($relatedBlogs as $related)
                            <a href="{{ route('front.blogs.show', $related->slug) }}"
                               class="d-flex align-items-start gap-2 mb-3 text-decoration-none text-reset">
                                <img src="{{ asset('blogs/'.$related->image) }}"
                                     alt="{{ $related->image_alt ?: $related->title }}"
                                     style="width:76px;height:58px;object-fit:cover;border-radius:8px;flex-shrink:0">
                                <div>
                                    <strong class="d-block small">{{ $related->title }}</strong>
                                    <span class="text-muted" style="font-size:.72rem">
                                        <i class="bi bi-calendar3"></i>
                                        {{ jdate($related->created_at)->format('Y/m/d') }}
                                    </span>
                                </div>
                            </a>
                        @empty
                            <p class="text-muted mb-0">مقاله دیگری برای نمایش وجود ندارد.</p>
                        @endforelse

                        <a href="{{ route('front.blogs.index') }}" class="btn btn-outline-primary-custom w-100 mt-2">
                            <i class="bi bi-grid"></i> همه مقالات
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>

@endsection
