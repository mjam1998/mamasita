<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;

class AdminCommentController extends Controller
{
    public function index()
    {
        return view('admin.comment.index');
    }
}
