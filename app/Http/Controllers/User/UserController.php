<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Services\DashboardService;

class UserController extends Controller
{
    public function index(DashboardService $dashboard)
    {
        return view('panel.user.index', ['data' => $dashboard->user(auth()->user())]);
    }
}
