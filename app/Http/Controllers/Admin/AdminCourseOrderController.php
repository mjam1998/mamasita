<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CourseOrderStatus;
use App\Http\Controllers\Controller;
use App\Models\CourseOrder;
use App\Services\SpotPlayerService;
use Illuminate\Http\Request;

class AdminCourseOrderController extends Controller
{
    public function index()
    {
        return view('admin.course-order.index');
    }

    public function show(CourseOrder $courseOrder)
    {
        $courseOrder->load([
            'user',
            'course',
            'userPay',
            'successfulUserPay',
            'spotPlayerLicence',
        ]);

        return view('admin.course-order.show', compact('courseOrder'));
    }

    public function issueLicence(Request $request, CourseOrder $courseOrder, SpotPlayerService $spotPlayer)
    {
        abort_unless(
            $courseOrder->status === CourseOrderStatus::Completed,
            422,
            'فقط سفارش‌های تکمیل‌شده امکان صدور لایسنس دارند.'
        );

        if ($courseOrder->spotPlayerLicence()->exists()) {
            return back()->with('error', 'برای این سفارش قبلاً لایسنس صادر شده است.');
        }

        try {
            $spotPlayer->issueLicenceForOrder($courseOrder);
        } catch (\Throwable $exception) {
            report($exception);

            $courseOrder->update(['licence_failed_at' => now()]);

            return back()->with('error', 'صدور لایسنس ناموفق بود: '.$exception->getMessage());
        }

        return back()->with('success', 'لایسنس با موفقیت صادر شد.');
    }
}
