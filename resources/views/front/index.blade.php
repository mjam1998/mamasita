@extends('front.layout.master')

@section('content')

    <!-- ===== HERO SECTION ===== -->
    <section class="hero-section">
        <div class="container">
            <div class="row align-items-center min-vh-80">
                <!-- Text (RTL: right side) -->
                <div class="col-lg-6 hero-text order-1 order-lg-1">
                    <h1 class="hero-title">{{$homeSection->h1_text}}</h1>
                    <p class="hero-sub">{{$homeSection->h2_text}}</p>
                    <p class="hero-desc">
                        {{$homeSection->h3_text}}
                    </p>
                    <a href="{{$homeSection->btn_link}}" class="btn btn-primary-custom mb-4">
                        {{$homeSection->btn_text}} <i class="bi bi-arrow-left"></i>
                    </a>
                </div>

                <!-- Image (RTL: left side) -->
                <div class="col-lg-6 hero-image-col order-2 order-lg-2">
                    <div class="hero-image-wrap">
                        <div class="hero-blob"></div>
                        <img
                            src="{{asset('home-section/'.$homeSection->image)}}"
                            alt="{{$homeSection->image_alt}}"
                            title="{{$homeSection->image_title}}"
                            class="hero-img"
                        />
                        <div class="hero-deco hero-deco-1"><i class="bi bi-heart-fill"></i></div>
                        <div class="hero-deco hero-deco-2"><i class="bi bi-stars"></i></div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ===== FEATURES BAR ===== -->
    <section class="features-bar">
        <div class="container">
            <div class="row g-3 justify-content-center">
                <div class="col-6 col-md-3">
                    <div class="feature-item">
                        <div class="feature-icon"><i class="bi bi-shield-check"></i></div>
                        <div>
                            <p class="feature-title">امنیت در پرداخت</p>
                            <p class="feature-sub">و اطلاعات</p>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="feature-item">
                        <div class="feature-icon"><i class="bi bi-phone"></i></div>
                        <div>
                            <p class="feature-title">دسترسی آسان</p>
                            <p class="feature-sub">از هر کجا</p>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="feature-item">
                        <div class="feature-icon"><i class="bi bi-person-heart"></i></div>
                        <div>
                            <p class="feature-title">مشاوره با ماماهای</p>
                            <p class="feature-sub">متخصص و باتجربه</p>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="feature-item">
                        <div class="feature-icon"><i class="bi bi-headset"></i></div>
                        <div>
                            <p class="feature-title">پشتیبانی و همراهی</p>
                            <p class="feature-sub">در تمام مسیر</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ===== COURSES SLIDER ===== -->
    <section class="section-courses py-5">
        <div class="container">
            <div class="section-header d-flex align-items-center justify-content-between mb-4">
                <div class="">
                    <h2 class="section-title">دوره‌های آموزشی آمادگی برای زایمان</h2>
                </div>
                <a href="{{ route('front.courses.index') }}" class="btn-see-all"><i class="bi bi-arrow-right"></i> مشاهده همه دوره‌ها</a>
            </div>

            <div class="slider-wrapper position-relative">
                <button class="slider-btn slider-btn-prev" id="coursesPrev">
                    <i class="bi bi-chevron-right"></i>
                </button>
                <button class="slider-btn slider-btn-next" id="coursesNext">
                    <i class="bi bi-chevron-left"></i>
                </button>

                <div class="slider-track-outer">
                    <div class="slider-track" id="coursesTrack">

                        @foreach($courses as $course)
                            <div class="course-card">
                                <a class="course-thumb" href="{{ route('front.courses.show', $course->slug) }}">
                                    <img src="{{ asset('courses/'.$course?->image) }}" alt="{{ $course?->image_alt }}"
                                         title="{{ $course?->image_title }}"/>
                                    <div class="play-btn"><i class="bi bi-play-fill"></i></div>

                                    @if($course->discount_amount)
                                        <span class="discount-ribbon">٪{{ $course->discount_percent }} تخفیف</span>
                                    @endif
                                </a>

                                <div class="course-body">
                                    <h3 class="course-name"><a href="{{ route('front.courses.show', $course->slug) }}">{{ $course->name }}</a></h3>

                                    @if($course->discount_amount)
                                        <div class="course-price-box">
                                            <span class="price-old">{{ number_format($course->price) }} تومان</span>
                                            <p class="course-price is-discounted">{{ number_format($course->final_price) }} تومان</p>
                                        </div>
                                    @else
                                        <p class="course-price">{{ number_format($course->price) }} تومان</p>
                                    @endif

                                    <a href="{{ route('front.courses.show', $course->slug) }}" class="btn btn-course">خرید دوره</a>
                                </div>
                            </div>
                        @endforeach

                    </div><!-- /slider-track -->
                </div><!-- /slider-track-outer -->
            </div>
        </div>
    </section>

    <!-- ===== SERVICES: SUBSCRIPTION + ONLINE VISIT ===== -->
    <section class="section-services py-5">
        <div class="container">
            <div class="row g-4">

                <!-- Online visit card -->
                <div class="col-md-6">
                    <div class="service-card service-card--purple">
                        <div class="service-text">
                            <h3>مامای همراه</h3>
                            <p>معرفی ماماهای همراه زایمان و متخصص ما</p>

                            <div class="mb-3">
                                <select id="provinceSelect" class="form-select mb-2" >
                                    <option value="">انتخاب استان</option>
                                </select>

                                <select id="citySelect" class="form-select" >
                                    <option value="">انتخاب شهرستان</option>
                                </select>
                            </div>

                            <a href="#" class="btn btn-primary-custom mt-3" style="background-color: #9b5fe4;">
                                <i class="bi bi-arrow-left"></i> مشاهده ماماها
                            </a>
                        </div>
                        <div class="service-illustration">
                            <img src="{{asset('front/assets/img/banner-left.png')}}" style="max-width: 220px; max-height: 220px;">
                        </div>
                    </div>
                </div>

                <!-- Subscription card -->
                <div class="col-md-6">
                    <div class="service-card service-card--pink">
                        <div class="service-text">
                            <h3>اشتراک ماهیانه مامای همراه</h3>
                            <p>پاسخ به سوالات، پشتیبانی و همراهی همیشگی</p>
                            <ul class="service-list">
                                <li><i class="bi bi-check-circle-fill"></i> مشاوره و پاسخ به سوالات در واتساپ</li>
                                <li><i class="bi bi-check-circle-fill"></i> دسترسی به محتوای ویژه و نکات کاربردی</li>
                                <li><i class="bi bi-check-circle-fill"></i> تخفیف در خدمات دیگر</li>
                            </ul>
                            <a href="#" class="btn btn-primary-custom mt-3" >
                                <i class="bi bi-arrow-left"></i> مشاهده جزئیات
                            </a>
                        </div>
                        <div class="service-illustration">
                            <img src="{{asset('front/assets/img/banner-right.png')}}" style="max-width: 220px; max-height: 220px;">
                        </div>
                    </div>
                </div>



            </div>
        </div>
    </section>

    <!-- ===== MIDWIVES SECTION (SLIDER) ===== -->
    <section class="section-midwives py-5 bg-light-pink">
        <div class="container">
            <div class="section-header d-flex align-items-center justify-content-between mb-4">
                <div class="">
                    <h2 class="section-title"> ویزیت آنلاین ماما</h2>
                    <p class="section-sub"> مشاوره تخصصی با ماماهای مجرب،
                        در هر زمان و مکان</p>
                </div>
                <a href="#" class="btn-see-all"><i class="bi bi-arrow-right"></i> مشاهده همه ماماها</a>
            </div>

            <div class="slider-wrapper position-relative">
                <button class="slider-btn slider-btn-prev" id="midwivesPrev">
                    <i class="bi bi-chevron-right"></i>
                </button>
                <button class="slider-btn slider-btn-next" id="midwivesNext">
                    <i class="bi bi-chevron-left"></i>
                </button>

                <div class="slider-track-outer">
                    <div class="slider-track" id="midwivesTrack">

                        <div class="midwife-card">
                            <img src="{{asset('front/assets/img/doctor-1.jpg')}}" alt="مریم رضایی" class="midwife-avatar" />
                            <h4 class="midwife-name">مریم رضایی</h4>
                            <p class="midwife-role">ماما و مشاور تغذیه بارداری</p>
                            <div class="midwife-rating">
                                <i class="bi bi-star-fill text-warning"></i>
                                <span>۴.۹</span>
                            </div>
                            <a href="#" class="btn btn-outline-primary-custom mt-2">مشاهده پروفایل</a>
                        </div>

                        <div class="midwife-card">
                            <img src="{{asset('front/assets/img/doctor-2.jfif')}}" alt="سارا نادری" class="midwife-avatar" />
                            <h4 class="midwife-name">سارا نادری</h4>
                            <p class="midwife-role">ماما و متخصص زایمان طبیعی</p>
                            <div class="midwife-rating">
                                <i class="bi bi-star-fill text-warning"></i>
                                <span>۴.۸</span>
                            </div>
                            <a href="#" class="btn btn-outline-primary-custom mt-2">مشاهده پروفایل</a>
                        </div>

                        <div class="midwife-card">
                            <img src="{{asset('front/assets/img/doctor-3.webp')}}" alt="الهام کاظمی" class="midwife-avatar" />
                            <h4 class="midwife-name">الهام کاظمی</h4>
                            <p class="midwife-role">ماما و مشاور شیردهی</p>
                            <div class="midwife-rating">
                                <i class="bi bi-star-fill text-warning"></i>
                                <span>۴.۷</span>
                            </div>
                            <a href="#" class="btn btn-outline-primary-custom mt-2">مشاهده پروفایل</a>
                        </div>

                        <div class="midwife-card">
                            <img src="{{asset('front/assets/img/doctor-4.jpg')}}" alt="نرگس احمدی" class="midwife-avatar" />
                            <h4 class="midwife-name">نرگس احمدی</h4>
                            <p class="midwife-role">ماما و مشاور دوران بارداری</p>
                            <div class="midwife-rating">
                                <i class="bi bi-star-fill text-warning"></i>
                                <span>۴.۷</span>
                            </div>
                            <a href="#" class="btn btn-outline-primary-custom mt-2">مشاهده پروفایل</a>
                        </div>

                    </div><!-- /slider-track -->
                </div><!-- /slider-track-outer -->
            </div>
        </div>
    </section>

    <!-- ===== BLOG SLIDER ===== -->
    <section class="section-blog py-5">
        <div class="container">
            <div class="section-header d-flex align-items-center justify-content-between mb-4">
                <div class="">
                    <h2 class="section-title">وبلاگ</h2>
                    <p class="section-sub">مطالب مفید برای یک بارداری و زایمان سالم</p>
                </div>
                <a href="#" class="btn-see-all"><i class="bi bi-arrow-right"></i> مشاهده همه مقالات</a>
            </div>

            <div class="slider-wrapper position-relative">
                <button class="slider-btn slider-btn-prev" id="blogPrev">
                    <i class="bi bi-chevron-right"></i>
                </button>
                <button class="slider-btn slider-btn-next" id="blogNext">
                    <i class="bi bi-chevron-left"></i>
                </button>

                <div class="slider-track-outer">
                    <div class="slider-track" id="blogTrack">

                        @foreach($blogs as $blog)
                            <div class="blog-card">
                                <div class="blog-thumb">
                                    <img src="{{asset('blogs/'.$blog->image)}}" alt="{{$blog?->image_alt}}" title="{{$blog->image_title}}"/>
                                </div>
                                <div class="blog-body">
                                    <h3 class="blog-title">{{$blog->title}}</h3>
                                    <p class="blog-date"><i class="bi bi-calendar3"></i> {{ jdate($blog->created_at)->format('Y/m/d') }}</p>
                                </div>
                            </div>
                        @endforeach





                    </div>
                </div>
            </div>
        </div>
    </section>

@endsection
