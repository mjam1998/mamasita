<?php

use App\Http\Controllers\Admin\AdminBlogController;
use App\Http\Controllers\Admin\AdminCallController;
use App\Http\Controllers\Admin\AdminCommentController;
use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Admin\AdminCourseController;
use App\Http\Controllers\Admin\AdminCourseOrderController;
use App\Http\Controllers\Admin\AdminDoulaSubscriptionController;
use App\Http\Controllers\Admin\AdminExtraPageController;
use App\Http\Controllers\Admin\AdminHomeSectionController;
use App\Http\Controllers\Admin\AdminMonthlySubscriptionController;
use App\Http\Controllers\Admin\AdminOnlineVisitController;
use App\Http\Controllers\Admin\AdminPayController;
use App\Http\Controllers\Admin\AdminPlanController;
use App\Http\Controllers\Admin\AdminTicketController;
use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\Admin\AdminUserPayController;
use App\Http\Controllers\Admin\AdminVideoController;
use App\Http\Controllers\Admin\AdminVideoStreamController;
use App\Http\Controllers\Admin\AdminWalletController;
use App\Http\Controllers\Admin\UserListController;
use App\Http\Controllers\Api\LocationController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Front\BlogController;
use App\Http\Controllers\Front\CartController;
use App\Http\Controllers\Front\CourseCheckoutController;
use App\Http\Controllers\Front\CourseController;
use App\Http\Controllers\Front\DoulaCheckoutController;
use App\Http\Controllers\Front\DoulaMamaController;
use App\Http\Controllers\Front\HomeController;
use App\Http\Controllers\Front\MonthlyCheckoutController;
use App\Http\Controllers\Front\MonthlyMamaController;
use App\Http\Controllers\Front\OnlineVisitCheckoutController;
use App\Http\Controllers\Front\OnlineVisitController;
use App\Http\Controllers\Mama\ActivityDescriptionController as MamaActivityDescriptionController;
use App\Http\Controllers\Mama\MamaInformationController;
use App\Http\Controllers\Mama\PanelController as MamaPanelController;
use App\Http\Controllers\Mama\ProfileController as MamaProfileController;
use App\Http\Controllers\Mama\SubscriptionController as MamaSubscriptionController;
use App\Http\Controllers\Mama\TicketController as MamaTicketController;
use App\Http\Controllers\Mama\WalletController as MamaWalletController;
use App\Http\Controllers\MamaDocumentController;
use App\Http\Controllers\Payment\ZibalCallbackController;
use App\Http\Controllers\TicketAttachmentController;
use App\Http\Controllers\TinyMceImageController;
use App\Http\Controllers\User\ProfileController as UserProfileController;
use App\Http\Controllers\User\TicketController as UserTicketController;
use App\Http\Controllers\User\UserController;
use App\Http\Controllers\User\UserCourseOrderController;
use App\Http\Controllers\User\UserPayController;
use App\Http\Controllers\User\UserSubscriptionController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.store');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');
Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'register'])->name('register.store');
Route::get('/verify-otp', [AuthController::class, 'showVerifyOtp'])->name('otp.show');
Route::post('/verify-otp', [AuthController::class, 'verifyOtp'])->name('otp.verify');
Route::post('/resend-otp', [AuthController::class, 'resendOtp'])->name('otp.resend');

Route::middleware(['auth', 'role:pending-mama'])->prefix('/mama')->group(function () {
    Route::get('/information', [MamaInformationController::class, 'edit'])->name('mama.information.edit');
    Route::put('/information', [MamaInformationController::class, 'update'])->name('mama.information.update');
});

Route::prefix('/forgot-password')->group(function () {
    Route::get('/index', [AuthController::class, 'showForgotPassword'])->name('my.password.forgot');
    Route::post('/send', [AuthController::class, 'forgotPassword'])->name('my.password.forgot.send');
    Route::get('/verify', [AuthController::class, 'showForgotOtp'])->name('my.password.otp.show');
    Route::post('/verify', [AuthController::class, 'verifyForgotOtp'])->name('my.password.otp.verify');
    Route::post('/resend', [AuthController::class, 'resendForgotOtp'])->name('my.password.otp.resend');
    Route::get('/reset', [AuthController::class, 'showResetPassword'])->name('my.password.reset.show');
    Route::post('/reset', [AuthController::class, 'resetPassword'])->name('my.password.reset');
});

Route::get('/page/{slug}', [HomeController::class, 'showPage'])->name('dynamic.page.show');

Route::get('/courses/index', [CourseController::class, 'index'])->name('front.courses.index');
Route::get('/courses/{course:slug}', [CourseController::class, 'show'])->name('front.courses.show');
Route::post('/courses/{course:slug}/comments', [CourseController::class, 'storeComment'])
    ->middleware('auth')->name('front.courses.comments.store');

Route::get('/blogs/index', [BlogController::class, 'index'])->name('front.blogs.index');
Route::get('/blogs/{blog:slug}', [BlogController::class, 'show'])->name('front.blogs.show');
Route::post('/blogs/{blog:slug}/comments', [BlogController::class, 'storeComment'])
    ->middleware('auth')->name('front.blogs.comments.store');

Route::get('/online-visits', [OnlineVisitController::class, 'index'])->name('front.online-visits.index');
Route::get('/online-visits/{mamaType}', [OnlineVisitController::class, 'show'])->name('front.online-visits.show');
Route::post('/online-visits/{mamaType}/comments', [OnlineVisitController::class, 'storeComment'])
    ->middleware('auth')->name('front.online-visits.comments.store');

Route::middleware('auth')->group(function () {
    Route::get('/cart', [CartController::class, 'index'])->name('front.cart.index');
    Route::post('/cart/online-visits/{mamaType}', [CartController::class, 'addOnlineVisit'])
        ->name('front.cart.online-visits.store');
    Route::delete('/cart/online-visits', [CartController::class, 'removeOnlineVisit'])
        ->name('front.cart.online-visits.destroy');
    Route::post('/cart/checkout', [OnlineVisitCheckoutController::class, 'checkout'])
        ->name('front.cart.checkout');
    Route::post('/cart/monthly/checkout', [MonthlyCheckoutController::class, 'checkoutFromCart'])
        ->name('front.cart.monthly.checkout');
    Route::post('/cart/monthly/{mamaType}', [CartController::class, 'addMonthly'])
        ->name('front.cart.monthly.store');
    Route::delete('/cart/monthly', [CartController::class, 'removeMonthly'])
        ->name('front.cart.monthly.destroy');
    Route::post('/cart/courses/checkout', [CourseCheckoutController::class, 'checkoutFromCart'])
        ->name('front.cart.courses.checkout');
    Route::post('/cart/courses/{course:slug}', [CartController::class, 'addCourse'])
        ->name('front.cart.courses.store');
    Route::delete('/cart/courses', [CartController::class, 'removeCourse'])
        ->name('front.cart.courses.destroy');
    Route::get('/payments/courses/{courseOrder}/success', [CourseCheckoutController::class, 'success'])
        ->name('front.courses.payment.success');
    Route::get('/payments/online-visits/{onlineVisit}/success', [OnlineVisitCheckoutController::class, 'success'])
        ->name('front.online-visits.payment.success');
    Route::post('/doula-mamas/{mamaType}/checkout', [DoulaCheckoutController::class, 'checkout'])
        ->name('front.doula-mamas.checkout');
    Route::get('/payments/doula/{doulaSubscription}/success', [DoulaCheckoutController::class, 'success'])
        ->name('front.doula-mamas.payment.success');
});

Route::get('/payments/zibal/callback', [ZibalCallbackController::class, 'handle'])
    ->name('payments.zibal.callback');
Route::view('/payments/failed', 'front.payments.failed')->name('front.payments.failed');

Route::get('/doula-mamas', [DoulaMamaController::class, 'index'])->name('front.doula-mamas.index');
Route::get('/doula-mamas/{mamaType}', [DoulaMamaController::class, 'show'])->name('front.doula-mamas.show');
Route::post('/doula-mamas/{mamaType}/comments', [DoulaMamaController::class, 'storeComment'])
    ->middleware('auth')->name('front.doula-mamas.comments.store');

Route::get('/monthly-subscriptions', [MonthlyMamaController::class, 'index'])->name('front.monthly-mamas.index');
Route::get('/monthly-subscriptions/{mamaType}', [MonthlyMamaController::class, 'show'])->name('front.monthly-mamas.show');
Route::post('/monthly-subscriptions/{mamaType}/comments', [MonthlyMamaController::class, 'storeComment'])
    ->middleware('auth')->name('front.monthly-mamas.comments.store');
Route::middleware('auth')->group(function () {
    Route::post('/monthly-subscriptions/{mamaType}/checkout', [MonthlyCheckoutController::class, 'checkout'])
        ->name('front.monthly-mamas.checkout');
    Route::get('/payments/monthly/{monthlySubscription}/success', [MonthlyCheckoutController::class, 'success'])
        ->name('front.monthly-mamas.payment.success');
});

Route::prefix('/locations')->group(function () {
    Route::get('/provinces', [LocationController::class, 'provinces'])->name('locations.provinces');
    Route::get('/provinces/{province}/cities', [LocationController::class, 'getCitiesByProvince'])->name('locations.cities');
});

Route::get('/mama-documents/{mamaInformation}/{type}', [MamaDocumentController::class, 'viewDocument'])->middleware('auth')
    ->name('mamas.documents.view');

Route::prefix('/admin')->middleware(['auth', 'role:super-admin|manage-plan|manage-pay|manage-wallet|
 manage-user-pay|manage-ticket|manage-online-visit|manage-doula-subscription|manage-video|manage-course|manage-monthly-subscription
 |manage-course-order|manage-blog|manage-extra-page|manage-home-section'])
    ->group(function () {
        Route::get('/index', [AdminController::class, 'index'])->name('admin.index');

        Route::middleware('role:super-admin')
            ->group(function () {
                Route::get('/all-users', [UserListController::class, 'allUsers'])->name('admin.list.all');
                Route::get('/all-mama', [UserListController::class, 'allMama'])->name('admin.list.mama');
                Route::get('/all-pending-mama', [UserListController::class, 'allPendingMama'])->name('admin.list.pending.mama');

                Route::prefix('/users')->group(function () {
                    Route::get('/create', [AdminUserController::class, 'create'])->name('admin.users.create');
                    Route::post('/store', [AdminUserController::class, 'store'])->name('admin.users.store');
                    Route::get('/{user}/edit', [AdminUserController::class, 'edit'])->name('admin.users.edit');
                    Route::put('/update/{user}', [AdminUserController::class, 'update'])->name('admin.users.update');
                });

                Route::prefix('/mama')->group(function () {
                    Route::get('/{user}/edit', [AdminUserController::class, 'mamaEdit'])->name('admin.mamas.edit');
                    Route::put('/{mama_information}', [AdminUserController::class, 'mamaUpdate'])->name('admin.mamas.update');

                    Route::get('/{user}/fields', [AdminUserController::class, 'mamaFields'])->name('admin.mamas.fields');
                    Route::put('/{user}/fields', [AdminUserController::class, 'updateMamaFields'])->name('admin.mamas.fields.update');
                    Route::put('/{user}/fields/{mamaType}/description', [AdminUserController::class, 'updateTypeDescription'])
                        ->name('admin.mamas.fields.description');
                });
            });

        Route::post('/upload-image', [TinyMceImageController::class, 'uploadImage'])->name('admin.upload.image');

        Route::post('/users/search', [AdminUserController::class, 'search'])
            ->name('admin.users.search');

        Route::middleware('role:super-admin|manage-plan')
            ->prefix('/plans')->group(function () {
                Route::get('/index', [AdminPlanController::class, 'index'])->name('admin.plan.index');
                Route::get('/create', [AdminPlanController::class, 'create'])->name('admin.plan.create');
                Route::post('/store', [AdminPlanController::class, 'store'])->name('admin.plan.store');
                Route::get('/{plan}/edit', [AdminPlanController::class, 'edit'])->name('admin.plan.edit');
                Route::put('/update/{plan}', [AdminPlanController::class, 'update'])->name('admin.plan.update');
            });

        Route::middleware('role:super-admin|manage-pay')
            ->prefix('/pays')->group(function () {
                Route::get('/index', [AdminPayController::class, 'index'])->name('admin.pay.index');
                Route::get('/create', [AdminPayController::class, 'create'])->name('admin.pay.create');
                Route::post('/store', [AdminPayController::class, 'store'])->name('admin.pay.store');
                Route::get('/show/{admin_pay}', [AdminPayController::class, 'show'])->name('admin.pay.show');
                Route::get('pays/{admin_pay}/status', [AdminPayController::class, 'editStatus'])->name('admin.pay.status.edit');
                Route::put('pays/{admin_pay}/status', [AdminPayController::class, 'updateStatus'])->name('admin.pay.status.update');

                Route::get('/search/mamas', [AdminPayController::class, 'searchMamas'])->name('admin.pay.search.mamas');
                Route::get('/search/user-pays', [AdminPayController::class, 'searchUserPays'])->name('admin.pay.search.user-pays');
            });

        Route::middleware('role:super-admin|manage-wallet')
            ->prefix('/wallets')->group(function () {
                Route::get('/user/{user}', [AdminWalletController::class, 'showUserWallet'])->name('admin.wallets.user');
                Route::get('/transactions/{transaction}', [AdminWalletController::class, 'showTransaction'])->name('admin.wallets.transactions.show');
                Route::get('/user/{user}/transactions/create', [AdminWalletController::class, 'createTransaction'])->name('admin.wallets.transactions.create');
                Route::post('/user/{user}/transactions', [AdminWalletController::class, 'storeTransaction'])->name('admin.wallets.transactions.store');
            });

        Route::middleware('role:super-admin|manage-user-pay')
            ->prefix('/user-pays')->group(function () {
                Route::get('/index', [AdminUserPayController::class, 'index'])->name('admin.user-pays.index');
                Route::get('/show/{user_pay}', [AdminUserPayController::class, 'show'])->name('admin.user-pays.show');
            });

        Route::middleware('role:super-admin|manage-ticket')
            ->prefix('/tickets')->group(function () {
                Route::get('/index', [AdminTicketController::class, 'index'])->name('admin.ticket.index');
                Route::get('/{ticket}', [AdminTicketController::class, 'show'])->name('admin.ticket.show');
                Route::post('/{ticket}/reply', [AdminTicketController::class, 'reply'])->name('admin.ticket.reply');
                Route::patch('/{ticket}/status', [AdminTicketController::class, 'toggleStatus'])
                    ->name('admin.ticket.status');

                // روت دانلود فایل
                Route::get('/{ticket}/attachment/{filename}', [TicketAttachmentController::class, 'viewAttachment'])
                    ->name('admin.ticket.attachment');
            });

        Route::middleware('role:super-admin|manage-online-visit')
            ->prefix('/online-visits')->group(function () {
                Route::get('/index', [AdminOnlineVisitController::class, 'index'])->name('admin.online-visit.index');
                Route::get('/show/{online_visit}', [AdminOnlineVisitController::class, 'show'])->name('admin.online-visit.show');
            });

        Route::middleware('role:super-admin|manage-doula-subscription')
            ->prefix('/doula-subscription')->group(function () {
                Route::get('/index', [AdminDoulaSubscriptionController::class, 'index'])->name('admin.doula-subscription.index');
                Route::get('/{doula_subscription}', [AdminDoulaSubscriptionController::class, 'show'])->name('admin.doula-subscription.show');
            });

        Route::middleware('role:super-admin|manage-video')
            ->prefix('/videos')->group(function () {
                Route::get('/index', [AdminVideoController::class, 'index'])->name('admin.videos.index');
                Route::get('/create', [AdminVideoController::class, 'create'])->name('admin.videos.create');
                Route::post('/store', [AdminVideoController::class, 'store'])->name('admin.videos.store');
                Route::get('/{video}/edit', [AdminVideoController::class, 'edit'])->name('admin.videos.edit');
                Route::put('/{video}/update', [AdminVideoController::class, 'update'])->name('admin.videos.update');

            });

        Route::middleware('role:super-admin|manage-video')
            ->get('/videos/{video}/stream', [AdminVideoStreamController::class, 'stream'])
            ->name('admin.videos.stream');

        Route::middleware('role:super-admin|manage-course')
            ->prefix('/courses')->group(function () {
                Route::get('/index', [AdminCourseController::class, 'index'])->name('admin.courses.index');
                Route::post('/search', [AdminCourseController::class, 'search'])->name('admin.courses.search');
                Route::get('/create', [AdminCourseController::class, 'create'])->name('admin.courses.create');
                Route::post('/store', [AdminCourseController::class, 'store'])->name('admin.courses.store');
                Route::get('/{course}/edit', [AdminCourseController::class, 'edit'])->name('admin.courses.edit');
                Route::put('/{course}/update', [AdminCourseController::class, 'update'])->name('admin.courses.update');
            });

        Route::middleware('role:super-admin|manage-course|manage-blog')
            ->prefix('/comments')->group(function () {
                Route::get('/index', [AdminCommentController::class, 'index'])->name('admin.comments.index');
            });

        Route::middleware('role:super-admin|manage-monthly-subscription')
            ->prefix('/monthly-subscriptions')->group(function () {
                Route::get('/index', [AdminMonthlySubscriptionController::class, 'index'])->name('admin.monthly-subscriptions.index');
                Route::get('/show/{monthly_subscription}', [AdminMonthlySubscriptionController::class, 'show'])->name('admin.monthly-subscriptions.show');
            });

        Route::middleware('role:super-admin|manage-monthly-subscription')
            ->prefix('/calls')->group(function () {
                Route::get('/index', [AdminCallController::class, 'index'])->name('admin.calls.index');
                Route::get('/show/{call}', [AdminCallController::class, 'show'])->name('admin.calls.show');

                Route::get('/by-subscription/{track_number}', [AdminCallController::class, 'bySubscription'])
                    ->name('admin.calls.by-subscription');
            });

        Route::middleware('role:super-admin|manage-course-order')
            ->prefix('/course-orders')->group(function () {
                Route::get('/index', [AdminCourseOrderController::class, 'index'])->name('admin.course-orders.index');
                Route::get('/show/{course_order}', [AdminCourseOrderController::class, 'show'])->name('admin.course-orders.show');
                Route::post('/{course_order}/licence', [AdminCourseOrderController::class, 'issueLicence'])->name('admin.course-orders.licence');
            });

        Route::middleware('role:super-admin|manage-blog')
            ->prefix('/blogs')->group(function () {
                Route::get('/index', [AdminBlogController::class, 'index'])->name('admin.blogs.index');
                Route::get('/create', [AdminBlogController::class, 'create'])->name('admin.blogs.create');
                Route::post('/store', [AdminBlogController::class, 'store'])->name('admin.blogs.store');
                Route::get('/edit/{blog}', [AdminBlogController::class, 'edit'])->name('admin.blogs.edit');
                Route::put('/update/{blog}', [AdminBlogController::class, 'update'])->name('admin.blogs.update');
            });

        Route::middleware('role:super-admin|manage-extra-page')
            ->prefix('/extra-pages')->group(function () {
                Route::get('/index', [AdminExtraPageController::class, 'index'])->name('admin.extra-pages.index');
                Route::get('/create', [AdminExtraPageController::class, 'create'])->name('admin.extra-pages.create');
                Route::post('/store', [AdminExtraPageController::class, 'store'])->name('admin.extra-pages.store');
                Route::get('/edit/{page}', [AdminExtraPageController::class, 'edit'])->name('admin.extra-pages.edit');
                Route::put('/update/{page}', [AdminExtraPageController::class, 'update'])->name('admin.extra-pages.update');
            });

        Route::middleware('role:super-admin|manage-home-section')
            ->prefix('/home-section')->group(function () {
                Route::get('/edit', [AdminHomeSectionController::class, 'edit'])->name('admin.home-section.edit');
                Route::put('/update', [AdminHomeSectionController::class, 'update'])->name('admin.home-section.update');
            });

    });

Route::middleware(['auth', 'role:super-admin|user'])
    ->prefix('/user')->group(function () {
        Route::get('/index', [UserController::class, 'index'])->name('user.index');
        Route::get('/profile', [UserProfileController::class, 'edit'])->name('user.profile.edit');
        Route::put('/profile', [UserProfileController::class, 'update'])->name('user.profile.update');

        Route::get('/pays', [UserPayController::class, 'index'])->name('user.pays.index');
        Route::get('/pays/{userPay}', [UserPayController::class, 'show'])->name('user.pays.show');

        Route::get('/course-orders', [UserCourseOrderController::class, 'index'])->name('user.course-orders.index');
        Route::get('/course-orders/{courseOrder}', [UserCourseOrderController::class, 'show'])->name('user.course-orders.show');
        Route::post('/course-orders/{courseOrder}/pay', [UserCourseOrderController::class, 'pay'])->name('user.course-orders.pay');

        Route::prefix('/subscriptions')->name('user.subscriptions.')->group(function () {
            Route::get('/online-visits', [UserSubscriptionController::class, 'onlineVisits'])->name('online-visits');
            Route::post('/online-visits/{onlineVisit}/pay', [UserSubscriptionController::class, 'payOnlineVisit'])->name('online-visits.pay');
            Route::get('/doula', [UserSubscriptionController::class, 'doula'])->name('doula');
            Route::post('/doula/{doulaSubscription}/pay', [UserSubscriptionController::class, 'payDoula'])->name('doula.pay');
            Route::get('/monthly', [UserSubscriptionController::class, 'monthly'])->name('monthly');
            Route::post('/monthly/{monthlySubscription}/pay', [UserSubscriptionController::class, 'payMonthly'])->name('monthly.pay');
            Route::get('/monthly/{subscription}/calls/{call}', [UserSubscriptionController::class, 'showCall'])->name('calls.show');
            Route::get('/monthly/{subscription}/weekly-videos/{weeklyVideo}', [UserSubscriptionController::class, 'showWeeklyVideo'])->name('weekly-videos.show');
            Route::post('/doula/{subscription}/status', [UserSubscriptionController::class, 'updateDoulaStatus'])->name('doula.status');
            Route::post('/calls/{call}/feedback', [UserSubscriptionController::class, 'saveCallFeedback'])->name('calls.feedback');
            Route::get('/weekly-videos/{weeklyVideo}/stream', [UserSubscriptionController::class, 'streamWeeklyVideo'])->name('weekly-videos.stream');
            Route::post('/weekly-videos/{weeklyVideo}/seen', [UserSubscriptionController::class, 'markWeeklyVideoSeen'])->name('weekly-videos.seen');
            Route::post('/weekly-videos/{weeklyVideo}/feedback', [UserSubscriptionController::class, 'saveWeeklyVideoFeedback'])->name('weekly-videos.feedback');
            Route::get('/{type}/{subscription}', [UserSubscriptionController::class, 'show'])->name('show');
        });

        Route::get('/tickets', [UserTicketController::class, 'index'])->name('user.tickets.index');
        Route::get('/tickets/create', [UserTicketController::class, 'create'])->name('user.tickets.create');
        Route::post('/tickets', [UserTicketController::class, 'store'])->name('user.tickets.store');
        Route::get('/tickets/{ticket}', [UserTicketController::class, 'show'])->name('user.tickets.show');
        Route::post('/tickets/{ticket}/reply', [UserTicketController::class, 'reply'])->name('user.tickets.reply');
        Route::get('/tickets/{ticket}/attachment/{filename}', [UserTicketController::class, 'attachment'])->name('user.tickets.attachment');
    });

Route::middleware(['auth', 'role:super-admin|mama'])
    ->prefix('/mama')->group(function () {

        Route::put('/profile', [MamaProfileController::class, 'update'])->name('mama.profile.update');
        Route::get('/profile', [MamaProfileController::class, 'edit'])->name('mama.profile.edit');

        Route::get('/index', [MamaPanelController::class, 'index'])->name('mama.index');

        Route::get('/activity-descriptions', [MamaActivityDescriptionController::class, 'index'])
            ->name('mama.activity-descriptions.index');
        Route::put('/activity-descriptions/{mamaType}', [MamaActivityDescriptionController::class, 'update'])
            ->name('mama.activity-descriptions.update');

        Route::get('/wallet', [MamaWalletController::class, 'index'])->name('mama.wallet.index');
        Route::get('/wallet/payments', [MamaWalletController::class, 'payments'])->name('mama.wallet.payments');
        Route::post('/wallet/payments', [MamaWalletController::class, 'requestPayment'])->name('mama.wallet.payments.store');

        Route::prefix('/subscriptions')->name('mama.subscriptions.')->group(function () {
            Route::get('/online-visits', [MamaSubscriptionController::class, 'onlineVisits'])->name('online-visits');
            Route::get('/doula', [MamaSubscriptionController::class, 'doula'])->name('doula');
            Route::get('/monthly', [MamaSubscriptionController::class, 'monthly'])->name('monthly');
            Route::get('/{type}/{subscription}', [MamaSubscriptionController::class, 'show'])->name('show');
            Route::post('/doula/{subscription}/status', [MamaSubscriptionController::class, 'updateDoulaStatus'])->name('doula.status');
            Route::get('/monthly/{subscription}/calls/{call}', [MamaSubscriptionController::class, 'showCall'])->name('calls.show');
            Route::put('/monthly/{subscription}/calls/{call}', [MamaSubscriptionController::class, 'updateCall'])->name('calls.update');
            Route::put('/doula/{subscription}/description', [MamaSubscriptionController::class, 'updateDoulaDescription'])->name('doula.description');
        });

        Route::get('/tickets', [MamaTicketController::class, 'index'])->name('mama.tickets.index');
        Route::get('/tickets/create', [MamaTicketController::class, 'create'])->name('mama.tickets.create');
        Route::post('/tickets', [MamaTicketController::class, 'store'])->name('mama.tickets.store');
        Route::get('/tickets/{ticket}', [MamaTicketController::class, 'show'])->name('mama.tickets.show');
        Route::post('/tickets/{ticket}/reply', [MamaTicketController::class, 'reply'])->name('mama.tickets.reply');
        Route::get('/tickets/{ticket}/attachment/{filename}', [MamaTicketController::class, 'attachment'])->name('mama.tickets.attachment');

    });
