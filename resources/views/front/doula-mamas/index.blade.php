@extends('front.layout.master')

@section('content')

    <!-- ===== PAGE HERO + FILTERS ===== -->
    <section class="page-hero">
        <div class="container">
            <nav class="page-breadcrumb" aria-label="breadcrumb">
                <a href="{{ route('home') }}">صفحه اصلی</a>
                <i class="bi bi-chevron-left"></i>
                <span>ماما همراه زایمان</span>
            </nav>

            <h1 class="page-hero-title">ماما همراه زایمان</h1>
            <p class="page-hero-sub">
                مامای همراه مناسب خود را بر اساس استان، شهر و نام پیدا کنید و مسیر زایمان را با آرامش بیشتری طی کنید.
            </p>

            <form method="GET" action="{{ route('front.doula-mamas.index') }}" class="doula-filters" role="search">
                <div class="row g-3 align-items-end">
                    <div class="col-12 col-md-3">
                        <label class="comment-label" for="doula-province">استان</label>
                        <select name="province_id" id="doula-province" class="form-select comment-input">
                            <option value="">همه استان‌ها</option>
                            @foreach($provinces as $province)
                                <option value="{{ $province->id }}" @selected((string) $provinceId === (string) $province->id)>
                                    {{ $province->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-12 col-md-3">
                        <label class="comment-label" for="doula-city">شهر</label>
                        <select name="city_id" id="doula-city" class="form-select comment-input">
                            <option value="">همه شهرها</option>
                            @foreach($cities as $city)
                                <option value="{{ $city->id }}" @selected((string) $cityId === (string) $city->id)>
                                    {{ $city->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-12 col-md-4">
                        <label class="comment-label" for="doula-search">نام ماما</label>
                        <input type="search" name="q" id="doula-search" value="{{ $search }}"
                               class="form-control comment-input"
                               placeholder="جستجوی نام ماما...">
                    </div>

                    <div class="col-12 col-md-2 d-flex gap-2">
                        <button type="submit" class="btn btn-primary-custom flex-grow-1">
                            <i class="bi bi-search"></i> جستجو
                        </button>
                    </div>
                </div>

                @if($search !== '' || $provinceId || $cityId)
                    <a href="{{ route('front.doula-mamas.index') }}" class="courses-search-clear mt-3 d-inline-flex">
                        <i class="bi bi-x-circle"></i> حذف فیلترها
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
                        {{ ($search !== '' || $provinceId || $cityId) ? 'نتایج فیلتر' : 'همه ماماهای همراه زایمان' }}
                    </h2>
                    <p class="section-sub">
                        {{ number_format($mamas->total()) }} ماما در دسترس است
                    </p>
                </div>
            </div>

            @if($mamas->count())
                <div class="mamas-grid">
                    @foreach($mamas as $mama)
                        @php
                            $mamaUser = $mama->user;
                            $mamaInfo = $mamaUser?->mamaInformation;
                            $mamaName = trim(($mamaUser->first_name ?? '').' '.($mamaUser->last_name ?? '')) ?: 'ماما';
                            $mamaAvatar = $mamaInfo?->image;
                            $mamaAvatarUrl = $mamaAvatar
                                ? asset('mamas/images/'.$mamaAvatar)
                                : asset('front/assets/img/mom.png');
                            $mamaDescription = $mama->publishedDescription();
                            $mamaRating = round((float) ($mama->approved_comments_avg ?? 0), 1);
                            $mamaPrice = $mama->doulaPrice($plan);
                            $mamaLocation = collect([$mamaInfo?->province?->name, $mamaInfo?->city?->name])
                                ->filter()
                                ->implode('، ');
                        @endphp

                        <div class="midwife-card">
                            <img src="{{ $mamaAvatarUrl }}" alt="{{ $mamaName }}" class="midwife-avatar" />
                            <h4 class="midwife-name">{{ $mamaName }}</h4>

                            @if($mamaLocation !== '')
                                <p class="midwife-location">
                                    <i class="bi bi-geo-alt"></i> {{ $mamaLocation }}
                                </p>
                            @endif

                            <p class="midwife-desc">
                                {{ \Illuminate\Support\Str::limit($mamaDescription ?: 'مامای همراه زایمان', 90) }}
                            </p>

                            <div class="midwife-rating">
                                <i class="bi bi-star-fill text-warning"></i>
                                <span>{{ $mama->approved_comments_count > 0 ? number_format($mamaRating, 1) : 'جدید' }}</span>
                                @if($mama->approved_comments_count > 0)
                                    <small class="text-muted">({{ number_format($mama->approved_comments_count) }} نظر)</small>
                                @endif
                            </div>

                            @if($mamaPrice['base'] > 0)
                                @if($mamaPrice['discount'] > 0)
                                    <span class="price-old">{{ number_format($mamaPrice['base']) }} تومان</span>
                                @endif
                                <div class="midwife-price">{{ number_format($mamaPrice['final']) }} تومان</div>
                            @else
                                <div class="midwife-price">تماس بگیرید</div>
                            @endif

                            <a href="{{ route('front.doula-mamas.show', $mama) }}" class="btn btn-outline-primary-custom mt-2">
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
                    <p class="mb-2">مامایی با این مشخصات پیدا نشد.</p>
                    <a href="{{ route('front.doula-mamas.index') }}" class="btn-outline-primary-custom">
                        مشاهده همه ماماها
                    </a>
                </div>
            @endif
        </div>
    </section>

@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const provinceEl = document.getElementById('doula-province');
            const cityEl = document.getElementById('doula-city');

            if (!provinceEl || !cityEl || typeof Choices === 'undefined') return;

            const provinceChoices = new Choices(provinceEl, {
                searchEnabled: true,
                placeholderValue: 'همه استان‌ها',
                searchPlaceholderValue: 'جستجوی استان...',
                noResultsText: 'استانی یافت نشد',
                itemSelectText: '',
                shouldSort: false
            });

            const cityChoices = new Choices(cityEl, {
                searchEnabled: true,
                placeholderValue: 'همه شهرها',
                searchPlaceholderValue: 'جستجوی شهر...',
                noResultsText: 'شهری یافت نشد',
                itemSelectText: '',
                shouldSort: false
            });

            async function fetchCities(provinceId) {
                cityChoices.clearStore();

                if (!provinceId) {
                    cityChoices.setChoices([
                        { value: '', label: 'همه شهرها', selected: true }
                    ], 'value', 'label', true);
                    return;
                }

                cityChoices.setChoices([
                    { value: '', label: 'در حال دریافت شهرها...', disabled: true, selected: true }
                ], 'value', 'label', true);

                try {
                    const response = await fetch(`/locations/provinces/${provinceId}/cities`);
                    const result = await response.json();

                    const options = (result.data || []).map(city => ({
                        value: String(city.id),
                        label: city.name
                    }));

                    options.unshift({ value: '', label: 'همه شهرها', selected: true });

                    cityChoices.clearStore();
                    cityChoices.setChoices(options, 'value', 'label', true);
                } catch (error) {
                    cityChoices.clearStore();
                    cityChoices.setChoices([
                        { value: '', label: 'خطا در دریافت شهرها', disabled: true, selected: true }
                    ], 'value', 'label', true);
                }
            }

            provinceEl.addEventListener('change', function (event) {
                const provinceId = event.detail ? event.detail.value : this.value;
                fetchCities(provinceId);
            });
        });
    </script>
@endpush
