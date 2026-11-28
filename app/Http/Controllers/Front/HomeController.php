<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Models\Blog;
use App\Models\Course;
use App\Models\HomeSection;
use App\Models\Page;

class HomeController extends Controller
{
    public function index()
    {
        $homeSection = HomeSection::query()->first();

        $courses = Course::query()->where('is_active', true)->latest()->take(12)->get();

        $blogs = Blog::query()->where('is_active', true)->latest()->take(12)->get();

        return view('front.index', compact('homeSection', 'courses', 'blogs'));
    }

    public function showPage($slug)
    {
        $page = Page::where('slug', $slug)
            ->where('is_active', true)
            ->firstOrFail();

        return view('front.dynamic-page', compact('page'));
    }
}
