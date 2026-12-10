<?php

namespace App\Http\Controllers\Mama;

use App\Enums\Status;
use App\Http\Controllers\Controller;
use App\Models\MamaType;
use Illuminate\Http\Request;

class ActivityDescriptionController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $types = $user->mamaTypes()
            ->orderBy('type')
            ->get();

        return view('panel.mama.activity-descriptions', [
            'user' => $user,
            'types' => $types,
        ]);
    }

    public function update(Request $request, MamaType $mamaType)
    {
        abort_unless($mamaType->user_id === $request->user()->id, 403);

        $data = $request->validate([
            'description' => ['required', 'string', 'max:5000'],
        ], [
            'description.required' => 'متن حوزه فعالیت را وارد کنید.',
            'description.max' => 'متن حوزه فعالیت نباید بیش از ۵۰۰۰ کاراکتر باشد.',
        ]);

        $mamaType->update([
            'pending_description' => $data['description'],
            'description_status' => Status::Pending,
            'description_admin_review' => null,
            'description_submitted_at' => now(),
        ]);

        return back()->with('success', 'متن شما برای بررسی به ادمین ارسال شد.');
    }
}
