<?php

namespace App\Http\Controllers\User;

use App\Enums\CourseOrderStatus;
use App\Http\Controllers\Controller;
use App\Models\CourseOrder;
use Illuminate\Http\Request;

class UserCourseOrderController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('q', ''));
        $status = $request->query('status', '');

        $orders = CourseOrder::query()
            ->where('user_id', auth()->user()->id)
            ->with('course:id,name,slug,image,image_alt')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('track_number', 'like', "%{$search}%")
                        ->orWhereHas('course', fn ($courseQuery) => $courseQuery
                            ->where('name', 'like', "%{$search}%")
                            ->orWhere('slug', 'like', "%{$search}%"));
                });
            })
            ->when($status !== '' && in_array((int) $status, array_column(CourseOrderStatus::cases(), 'value'), true),
                fn ($query) => $query->where('status', (int) $status))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('panel.course-order.index', [
            'orders' => $orders,
            'search' => $search,
            'selectedStatus' => $status,
            'statuses' => CourseOrderStatus::cases(),
        ]);
    }

    public function show(Request $request, int $courseOrder)
    {
        $order = CourseOrder::query()
            ->where('user_id', auth()->user()->id)
            ->with(['course', 'spotPlayerLicence'])
            ->findOrFail($courseOrder);

        return view('panel.course-order.show', compact('order'));
    }
}
