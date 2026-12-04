<?php

namespace App\Http\Controllers\Mama;

use App\Http\Controllers\Controller;

class PanelController extends Controller
{
    public function index()
    {
        return view('panel.user.index');
    }
}
