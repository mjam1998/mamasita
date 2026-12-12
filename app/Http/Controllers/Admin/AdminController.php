<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\DashboardService;

class AdminController extends Controller
{
    public function index(DashboardService $dashboard)
    {
        return view('admin.index', ['data' => $dashboard->admin()]);
    }
}
