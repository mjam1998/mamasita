<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\UserPay;
use Illuminate\Http\Request;

class UserPayController extends Controller
{
    public function index(Request $request)
    {
        $payments = UserPay::when(! auth()->user()->hasRole('super-admin'), fn ($query) => $query->where('user_id', auth()->user()->id))
            ->with('referenceable')->latest()->paginate(10);

        return view('panel.user-pay.index', compact('payments'));
    }

    public function show(Request $request, UserPay $userPay)
    {
        abort_unless(auth()->user()->hasRole('super-admin') || $userPay->user_id === auth()->user()->id, 404);
        $userPay->load('referenceable');

        return view('panel.user-pay.show', compact('userPay'));
    }
}
