<?php

namespace App\Http\Controllers\Front;

use App\Enums\Status;
use App\Enums\VideoType;
use App\Http\Controllers\Controller;
use App\Models\Course;
use Illuminate\Http\Request;

class CourseController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('q', ''));

        $courses = Course::query()
            ->where('is_active', true)
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('slug', 'like', "%{$search}%");
                });
            })
            ->withCount(['approvedComments as approved_comments_count'])
            ->latest()
            ->paginate(9)
            ->withQueryString();

        return view('front.courses.index', compact('courses', 'search'));
    }

    public function show(Course $course)
    {
        abort_unless($course->is_active, 404);

        $course->load(['approvedComments.user']);

        $freeVideos = $course->freeVideos()
            ->where('is_active', true)
            ->where('type', VideoType::Course)
            ->orderBy('sort')
            ->get();

        $ratingAverage = round((float) $course->approvedComments()->avg('rate'), 1);

        $commentsCount = $course->approvedComments()->count();

        return view('front.courses.show', compact('course', 'freeVideos', 'ratingAverage', 'commentsCount'));
    }

    public function storeComment(Request $request, Course $course)
    {
        abort_unless($course->is_active, 404);

        $validated = $request->validate([
            'rate' => ['nullable', 'integer', 'between:0,5'],
            'body' => ['required', 'string', 'max:255'],
        ], [
            'body.required' => 'متن نظر الزامی است.',
            'body.max' => 'متن نظر نمی‌تواند بیشتر از ۲۵۵ کاراکتر باشد.',
            'rate.between' => 'امتیاز انتخاب‌شده معتبر نیست.',
        ]);

        $course->comments()->create([
            'user_id' => $request->user()->id,
            'rate' => $validated['rate'] ?? 0,
            'body' => $validated['body'],
            'status' => Status::Pending,
        ]);

        return redirect()
            ->route('front.courses.show', $course->slug)
            ->with('comment_success', 'نظر شما ثبت شد و پس از تایید مدیر در سایت نمایش داده می‌شود.');
    }
}
