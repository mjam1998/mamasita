<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\SmsService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check()) {
            return redirect()->route('admin.index');
        }

        return view('front.auth.login');
    }

    public function login(Request $request)
    {
        $request->merge([
            'mobile' => $this->toEnglishDigits($request->input('mobile')),
        ]);

        $request->validate([
            'mobile' => ['required', 'regex:/^09\d{9}$/'],
            'password' => ['required', 'string', 'min:4'],
        ], [
            'mobile.required' => 'شماره موبایل الزامی است.',
            'mobile.regex' => 'شماره موبایل باید ۱۱ رقم و با ۰۹ شروع شود.',
            'password.required' => 'رمز عبور الزامی است.',
            'password.min' => 'رمز عبور حداقل ۶ کاراکتر است.',
        ]);

        $credentials = [
            'mobile' => $request->input('mobile'),
            'password' => $request->input('password'),
            'is_active' => true,
        ];

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            // تشخیص پیام دقیقتر: کاربر هست ولی غیرفعال؟
            $inactive = User::where('mobile', $credentials['mobile'])
                ->where('is_active', false)
                ->exists();

            return back()
                ->withInput($request->only('mobile'))
                ->withErrors([
                    'mobile' => $inactive
                        ? 'حساب کاربری شما غیرفعال شده است. با پشتیبانی تماس بگیرید.'
                        : 'شماره موبایل یا رمز عبور اشتباه است.',
                ]);
        }

        $user = Auth::user();

        $isAdmin = $user->hasRole('super-admin');
        $isUser = $user->hasRole('user');

        if ($isAdmin && $isUser) {
            return view('front.auth.select-panel');
        }

        if ($isUser) {
            return redirect()->route('user.index');
        }

        return redirect()->route('admin.index');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    public function showRegister()
    {
        return view('front.auth.register');
    }

    public function register(Request $request, SmsService $sms)
    {
        $request->merge([
            'mobile' => $this->toEnglishDigits($request->input('mobile')),
        ]);

        $request->validate([
            'first_name' => ['required', 'string', 'max:250'],
            'last_name' => ['required', 'string', 'max:250'],
            'mobile' => ['required', 'regex:/^09\d{9}$/', 'unique:users,mobile'],
            'password' => ['required', 'string', 'min:4', 'confirmed'],
        ], [
            'first_name.required' => 'نام الزامی است.',
            'last_name.required' => 'نام خانوادگی الزامی است.',
            'mobile.required' => 'شماره موبایل الزامی است.',
            'mobile.regex' => 'شماره موبایل باید ۱۱ رقم و با ۰۹ شروع شود.',
            'mobile.unique' => 'این شماره قبلاً ثبت شده است.',
            'password.required' => 'رمز عبور الزامی است.',
            'password.min' => 'رمز عبور حداقل ۴ کاراکتر است.',
            'password.confirmed' => 'تکرار رمز عبور مطابقت ندارد.',
        ]);

        $code = $sms->generateCode();

        session([
            'register_data' => [
                'first_name' => $request->first_name,
                'last_name' => $request->last_name,
                'mobile' => $request->mobile,
                'password' => Hash::make($request->password),
            ],
            'otp_code' => $code,
            'otp_expires' => now()->addMinutes(2)->timestamp,
        ]);

        $sms->sendVerificationCode(
            mobile: $request->mobile,
            code: $code,
            name: $request->first_name,
        );

        return redirect()->route('otp.show');
    }

    public function showVerifyOtp()
    {
        if (! session('register_data')) {
            return redirect()->route('register');
        }

        return view('front.auth.verify-otp');
    }

    public function verifyOtp(Request $request)
    {
        $request->validate([
            'otp' => ['required', 'digits:5'],
        ], [
            'otp.required' => 'کد تأیید الزامی است.',
            'otp.digits' => 'کد تأیید باید ۵ رقم باشد.',
        ]);

        if (! session('register_data')) {
            return redirect()->route('register')
                ->withErrors(['otp' => 'جلسه منقضی شده. مجدداً ثبت‌نام کنید.']);
        }

        if (now()->timestamp > session('otp_expires')) {
            return back()->withErrors(['otp' => 'کد تأیید منقضی شده است. مجدداً ارسال کنید.']);
        }

        if ((int) $request->otp !== (int) session('otp_code')) {
            return back()->withErrors(['otp' => 'کد تأیید اشتباه است.']);
        }

        DB::beginTransaction();
        try {

            $data = session('register_data');

            $user = User::create([
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'mobile' => $data['mobile'],
                'password' => $data['password'],
                'is_active' => true,
            ]);

            $user->assignRole('user');

            session()->forget(['register_data', 'otp_code', 'otp_expires']);

            Auth::login($user);

            DB::commit();

            return redirect()->route('user.index');

        } catch (Exception $exception) {

            DB::rollBack();
            Log::error($exception->getMessage());

            return redirect()->route('register');
        }

    }

    public function resendOtp(SmsService $sms)
    {
        if (! session('register_data')) {
            return redirect()->route('register');
        }

        $data = session('register_data');
        $code = $sms->generateCode();

        session([
            'otp_code' => $code,
            'otp_expires' => now()->addMinutes(2)->timestamp,
        ]);

        $sms->sendVerificationCode(
            mobile: $data['mobile'],
            code: $code,
            name: $data['first_name'],
        );

        return back()->with('resent', 'کد جدید ارسال شد.');
    }

    public function showForgotPassword()
    {
        return view('front.auth.forgot-password');
    }

    public function forgotPassword(Request $request, SmsService $sms)
    {
        $request->merge([
            'mobile' => $this->toEnglishDigits($request->input('mobile')),
        ]);

        $request->validate([
            'mobile' => ['required', 'regex:/^09\d{9}$/'],
        ], [
            'mobile.required' => 'شماره موبایل الزامی است.',
            'mobile.regex' => 'شماره موبایل باید ۱۱ رقم و با ۰۹ شروع شود.',
        ]);

        $user = User::where('mobile', $request->mobile)
            ->where('is_active', true)
            ->first();


        if (! $user) {
            return back()->withErrors([
                'mobile' => 'اگر این شماره در سیستم ثبت شده باشد، کد ارسال خواهد شد.',
            ])->withInput();
        }

        $code = $sms->generateCode();

        session([
            'forgot_mobile' => $request->mobile,
            'forgot_otp' => $code,
            'forgot_expires' => now()->addMinutes(2)->timestamp,
        ]);

        $sms->sendVerificationCode(
            mobile: $request->mobile,
            code: $code,
            name: $user->first_name,
        );

        return redirect()->route('my.password.otp.show');
    }

    public function showForgotOtp()
    {
        if (! session('forgot_mobile')) {
            return redirect()->route('password.forgot');
        }

        return view('front.auth.forgot-otp');
    }

    public function verifyForgotOtp(Request $request)
    {
        $request->validate([
            'otp' => ['required', 'digits:5'],
        ], [
            'otp.required' => 'کد تأیید الزامی است.',
            'otp.digits' => 'کد تأیید باید ۵ رقم باشد.',
        ]);

        if (! session('forgot_mobile')) {
            return redirect()->route('password.forgot')
                ->withErrors(['otp' => 'جلسه منقضی شده. مجدداً تلاش کنید.']);
        }

        if (now()->timestamp > session('forgot_expires')) {
            return back()->withErrors(['otp' => 'کد تأیید منقضی شده است. مجدداً ارسال کنید.']);
        }

        if ((int) $request->otp !== (int) session('forgot_otp')) {
            return back()->withErrors(['otp' => 'کد تأیید اشتباه است.']);
        }

        session(['forgot_verified' => true]);
        session()->forget(['forgot_otp', 'forgot_expires']);

        return redirect()->route('my.password.reset.show');
    }

    public function resendForgotOtp(SmsService $sms)
    {
        $mobile = session('forgot_mobile');

        if (! $mobile) {
            return redirect()->route('password.forgot');
        }

        $user = User::where('mobile', $mobile)->first();
        $code = $sms->generateCode();


        session([
            'forgot_otp' => $code,
            'forgot_expires' => now()->addMinutes(2)->timestamp,
        ]);

        $sms->sendVerificationCode(
            mobile: $mobile,
            code: $code,
            name: $user?->first_name ?? '',
        );

        return back()->with('resent', 'کد جدید ارسال شد.');
    }

    public function showResetPassword()
    {
        if (! session('forgot_mobile') || ! session('forgot_verified')) {
            return redirect()->route('password.forgot');
        }

        return view('front.auth.reset-password');
    }

    public function resetPassword(Request $request)
    {
        if (! session('forgot_mobile') || ! session('forgot_verified')) {
            return redirect()->route('password.forgot');
        }

        $request->validate([
            'password' => ['required', 'string', 'min:4', 'confirmed'],
        ], [
            'password.required' => 'رمز عبور الزامی است.',
            'password.min' => 'رمز عبور حداقل ۴ کاراکتر است.',
            'password.confirmed' => 'تکرار رمز عبور مطابقت ندارد.',
        ]);

        $user = User::where('mobile', session('forgot_mobile'))
            ->where('is_active', true)
            ->first();

        if (! $user) {
            session()->forget(['forgot_mobile', 'forgot_verified']);

            return redirect()->route('password.forgot')
                ->withErrors(['mobile' => 'کاربر یافت نشد.']);
        }

        $user->update([
            'password' => Hash::make($request->password),
        ]);

        session()->forget(['forgot_mobile', 'forgot_verified']);

        return redirect()->route('login')
            ->with('success', 'رمز عبور با موفقیت تغییر یافت. وارد شوید.');
    }

    private function toEnglishDigits(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        return str_replace(
            ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹', '٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'],
            ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9', '0', '1', '2', '3', '4', '5', '6', '7', '8', '9'],
            trim($value)
        );
    }
}
