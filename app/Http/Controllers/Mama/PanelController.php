<?php

namespace App\Http\Controllers\Mama;

use App\Http\Controllers\Controller;
use App\Services\DashboardService;

class PanelController extends Controller
{
    public function index(DashboardService $dashboard)
    {
        return view('panel.mama.index', ['data' => $dashboard->mama(auth()->user())]);
    }
}
