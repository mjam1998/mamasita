<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>ماماسیتا</title>

    <link rel="icon" type="image/x-icon" href="{{asset('front/assets/img/logo.png')}}">
    <link rel="icon" type="image/png" href="{{asset('front/assets/img/logo.png')}}">

    <link rel="stylesheet" href="{{asset('front/assets/bootstrap/bootstrap.rtl.min.css')}}"/>

    <link rel="stylesheet" href="{{asset('front/assets/bootstrap/bootstrap-icons.css')}}"/>

    <link href="{{asset('front/assets/fonts/vazirmatn-font-face.css')}}" rel="stylesheet"/>

    <link href="{{asset('front/assets/bootstrap/choices.min.css')}}" rel="stylesheet"/>

    <link rel="stylesheet" href="{{asset('front/assets/css/style.css')}}"/>

    @stack('styles')

</head>
<body>

<!-- ===== NAVBAR – fixed-top keeps it pinned on all screen sizes during scroll ===== -->
<nav class="navbar navbar-expand-lg navbar-light bg-white fixed-top shadow-sm">
    <div class="container">
        <!-- Logo -->
        <a class="navbar-brand d-flex align-items-center gap-2" href="#">
            <div class="logo-icon">
                <img src="{{asset('front/assets/img/logo.png')}}" alt="ماماسیتا" title="ماماسیتا">
            </div>
            <div class="logo-text">
                <span class="logo-title">ماماسیتا</span>
                <span class="logo-sub">همراه آگاهانه در مسیر مادر شدن</span>
            </div>
        </a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav"
                aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        @php
            $extraPages = App\Models\Page::query()->where('is_active', true)->get();
        @endphp

        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav mx-auto gap-1">
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('home') ? 'active' : '' }}" href="{{route('home')}}">صفحه اصلی</a></li>
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('login') ? 'active' : '' }}" href="{{route('login')}}">ورود/ثبت نام</a></li>
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('front.courses.*') ? 'active' : '' }}"
                       href="{{ route('front.courses.index') }}">دوره‌های آموزشی</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('front.online-visits.*') ? 'active' : '' }}"
                       href="{{ route('front.online-visits.index') }}">ویزیت آنلاین</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('front.doula-mamas.*') ? 'active' : '' }}"
                       href="{{ route('front.doula-mamas.index') }}">ماما همراه</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('front.monthly-mamas.*') ? 'active' : '' }}"
                       href="{{ route('front.monthly-mamas.index') }}">اشتراک ماهانه</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('front.blogs.*') ? 'active' : '' }}"
                       href="{{ route('front.blogs.index') }}">وبلاگ</a>
                </li>

                @foreach($extraPages as $extraPage)
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('dynamic.page.show') && request()->route('slug') === $extraPage->slug ? 'active' : '' }}"
                           href="{{ route('dynamic.page.show', ['slug' => $extraPage->slug]) }}">
                            {{ $extraPage->title }}
                        </a>
                    </li>
                @endforeach


            </ul>

            <div class="navbar-icons d-flex align-items-center gap-3">

                <a href="{{route('login')}}" class="nav-icon"><i class="bi bi-person"></i></a>
                <a href="{{ route('front.cart.index') }}" class="nav-icon position-relative">
                    <i class="bi bi-bag"></i>
                    <span class="cart-badge">{{ session('cart.online_visit') || session('cart.monthly') || session('cart.course') ? 1 : 0 }}</span>
                </a>
            </div>
        </div>
    </div>
</nav>


@yield('content')



<!-- ===== FOOTER ===== -->
<footer class="site-footer">
    <div class="container">
        <div class="row g-5">

            <!-- Logo + desc -->
            <div class="col-12 col-md-4">
                <div class="footer-brand d-flex align-items-center gap-2 mb-3">
                    <div class="logo-icon "><img src="{{asset('front/assets/img/logo.png')}}" alt="ماماسیتا"></div>
                    <div>
                        <span class="logo-title text-white" style="color: #9b5fe4 !important;">ماماسیتا</span><br/>
                        <span class="logo-sub text-white-50" style="font-size:.75rem; color: #9b5fe4 !important;">همراه آگاهانه در مسیر مادر شدن</span>
                    </div>
                </div>
                <p class="footer-desc">
                    ماماسیتا بستری برای ارتباط مادران باردار با ماماهای متخصص است تا مسیر بارداری و زایمان را آگاهانه‌تر
                    طی کنند.
                </p>
                <div class="social-links d-flex gap-3 mt-3">
                    <a href="#"><i class="bi bi-instagram"></i></a>
                    <a href="#"><i class="bi bi-twitter-x"></i></a>
                    <a href="#"><i class="bi bi-telegram"></i></a>
                </div>
            </div>

            <!-- Quick links -->
            <div class="col-6 col-md-2">
                <h5 class="footer-heading">دسترسی سریع</h5>
                <ul class="footer-links">
                    <li><a href="#">صفحه اصلی</a></li>
                    <li><a href="{{ route('front.courses.index') }}">دوره‌های آموزشی</a></li>
                    <li><a href="{{ route('front.online-visits.index') }}">ویزیت آنلاین</a></li>
                    <li><a href="{{ route('front.monthly-mamas.index') }}">اشتراک ماهانه </a></li>
                    <li><a href="{{ route('front.doula-mamas.index') }}">مامای همراه</a></li>

                </ul>
            </div>

            <!-- Useful links -->
            <div class="col-6 col-md-2">
                <h5 class="footer-heading">لینک‌های مفید</h5>
                <ul class="footer-links">
                    <li><a href="{{ route('front.blogs.index') }}">وبلاگ</a></li>
                    @foreach($extraPages as $extraPage)
                        <li><a href="{{ route('dynamic.page.show', ['slug' => $extraPage->slug]) }}">{{ $extraPage->title }}</a></li>
                    @endforeach
                </ul>
            </div>

            <!-- Contact / Newsletter -->
            <div class="col-12 col-md-4 mb-5">
                <h5 class="footer-heading">مجوزها و اینماد</h5>
                <div class="trust-badges">
                    <a referrerpolicy='origin' target='_blank' href='https://trustseal.enamad.ir/?id=9206552&Code=I6oV6nQl31Nffg9KrPniL5KovlUavCuX'  class="enamad-badge">
                        <img src="{{ asset('front/assets/img/enamad.jpg') }}" alt="نماد اعتماد الکترونیکی" style="cursor:pointer" code="I6oV6nQl31Nffg9KrPniL5KovlUavCuX">
                    </a>

                    <div id="zibal" class="zibal-badge">
                        <script src="https://zibal.ir/trust/scripts/zibal-trust-v4.js" type="text/javascript"></script>
                    </div>
                </div>


            </div>

        </div>

        <hr class="footer-divider"/>
        <p class="footer-copy text-center">
            © 1405-1406 تمامی حقوق مادی و معنوی این وبسایت متعلق به ماماسیتا است.
        </p>
    </div>
</footer>


<script src="{{asset('front/assets/bootstrap/bootstrap.bundle.min.js')}}"></script>
<script src="{{asset('front/assets/bootstrap/choices.min.js')}}"></script>
<script src="{{asset('front/assets/js/script.js')}}"></script>
@stack('scripts')

</body>
</html>

