<?php

namespace App\Http\Controllers\Front;

use App\Enums\Status;
use App\Http\Controllers\Controller;
use App\Models\Blog;
use Illuminate\Http\Request;

class BlogController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('q', ''));

        $blogs = Blog::query()
            ->where('is_active', true)
            ->when($search !== '', fn ($query) => $query->where('title', 'like', "%{$search}%"))
            ->withCount(['approvedComments as approved_comments_count'])
            ->latest()
            ->paginate(9)
            ->withQueryString();

        return view('front.blogs.index', compact('blogs', 'search'));
    }

    public function show(Blog $blog)
    {
        abort_unless($blog->is_active, 404);

        $blog->load(['approvedComments.user']);

        $commentsCount = $blog->approvedComments()->count();

        $relatedBlogs = Blog::query()
            ->where('is_active', true)
            ->whereKeyNot($blog->id)
            ->latest()
            ->take(3)
            ->get();

        return view('front.blogs.show', compact('blog', 'commentsCount', 'relatedBlogs'));
    }

    public function storeComment(Request $request, Blog $blog)
    {
        abort_unless($blog->is_active, 404);

        $validated = $request->validate([
            'body' => ['required', 'string', 'max:255'],
        ], [
            'body.required' => 'متن نظر الزامی است.',
            'body.max' => 'متن نظر نمی‌تواند بیشتر از ۲۵۵ کاراکتر باشد.',
        ]);

        $blog->comments()->create([
            'user_id' => $request->user()->id,
            'rate' => 0,
            'body' => $validated['body'],
            'status' => Status::Pending,
        ]);

        return redirect()
            ->route('front.blogs.show', $blog->slug)
            ->with('comment_success', 'نظر شما ثبت شد و پس از تایید مدیر در سایت نمایش داده می‌شود.');
    }
}
