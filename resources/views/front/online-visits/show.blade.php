@extends('front.layout.master')

@php
    $mamaUser = $mamaType->user;
    $mamaName = trim(($mamaUser->first_name ?? '').' '.($mamaUser->last_name ?? '')) ?: 'ماما';
    $mamaAvatar = $mamaUser?->mamaInformation?->image;
    $mamaAvatarUrl = $mamaAvatar
        ? asset('mamas/images/'.$mamaAvatar)
        : asset('front/assets/img/mom.png');
    $mamaDescription = $mamaType->publishedDescription();
    $planFinalPrice = $plan ? max(0, $plan->price - ($plan->discount_amount ?? 0)) : null;
@endphp

@section('content')

    <!-- ===== MAMA DETAIL HERO ===== -->
    <section class="page-hero course-detail-hero">
        <div class="container">
            <nav class="page-breadcrumb" aria-label="breadcrumb">
                <a href="{{ route('home') }}">صفحه اصلی</a>
                <i class="bi bi-chevron-left"></i>
                <a href="{{ route('front.online-visits.index') }}">ویزیت آنلاین ماما</a>
                <i class="bi bi-chevron-left"></i>
                <span>{{ $mamaName }}</span>
            </nav>

            <div class="row g-4 align-items-center">
                <div class="col-12 col-lg-4 text-center">
                    <img src="{{ $mamaAvatarUrl }}" alt="{{ $mamaName }}" class="mama-detail-avatar" />
                </div>

                <div class="col-12 col-lg-8">
                    <h1 class="course-detail-title">{{ $mamaName }}</h1>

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
                            <span class="course-detail-rating-count">هنوز نظری برای این ماما ثبت نشده است.</span>
                        @endif
                    </div>

                    <div class="course-detail-price">
                        @if($plan)
                            @if(($plan->discount_amount ?? 0) > 0)
                                <span class="price-old">{{ number_format($plan->price) }} تومان</span>
                            @endif
                            <span class="course-detail-price-final">{{ number_format($planFinalPrice) }} تومان</span>
                        @else
                            <span class="course-detail-rating-count">قیمت ویزیت آنلاین به‌زودی اعلام می‌شود.</span>
                        @endif
                    </div>

                    <form method="POST" action="{{ route('front.cart.online-visits.store', $mamaType) }}">
                        @csrf
                        <button type="submit" class="btn-buy-course">
                            <i class="bi bi-cart-plus"></i> خرید ویزیت آنلاین
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </section>

    <!-- ===== MAMA CONTENT ===== -->
    <section class="section-course-detail py-5">
        <div class="container">
            <div class="row g-4">
                <div class="col-12 col-lg-8">

                    @include('front.partials.after-purchase-steps', ['steps' => [
                        ['title' => 'باز شدن صفحه چت', 'text' => 'بعد از خرید، صفحه چت در پنل شما باز می‌شود.'],
                        ['title' => 'گفتگو با ماما', 'text' => 'می‌توانید با ماما چت کنید و سوالات خود را بپرسید.'],
                        ['title' => 'ارسال فایل', 'text' => 'هر فایل یا مدرکی دارید می‌توانید برای ماما ارسال کنید.'],
                    ]])
                    {{-- توضیحات ماما --}}
                    <div class="course-panel">
                        <h2 class="course-panel-title">
                            <i class="bi bi-file-text"></i> درباره این ماما
                        </h2>

                        @if(filled($mamaDescription))
                            <div class="course-description">
                                {!! nl2br(e($mamaDescription)) !!}
                            </div>
                        @else
                            <p class="text-muted mb-0">توضیحی برای این ماما ثبت نشده است.</p>
                        @endif
                    </div>

                    {{-- توضیحات پلن --}}
                    @if($plan && filled($plan->description))
                        <div class="course-panel">
                            <h2 class="course-panel-title">
                                <i class="bi bi-card-text"></i> توضیحات پلن
                            </h2>

                            <div class="course-description">
                                {!! $plan->description !!}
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

                        @if($mamaType->approvedComments->count())
                            <div class="comments-list">
                                @foreach($mamaType->approvedComments as $comment)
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
                            <p class="text-muted">هنوز نظری برای این ماما منتشر نشده است. اولین نفر باشید!</p>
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
                                <form method="POST" action="{{ route('front.online-visits.comments.store', $mamaType) }}">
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
                                                      placeholder="تجربه و نظر خود درباره این ماما را بنویسید...">{{ old('body') }}</textarea>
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
                            <i class="bi bi-bag-heart"></i> خرید ویزیت آنلاین
                        </h2>

                        <div class="course-detail-price mb-3">
                            @if($plan)
                                @if(($plan->discount_amount ?? 0) > 0)
                                    <span class="price-old">{{ number_format($plan->price) }} تومان</span>
                                @endif
                                <span class="course-detail-price-final">{{ number_format($planFinalPrice) }} تومان</span>
                            @else
                                <span class="course-detail-rating-count">قیمت به‌زودی اعلام می‌شود.</span>
                            @endif
                        </div>

                        <form method="POST" action="{{ route('front.cart.online-visits.store', $mamaType) }}">
                            @csrf
                            <button type="submit" class="btn-buy-course">
                                <i class="bi bi-cart-plus"></i> خرید ویزیت آنلاین
                            </button>
                        </form>

                        <ul class="course-panel-list">
                            <li><i class="bi bi-check-circle-fill"></i> مشاوره آنلاین با ماما</li>
                            <li><i class="bi bi-check-circle-fill"></i> پاسخ به سوالات بارداری</li>
                            <li><i class="bi bi-check-circle-fill"></i> پرداخت امن</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </section>

@endsection
