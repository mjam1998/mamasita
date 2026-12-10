@extends('front.layout.master')

@section('content')

    <!-- ===== PAGE HERO + SEARCH ===== -->
    <section class="page-hero">
        <div class="container">
            <nav class="page-breadcrumb" aria-label="breadcrumb">
                <a href="{{ route('home') }}">صفحه اصلی</a>
                <i class="bi bi-chevron-left"></i>
                <span>اشتراک ماهانه مامای همراه</span>
            </nav>

            <h1 class="page-hero-title">اشتراک ماهانه مامای همراه</h1>
            <p class="page-hero-sub">
                همراهی و پشتیبانی مستمر ماما در طول دوران بارداری. مامای مناسب خود را انتخاب کنید.
            </p>

            <form method="GET" action="{{ route('front.monthly-mamas.index') }}" class="courses-search" role="search">
                <div class="courses-search-input">
                    <i class="bi bi-search"></i>
                    <input type="search" name="q" value="{{ $search }}"
                           placeholder="جستجوی نام ماما..."
                           aria-label="جستجوی ماما">
                </div>
                <button type="submit" class="btn btn-primary-custom courses-search-btn">
                    <i class="bi bi-search"></i> جستجو
                </button>
                @if($search !== '')
                    <a href="{{ route('front.monthly-mamas.index') }}" class="courses-search-clear">
                        <i class="bi bi-x-circle"></i> حذف جستجو
                    </a>
                @endif
            </form>
        </div>
    </section>

    <!-- ===== MAMAS LIST ===== -->
    <section class="section-courses-list py-5">
        <div class="container">
            <div class="section-header d-flex align-items-center justify-content-between mb-4">
                <div>
                    <h2 class="section-title">
                        {{ $search !== '' ? 'نتایج جستجو' : 'همه ماماهای اشتراک ماهانه' }}
                    </h2>
                    <p class="section-sub">
                        @if($search !== '')
                            {{ number_format($mamas->total()) }} ماما برای «{{ $search }}» پیدا شد
                        @else
                            {{ number_format($mamas->total()) }} ماما در دسترس است
                        @endif
                    </p>
                </div>
            </div>

            @if($mamas->count())
                <div class="mamas-grid">
                    @foreach($mamas as $mama)
                        @php
                            $mamaUser = $mama->user;
                            $mamaName = trim(($mamaUser->first_name ?? '').' '.($mamaUser->last_name ?? '')) ?: 'ماما';
                            $mamaAvatar = $mamaUser?->mamaInformation?->image;
                            $mamaAvatarUrl = $mamaAvatar
                                ? asset('mamas/images/'.$mamaAvatar)
                                : asset('front/assets/img/mom.png');
                            $mamaDescription = $mama->publishedDescription();
                            $mamaRating = round((float) ($mama->approved_comments_avg ?? 0), 1);
                        @endphp

                        <div class="midwife-card">
                            <img src="{{ $mamaAvatarUrl }}" alt="{{ $mamaName }}" class="midwife-avatar" />
                            <h4 class="midwife-name">{{ $mamaName }}</h4>
                            <p class="midwife-desc">
                                {{ \Illuminate\Support\Str::limit($mamaDescription ?: 'مامای اشتراک ماهانه', 90) }}
                            </p>

                            <div class="midwife-rating">
                                <i class="bi bi-star-fill text-warning"></i>
                                <span>{{ $mama->approved_comments_count > 0 ? number_format($mamaRating, 1) : 'جدید' }}</span>
                                @if($mama->approved_comments_count > 0)
                                    <small class="text-muted">({{ number_format($mama->approved_comments_count) }} نظر)</small>
                                @endif
                            </div>

                            @if($minPlanPrice !== null)
                                <div class="midwife-price">
                                    شروع از {{ number_format($minPlanPrice) }} تومان
                                </div>
                            @endif

                            <a href="{{ route('front.monthly-mamas.show', $mama) }}" class="btn btn-outline-primary-custom mt-2">
                                مشاهده پروفایل
                            </a>
                        </div>
                    @endforeach
                </div>

                <div class="mt-5">
                    {{ $mamas->links('pagination::bootstrap-5') }}
                </div>
            @else
                <div class="course-empty">
                    <i class="bi bi-search"></i>
                    @if($search !== '')
                        <p class="mb-2">مامایی با نام «{{ $search }}» پیدا نشد.</p>
                        <a href="{{ route('front.monthly-mamas.index') }}" class="btn-outline-primary-custom">
                            مشاهده همه ماماها
                        </a>
                    @else
                        <p class="mb-0">در حال حاضر مامای اشتراک ماهانه فعالی برای نمایش وجود ندارد.</p>
                    @endif
                </div>
            @endif
        </div>
    </section>

@endsection
