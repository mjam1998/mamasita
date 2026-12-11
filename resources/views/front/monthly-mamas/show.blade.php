@extends('front.layout.master')

@php
    $mamaUser = $mamaType->user;
    $mamaName = trim(($mamaUser->first_name ?? '').' '.($mamaUser->last_name ?? '')) ?: 'ماما';
    $mamaAvatar = $mamaUser?->mamaInformation?->image;
    $mamaAvatarUrl = $mamaAvatar
        ? asset('mamas/images/'.$mamaAvatar)
        : asset('front/assets/img/mom.png');
    $mamaDescription = $mamaType->publishedDescription();
    $firstPlan = $plans->first();
    $firstFinal = $firstPlan ? max(0, (int) $firstPlan->price - (int) $firstPlan->discount_amount) : null;
    $plansWithDescription = $plans->filter(fn ($plan) => filled($plan->description));
    $singleDescriptionPlan = $plansWithDescription->count() === 1 ? $plansWithDescription->first() : null;
    $initialDescriptionPlan = $singleDescriptionPlan ?? $firstPlan;
    $planDescriptions = $plans->mapWithKeys(fn ($plan) => [$plan->id => $plan->description ?? '']);
@endphp

@section('content')

    <!-- ===== MAMA DETAIL HERO ===== -->
    <section class="page-hero course-detail-hero">
        <div class="container">
            <nav class="page-breadcrumb" aria-label="breadcrumb">
                <a href="{{ route('home') }}">صفحه اصلی</a>
                <i class="bi bi-chevron-left"></i>
                <a href="{{ route('front.monthly-mamas.index') }}">اشتراک ماهانه مامای همراه</a>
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

                    @if($plans->count())
                        <div class="mb-3" style="max-width: 420px;">
                            <label class="comment-label" for="monthly-plan-select">انتخاب پلن اشتراک</label>
                            <select id="monthly-plan-select" class="form-select comment-input">
                                @foreach($plans as $plan)
                                    @php
                                        $planFinal = max(0, (int) $plan->price - (int) $plan->discount_amount);
                                    @endphp
                                    <option value="{{ $plan->id }}"
                                            data-base="{{ (int) $plan->price }}"
                                            data-discount="{{ (int) $plan->discount_amount }}"
                                            data-final="{{ $planFinal }}"
                                            data-months="{{ (int) $plan->month_period }}"
                                            data-name="{{ $plan->name }}"
                                        @selected($loop->first)>
                                        {{ $plan->name }}@if($plan->month_period) — {{ $plan->month_period }} ماهه @endif — {{ number_format($planFinal) }} تومان
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    <div class="course-detail-price">
                        @if($firstPlan)
                            <span class="price-old js-monthly-old" @if((int) $firstPlan->discount_amount <= 0) style="display:none" @endif>
                                {{ number_format((int) $firstPlan->price) }} تومان
                            </span>
                            <span class="course-detail-price-final js-monthly-final">{{ number_format($firstFinal) }} تومان</span>
                            <span class="course-detail-price-badge js-monthly-discount" @if((int) $firstPlan->discount_amount <= 0) style="display:none" @endif>
                                ٪{{ (int) $firstPlan->price > 0 ? round(((int) $firstPlan->discount_amount / (int) $firstPlan->price) * 100) : 0 }} تخفیف
                            </span>
                        @else
                            <span class="course-detail-rating-count">قیمت اشتراک ماهانه به‌زودی اعلام می‌شود.</span>
                        @endif
                    </div>

                    <p class="course-detail-rating-count js-monthly-months mb-3">
                        @if($firstPlan && $firstPlan->month_period)
                            دوره {{ $firstPlan->month_period }} ماهه
                        @endif
                    </p>

                    @auth
                        <form method="POST" action="{{ route('front.cart.monthly.store', $mamaType) }}" class="js-monthly-checkout-form">
                            @csrf
                            <input type="hidden" name="plan_id" value="{{ $firstPlan?->id }}">
                            <button type="submit" class="btn-buy-course" @disabled(! $firstPlan)>
                                <i class="bi bi-cart-plus"></i> افزودن به سبد خرید
                            </button>
                        </form>
                    @else
                        <a href="{{ route('login') }}" class="btn-buy-course">
                            <i class="bi bi-box-arrow-in-left"></i> ورود و خرید اشتراک ماهانه
                        </a>
                    @endauth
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
                    ['title' => 'تماس‌های هفتگی', 'text' => 'در طول دوره، تماس‌های هفتگی با ماما خواهید داشت.'],
                    ['title' => 'ویدیوهای راهنمای هفتگی', 'text' => 'ویدیوهای راهنمای هفتگی برای شما در دسترس قرار می‌گیرد.'],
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
                    @if($plansWithDescription->isNotEmpty())
                        <div class="course-panel" id="plan-description-panel"
                             @if(!filled($initialDescriptionPlan?->description)) style="display:none" @endif>
                            <h2 class="course-panel-title">
                                <i class="bi bi-card-text"></i> توضیحات پلن
                                <span class="course-panel-count js-plan-description-name">{{ $initialDescriptionPlan?->name }}</span>
                            </h2>

                            <div class="course-description" id="plan-description-content">
                                {!! $initialDescriptionPlan?->description ?? '' !!}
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
                                <form method="POST" action="{{ route('front.monthly-mamas.comments.store', $mamaType) }}">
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
                            <i class="bi bi-bag-heart"></i> خرید اشتراک ماهانه
                        </h2>

                        <div class="course-detail-price mb-3">
                            @if($firstPlan)
                                <span class="price-old js-monthly-old" @if((int) $firstPlan->discount_amount <= 0) style="display:none" @endif>
                                    {{ number_format((int) $firstPlan->price) }} تومان
                                </span>
                                <span class="course-detail-price-final js-monthly-final">{{ number_format($firstFinal) }} تومان</span>
                            @else
                                <span class="course-detail-rating-count">قیمت به‌زودی اعلام می‌شود.</span>
                            @endif
                        </div>

                        <p class="course-detail-rating-count js-monthly-months mb-3">
                            @if($firstPlan && $firstPlan->month_period)
                                دوره {{ $firstPlan->month_period }} ماهه
                            @endif
                        </p>

                        @auth
                            <form method="POST" action="{{ route('front.cart.monthly.store', $mamaType) }}" class="js-monthly-checkout-form">
                                @csrf
                                <input type="hidden" name="plan_id" value="{{ $firstPlan?->id }}">
                                <button type="submit" class="btn-buy-course" @disabled(! $firstPlan)>
                                    <i class="bi bi-cart-plus"></i> افزودن به سبد خرید
                                </button>
                            </form>
                        @else
                            <a href="{{ route('login') }}" class="btn-buy-course">
                                <i class="bi bi-box-arrow-in-left"></i> ورود و خرید اشتراک ماهانه
                            </a>
                        @endauth

                        <ul class="course-panel-list">
                            <li><i class="bi bi-check-circle-fill"></i> پشتیبانی و همراهی مستمر ماما</li>
                            <li><i class="bi bi-check-circle-fill"></i> پاسخ به سوالات در طول دوره</li>
                            <li><i class="bi bi-check-circle-fill"></i> پرداخت امن</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </section>

@endsection

@push('scripts')
    <script>
        const monthlyPlanDescriptions = {{ \Illuminate\Support\Js::from($planDescriptions) }};
        const singleDescriptionPlanId = {{ \Illuminate\Support\Js::from($singleDescriptionPlan?->id) }};

        document.addEventListener('DOMContentLoaded', function () {
            const planSelect = document.getElementById('monthly-plan-select');

            if (!planSelect) return;

            function formatPrice(value) {
                return Number(value || 0).toLocaleString('en-US') + ' تومان';
            }

            function updateMonthlyPrice() {
                const option = planSelect.options[planSelect.selectedIndex];
                if (!option) return;

                const base = Number(option.dataset.base || 0);
                const discount = Number(option.dataset.discount || 0);
                const final = Number(option.dataset.final || 0);
                const months = Number(option.dataset.months || 0);

                document.querySelectorAll('.js-monthly-old').forEach(function (el) {
                    if (discount > 0) {
                        el.textContent = formatPrice(base);
                        el.style.display = 'block';
                    } else {
                        el.style.display = 'none';
                    }
                });

                document.querySelectorAll('.js-monthly-final').forEach(function (el) {
                    el.textContent = formatPrice(final);
                });

                document.querySelectorAll('.js-monthly-discount').forEach(function (el) {
                    if (discount > 0 && base > 0) {
                        el.textContent = '٪' + Math.round((discount / base) * 100) + ' تخفیف';
                        el.style.display = 'inline-block';
                    } else {
                        el.style.display = 'none';
                    }
                });

                document.querySelectorAll('.js-monthly-months').forEach(function (el) {
                    el.textContent = months > 0 ? 'دوره ' + months + ' ماهه' : '';
                });
            }

            function updatePlanDescription() {
                const panel = document.getElementById('plan-description-panel');
                const content = document.getElementById('plan-description-content');

                if (!panel || !content) return;

                // اگر فقط یک پلن توضیحات داشته باشد، همان ثابت می‌ماند.
                if (singleDescriptionPlanId !== null) return;

                const option = planSelect.options[planSelect.selectedIndex];
                if (!option) return;

                const html = monthlyPlanDescriptions[option.value] || '';
                const nameEl = panel.querySelector('.js-plan-description-name');

                if (html.trim() === '') {
                    panel.style.display = 'none';
                    return;
                }

                panel.style.display = '';
                content.innerHTML = html;

                if (nameEl) {
                    nameEl.textContent = option.dataset.name || '';
                }

                if (window.enhanceRichContent) {
                    window.enhanceRichContent(content);
                }
            }

            planSelect.addEventListener('change', function () {
                updateMonthlyPrice();
                updatePlanDescription();
                syncCheckoutPlan();
            });

            function syncCheckoutPlan() {
                const option = planSelect.options[planSelect.selectedIndex];
                const planId = option ? option.value : '';
                document.querySelectorAll('.js-monthly-checkout-form input[name="plan_id"]').forEach(function (input) {
                    input.value = planId;
                });
            }

            updateMonthlyPrice();
            updatePlanDescription();
            syncCheckoutPlan();
        });
    </script>
@endpush
