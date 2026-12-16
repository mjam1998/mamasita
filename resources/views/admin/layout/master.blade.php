<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <meta name="description" content=" پنل مدیریت ماماسیتا"/>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>پنل مدیریت ماماسیتا</title>

    <link rel="icon" type="image/x-icon" href="{{asset('front/assets/img/logo.png')}}">
    <link rel="icon" type="image/png" href="{{asset('front/assets/img/logo.png')}}">

    <link rel="stylesheet" href="{{asset('front/assets/bootstrap/bootstrap.rtl.min.css')}}"/>
    <link rel="stylesheet" href="{{asset('front/assets/bootstrap/bootstrap-icons.css')}}"/>
    <link href="{{asset('front/assets/bootstrap/choices.min.css')}}" rel="stylesheet" />
    <link href="{{asset('front/assets/fonts/vazirmatn-font-face.css')}}" rel="stylesheet"/>
    <link rel="stylesheet" href="{{asset('admin/assets/css/persianDatepicker-default.css')}}"/>
    <link href="{{asset('front/assets/bootstrap/tagify.css')}}" rel="stylesheet">

    <link rel="stylesheet" href="{{asset('admin/assets/css/style.css')}}"/>
    <link rel="stylesheet" href="{{asset('admin/assets/css/dashboard.css')}}"/>

    @livewireStyles
    @stack('styles')
</head>
<body>
<div class="admin-shell">
    <aside class="admin-sidebar" id="adminSidebar">
        <div class="sidebar-brand">
            <div class=""><img src="{{asset('front/assets/img/logo.png')}}" style="width: 80px;height: 60px;"
                               alt="ماماسیتا"></div>
            <div><strong>ماماسیتا</strong><span>پنل مدیریت</span></div>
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


            <a
                class="sidebar-link {{ request()->routeIs('admin.index') ? 'active' : '' }}"
                data-page="courses"
                data-title="  داشبورد"
                type="button"
                href="{{route('admin.index')}}"
            >
                <i class="bi  bi-grid-1x2-fill"></i><span> داشبورد </span>
            </a>

            @hasrole('super-admin|manage-course|manage-blog')
            <a
                class="sidebar-link {{ request()->routeIs('admin.comments.*') ? 'active' : '' }}"
                data-page="comments"
                data-title="مدیریت نظرات"
                type="button"
                href="{{route('admin.comments.index')}}"
            >
                <i class="bi bi-chat-dots"></i><span> مدیریت نظرات </span>
            </a>
            @endhasrole

            @hasrole('super-admin|manage-course')
            <a
                class="sidebar-link {{ request()->routeIs('admin.courses.*') ? 'active' : '' }}"
                data-page="courses"
                data-title="  دوره‌های آموزشی"
                type="button"
                href="{{route('admin.courses.index')}}"
            >
                <i class="bi  bi-play-btn"></i><span> دوره‌های آموزشی </span>
            </a>
            @endhasrole

            @hasrole('super-admin|manage-course-order')
            <a
                class="sidebar-link {{ request()->routeIs('admin.course-orders.*') ? 'active' : '' }}"
                data-page="courses"
                data-title=" سفارشات دوره آموزشی"
                type="button"
                href="{{route('admin.course-orders.index')}}"
            >
                <i class="bi bi-bag-heart"></i><span> سفارشات دوره آموزشی </span>
            </a>
            @endhasrole

            @hasrole('super-admin|manage-plan')
            <a
                class="sidebar-link {{ request()->routeIs('admin.plan.*') ? 'active' : '' }}"
                data-page="courses"
                data-title=" پلن ها"
                type="button"
                href="{{route('admin.plan.index')}}"
            >
                <i class="bi bi-gem"></i><span>پلن ها </span>
            </a>
            @endhasrole

            @hasrole('super-admin')
            <!-- آیتم بازشوی کاربران -->
            <div class="sidebar-dropdown">
                <button
                    class="sidebar-link w-100 {{ request()->routeIs('admin.list.*') ? 'active' : '' }}"
                    type="button"
                    data-bs-toggle="collapse"
                    data-bs-target="#usersSubmenu"
                    aria-expanded="false"
                    aria-controls="usersSubmenu"
                >
                    <i class="bi-person-hearts"></i>
                    <span>لیست کاربران</span>
                    <i class="bi bi-chevron-down submenu-arrow ms-auto"></i>
                </button>

                <div class="collapse sidebar-submenu" id="usersSubmenu">
                    <ul class="submenu-list">
                        <li>
                            <a href="{{route('admin.list.all')}}" class="sidebar-sublink ">
                                <span class="sublink-dot"></span>
                                <span>همه کاربران</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{route('admin.list.mama')}}" class="sidebar-sublink">
                                <span class="sublink-dot"></span>
                                <span>ماماها</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{route('admin.list.pending.mama')}}" class="sidebar-sublink">
                                <span class="sublink-dot"></span>
                                <span>ماماهای درانتظار بررسی</span>
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
            @endhasrole

            @hasrole('super-admin|manage-pay')
            <a
                class="sidebar-link {{ request()->routeIs('admin.pay.*') ? 'active' : '' }}"
                data-page="courses"
                data-title=" پرداخت ها"
                type="button"
                href="{{route('admin.pay.index')}}"
            >
                <i class="bi bi-cash-coin"></i><span>پرداخت‌های سایت </span>
            </a>
            @endhasrole

            @hasrole('super-admin|manage-user-paymanage-course')
            <a
                class="sidebar-link {{ request()->routeIs('admin.user-pays.*') ? 'active' : '' }}"
                data-page="courses"
                data-title=" پرداخت ها"
                type="button"
                href="{{route('admin.user-pays.index')}}"
            >
                <i class="bi bi-receipt-cutoff"></i><span>پرداخت‌های کاربران </span>
            </a>
            @endhasrole

            @hasrole('super-admin|manage-online-visit')
            <a
                class="sidebar-link {{ request()->routeIs('admin.online-visit.*') ? 'active' : '' }}"
                data-page="courses"
                data-title=" لیست اشتراک ویزیت انلاین"
                type="button"
                href="{{route('admin.online-visit.index')}}"
            >
                <i class="bi bi-phone"></i><span> اشتراک های ویزیت آنلاین </span>
            </a>
            @endhasrole

            @hasrole('super-admin|manage-doula-subscription')
            <a
                class="sidebar-link {{ request()->routeIs('admin.doula-subscription.*') ? 'active' : '' }}"
                data-page="courses"
                data-title=" لیست اشتراک ماما همراه"
                type="button"
                href="{{route('admin.doula-subscription.index')}}"
            >
                <i class="bi bi-heart-pulse-fill"></i><span> اشتراک های ماما همراه </span>
            </a>
            @endhasrole

            @hasrole('super-admin|manage-monthly-subscription')
            <a
                class="sidebar-link {{ request()->routeIs('admin.monthly-subscriptions.*') ? 'active' : '' }}"
                data-page="courses"
                data-title=" لیست اشتراک ماهانه"
                type="button"
                href="{{route('admin.monthly-subscriptions.index')}}"
            >
                <i class="bi bi-calendar2-check-fill"></i><span> اشتراک های ماهانه </span>
            </a>
            @endhasrole

            @hasrole('super-admin|manage-ticket')
            <a
                class="sidebar-link {{ request()->routeIs('admin.ticket.*') ? 'active' : '' }}"
                data-page="courses"
                data-title=" تیکت ها"
                type="button"
                href="{{route('admin.ticket.index')}}"
            >
                <i class="bi bi-chat-dots"></i><span>تیکت ها </span>
            </a>
            @endhasrole

            @hasrole('super-admin|manage-video')
            <a
                class="sidebar-link {{ request()->routeIs('admin.videos.*') ? 'active' : '' }}"
                data-page="courses"
                data-title=" ویدئو ها"
                type="button"
                href="{{route('admin.videos.index')}}"
            >
                <i class="bi bi-film"></i><span>ویدئو ها </span>
            </a>
            @endhasrole

            @hasrole('super-admin|manage-monthly-subscription')
            <a
                class="sidebar-link {{ request()->routeIs('admin.calls.*') ? 'active' : '' }}"
                data-page="courses"
                data-title=" تماس ها"
                type="button"
                href="{{route('admin.calls.index')}}"
            >
                <i class="bi bi-telephone"></i><span>تماس ها </span>
            </a>
            @endhasrole

            @hasrole('super-admin|manage-blog')
            <a
                class="sidebar-link {{ request()->routeIs('admin.blogs.*') ? 'active' : '' }}"
                data-page="courses"
                data-title=" مقالات"
                type="button"
                href="{{route('admin.blogs.index')}}"
            >
                <i class="bi bi-file-earmark-text"></i><span> مقالات </span>
            </a>
            @endhasrole

            <span class="nav-heading secondary-heading">مدیریت سیستم</span>

            @hasrole('super-admin|manage-extra-page')
            <a
                class="sidebar-link {{ request()->routeIs('admin.extra-pages.*') ? 'active' : '' }}"
                data-page="courses"
                data-title=" صفحات اضافه"
                type="button"
                href="{{route('admin.extra-pages.index')}}"
            >
                <i class="bi bi-browser-chrome"></i><span> صفحات اضافه </span>
            </a>
            @endhasrole

            @hasrole('super-admin|manage-home-section')
            <a
                class="sidebar-link {{ request()->routeIs('admin.home-section.*') ? 'active' : '' }}"
                data-page="courses"
                data-title=" تنظیمات صفحه اصلی"
                type="button"
                href="{{route('admin.home-section.edit')}}"
            >
                <i class="bi bi-gear"></i><span> تنظیمات صفحه اصلی </span>
            </a>
            @endhasrole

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

        <!-- <div class="sidebar-help">
          <div class="help-icon"><i class="bi bi-headset"></i></div>
          <strong>نیاز به راهنمایی دارید؟</strong>
          <span>تیم پشتیبانی کنار شماست</span>
          <button type="button">ارتباط با پشتیبانی</button>
        </div> -->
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

