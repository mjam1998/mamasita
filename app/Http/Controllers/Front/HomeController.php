<?php

namespace App\Http\Controllers\Front;

use App\Enums\MamaFiled;
use App\Http\Controllers\Controller;
use App\Models\Blog;
use App\Models\Course;
use App\Models\HomeSection;
use App\Models\MamaType;
use App\Models\Page;
use App\Models\Plan;
use App\Models\Province;

class HomeController extends Controller
{
    public function index()
    {
        $homeSection = HomeSection::query()->first();

        $courses = Course::query()->where('is_active', true)->latest()->take(12)->get();

        $blogs = Blog::query()->where('is_active', true)->latest()->take(12)->get();

        $onlineVisitMamas = MamaType::query()
            ->activeOfType(MamaFiled::OnlineVisit)
            ->whereHas('user', fn ($query) => $query->role('mama'))
            ->with(['user.mamaInformation'])
            ->withCount(['approvedComments as approved_comments_count'])
            ->withAvg('approvedComments as approved_comments_avg', 'rate')
            ->inRandomOrder()
            ->take(12)
            ->get();

        $onlineVisitPlan = Plan::query()
            ->where('type', MamaFiled::OnlineVisit)
            ->where('is_active', true)
            ->first();

        $provinces = Province::query()->orderBy('name')->get(['id', 'name']);

        return view('front.index', compact(
            'homeSection',
            'courses',
            'blogs',
            'onlineVisitMamas',
            'onlineVisitPlan',
            'provinces'
        ));
    }

    public function showPage($slug)
    {
        $page = Page::where('slug', $slug)
            ->where('is_active', true)
            ->firstOrFail();

        return view('front.dynamic-page', compact('page'));
    }
}
