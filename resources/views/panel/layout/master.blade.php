<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <meta name="description" content=" پنل کاربری ماماسیتا"/>
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <link rel="icon" type="image/x-icon" href="{{asset('front/assets/img/logo.png')}}">
    <link rel="icon" type="image/png" href="{{asset('front/assets/img/logo.png')}}">

    @if(auth()->user()->hasRole('user'))
        <title>پنل کاربری ماماسیتا</title>
    @else
        <title>پنل ماما ماماسیتا</title>
    @endif
    <link rel="stylesheet" href="{{asset('front/assets/bootstrap/bootstrap.rtl.min.css')}}"/>
    <link rel="stylesheet" href="{{asset('front/assets/bootstrap/bootstrap-icons.css')}}"/>
    <link href="{{asset('front/assets/bootstrap/choices.min.css')}}" rel="stylesheet" />
    <link href="{{asset('front/assets/fonts/vazirmatn-font-face.css')}}" rel="stylesheet"/>
    <link rel="stylesheet" href="{{asset('admin/assets/css/persianDatepicker-default.css')}}"/>
    <link href="{{asset('front/assets/bootstrap/tagify.css')}}" rel="stylesheet">

    <link rel="stylesheet" href="{{asset('admin/assets/css/style.css')}}"/>
    <link rel="stylesheet" href="{{ asset('admin/assets/css/panel.css') }}"/>
    <link rel="stylesheet" href="{{ asset('admin/assets/css/dashboard.css') }}"/>

    @livewireStyles
    @stack('styles')
</head>
<body>
<div class="admin-shell">
    <aside class="admin-sidebar" id="adminSidebar">
        <div class="sidebar-brand">
            <div class=""><img src="{{asset('front/assets/img/logo.png')}}" style="width: 80px;height: 60px;"
                               alt="ماماسیتا"></div>
            <div><strong>ماماسیتا</strong>
                @if(auth()->user()->hasRole('user'))
                <span>پنل کاربری</span>
                @else
                    <span>پنل ماما</span>
                @endif
            </div>
            <button
                class="icon-btn sidebar-close d-lg-none"
                id="closeSidebar"
                type="button"
                aria-label="بستن منو"
            >
                <i class="bi bi-x-lg"></i>
            </button>
        </div>

        <nav class="sidebar-nav" aria-label="منوی مدیریت">
            <span class="nav-heading">منوی اصلی</span>
            @php($isMamaPanel = auth()->user()->hasAnyRole(['mama', 'pending-mama']))

            @if(auth()->user()->hasRole('user') || auth()->user()->hasRole('super-admin') || auth()->user()->hasRole('mama'))
            <a
                class="sidebar-link {{ request()->routeIs('user.index', 'mama.index') ? 'active' : '' }}"
                data-page="courses"
                data-title="  داشبورد"
                type="button"
                href="{{ route($isMamaPanel ? 'mama.index' : 'user.index') }}"
            >
                <i class="bi  bi-grid-1x2-fill"></i><span> داشبورد </span>
            </a>

            <a class="sidebar-link {{ request()->routeIs('user.profile.*', 'mama.profile.*') ? 'active' : '' }}" href="{{ route($isMamaPanel ? 'mama.profile.edit' : 'user.profile.edit') }}">
                <i class="bi bi-person-vcard"></i><span>پروفایل کاربری</span>
            </a>
            @endif
            @if(auth()->user()->hasRole('user') || auth()->user()->hasRole('super-admin'))
                <a class="sidebar-link {{ request()->routeIs('user.pays.*') ? 'active' : '' }}" href="{{ route('user.pays.index') }}">
                    <i class="bi bi-receipt-cutoff"></i><span>پرداخت‌های من</span>
                </a>
                <a class="sidebar-link {{ request()->routeIs('user.course-orders.*') ? 'active' : '' }}" href="{{ route('user.course-orders.index') }}">
                    <i class="bi bi-mortarboard"></i><span>سفارش‌های دوره</span>
                </a>
                <a class="sidebar-link {{ request()->routeIs('user.subscriptions.online-visits') ? 'active' : '' }}" href="{{ route('user.subscriptions.online-visits') }}">
                    <i class="bi bi-camera-video"></i><span>ویزیت آنلاین من</span>
                </a>
                <a class="sidebar-link {{ request()->routeIs('user.subscriptions.doula') ? 'active' : '' }}" href="{{ route('user.subscriptions.doula') }}">
                    <i class="bi bi-heart-pulse"></i><span>ماما همراه من</span>
                </a>
                <a class="sidebar-link {{ request()->routeIs('user.subscriptions.monthly') ? 'active' : '' }}" href="{{ route('user.subscriptions.monthly') }}">
                    <i class="bi bi-calendar2-check"></i><span>اشتراک ماهانه من</span>
                </a>
            @endif
            @if(auth()->user()->hasRole('mama'))
                <a class="sidebar-link {{ request()->routeIs('mama.activity-descriptions.*') ? 'active' : '' }}" href="{{ route('mama.activity-descriptions.index') }}">
                    <i class="bi bi-file-earmark-text"></i><span>متن حوزه‌های فعالیت</span>
                </a>
                <a class="sidebar-link {{ request()->routeIs('mama.wallet.index') ? 'active' : '' }}" href="{{ route('mama.wallet.index') }}">
                    <i class="bi bi-wallet2"></i><span>کیف پول من</span>
                </a>
                <a class="sidebar-link {{ request()->routeIs('mama.wallet.payments*') ? 'active' : '' }}" href="{{ route('mama.wallet.payments') }}">
                    <i class="bi bi-cash-coin"></i><span>درخواست‌های پرداخت</span>
                </a>
                <a class="sidebar-link {{ request()->routeIs('mama.subscriptions.online-visits') ? 'active' : '' }}" href="{{ route('mama.subscriptions.online-visits') }}">
                    <i class="bi bi-camera-video"></i><span>ویزیت‌های آنلاین</span>
                </a>
                <a class="sidebar-link {{ request()->routeIs('mama.subscriptions.doula') ? 'active' : '' }}" href="{{ route('mama.subscriptions.doula') }}">
                    <i class="bi bi-heart-pulse"></i><span>اشتراک‌های ماما همراه</span>
                </a>
                <a class="sidebar-link {{ request()->routeIs('mama.subscriptions.monthly') || request()->routeIs('mama.subscriptions.calls.*') ? 'active' : '' }}" href="{{ route('mama.subscriptions.monthly') }}">
                    <i class="bi bi-calendar2-check"></i><span>اشتراک‌های ماهانه</span>
                </a>
            @endif
            @if(auth()->user()->hasRole('user') || auth()->user()->hasRole('super-admin') || auth()->user()->hasRole('mama'))
            <a class="sidebar-link {{ request()->routeIs('user.tickets.*', 'mama.tickets.*') ? 'active' : '' }}" href="{{ route($isMamaPanel ? 'mama.tickets.index' : 'user.tickets.index') }}">
                <i class="bi bi-chat-dots"></i><span>تیکت‌های پشتیبانی</span>
            </a>
            @endif

            <a
                class="sidebar-link "
                data-page="courses"
                data-title=" تنظیمات صفحه اصلی"
                type="button"
                href="{{route('home')}}"
            >
                <i class="bi bi-arrow-through-heart"></i><span> بازگشت به سایت</span>
            </a>
        </nav>

         <div class="sidebar-help">
          <div class="help-icon"><i class="bi bi-headset"></i></div>
          <strong>نیاز به راهنمایی دارید؟</strong>
          <span>تیم پشتیبانی کنار شماست</span>
             <button type="button" onclick="window.location.href='{{  route($isMamaPanel ? 'mama.tickets.index' : 'user.tickets.index') }}'">
                 ارتباط با پشتیبانی
             </button>

         </div>
        <form
            action="{{route('logout')}}"
            method="post"
        >
            @csrf

            <button class="logout-button" type="submit" style="text-decoration: none">
                <i class="bi bi-box-arrow-right"></i>خروج از حساب
            </button>
        </form>

    </aside>

    <button
        class="sidebar-backdrop d-none"
        id="sidebarBackdrop"
        type="button"
        aria-label="بستن منو"
    ></button>

    <div class="admin-main">
        <header class="topbar">
            <div class="d-flex align-items-center gap-2">
                <button
                    class="icon-btn d-lg-none"
                    id="openSidebar"
                    type="button"
                    aria-label="باز کردن منو"
                >
                    <i class="bi bi-list"></i>
                </button>
                {{--                <div class="search-box">--}}
                {{--                    <i class="bi bi-search"></i>--}}
                {{--                    <input--}}
                {{--                        id="panelSearch"--}}
                {{--                        type="search"--}}
                {{--                        placeholder="جستجو در پنل..."--}}
                {{--                        aria-label="جستجو"--}}
                {{--                    />--}}
                {{--                    <span class="search-shortcut">⌘ K</span>--}}
                {{--                </div>--}}
            </div>
            <div class="topbar-actions">
{{--                <button class="icon-btn notification-btn" type="button" aria-label="اعلان‌ها">--}}
{{--                    <i class="bi bi-bell"></i><span></span>--}}
{{--                </button>--}}

                <a class="btn" id="home-retutn-btn" href="{{route('home')}}" type="button" aria-label="بازگشت به سایت">
                    <i class="bi bi-arrow-through-heart"></i>
                    <span>بازگشت به سایت</span>
                </a>

                <div class="topbar-divider"></div>
                <button class="profile-button" type="button">
                    <span class="profile-avatar">م</span>
                    <span class="profile-copy"><strong>{{auth()->user()->first_name .' '.auth()->user()->last_name}}</strong></span>
                    <i class="bi bi-chevron-down"></i>
                </button>
            </div>
        </header>
        <main class="content-area" >

            @yield('content')

        </main>

    </div>
</div>

<script  src="{{asset('front/assets/bootstrap/bootstrap.bundle.min.js')}}"></script>
<script src="{{asset('admin/assets/js/script.js')}}"></script>
<script src="{{asset('front/assets/bootstrap/choices.min.js')}}"></script>
<script src="{{asset('front/assets/bootstrap/jquery-3.6.0.min.js')}}"></script>
<script src="{{asset('admin/assets/js/persianDatepicker.min.js')}}"></script>
<script src="{{asset('front/assets/bootstrap/tagify.js')}}"></script>

<script type="text/javascript">
    $(document).ready(function() {
        $('#persianDate').persianDatepicker({
            format: 'YYYY/MM/DD',
            autoClose: true,
            observer: true,

            position: 'auto',
            toolbox: {
                calendarSwitch: { enabled: false }
            },
            altField: '#hiddenDate', // اختیاری
            navigator: {
                enabled: true
            },
            // مهم‌ترین بخش:
            initialValue: false,
            calendar: {
                persian: {
                    leapYearMode: 'astronomical'
                }
            },
            // موقعیت تقویم
            placement: 'bottom' // یا 'top' یا 'auto'
        });
    });
</script>
@livewireScripts

@stack('scripts')

</body>
</html>

