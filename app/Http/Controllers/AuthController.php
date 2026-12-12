<?php

namespace App\Http\Controllers;

use App\Enums\MamaInformationStatus;
use App\Models\City;
use App\Models\Province;
use App\Models\User;
use App\Rules\Nationalcode;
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
            return $this->redirectFor(Auth::user());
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

        return $this->redirectFor(Auth::user());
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
            'national_code' => $this->toEnglishDigits($request->input('national_code')),
        ]);

        $request->validate([
            'first_name' => ['required', 'string', 'max:250'],
            'last_name' => ['required', 'string', 'max:250'],
            'national_code' => [
                'exclude_if:account_type,user',
                'required_if:account_type,mama',
                'digits:10',
                'unique:users,national_code',
                new Nationalcode,
            ],

            'mobile' => ['required', 'regex:/^09\d{9}$/', 'unique:users,mobile'],
            'account_type' => ['required', 'in:user,mama'],
            'password' => ['required', 'string', 'min:4', 'confirmed'],
        ], [
            'first_name.required' => 'وارد کردن نام الزامی است.',
            'first_name.string' => 'نام باید به‌صورت متن باشد.',
            'first_name.max' => 'نام نباید بیشتر از ۲۵۰ کاراکتر باشد.',

            'last_name.required' => 'وارد کردن نام خانوادگی الزامی است.',
            'last_name.string' => 'نام خانوادگی باید به‌صورت متن باشد.',
            'last_name.max' => 'نام خانوادگی نباید بیشتر از ۲۵۰ کاراکتر باشد.',

            'national_code.required' => 'وارد کردن کد ملی الزامی است.',
            'national_code.digits' => 'کد ملی باید دقیقاً ۱۰ رقم باشد.',
            'national_code.unique' => 'این کد ملی قبلاً ثبت شده است.',

            'mobile.required' => 'وارد کردن شماره موبایل الزامی است.',
            'mobile.regex' => 'شماره موبایل باید ۱۱ رقم و با ۰۹ شروع شود.',
            'mobile.unique' => 'این شماره موبایل قبلاً ثبت شده است.',

            'account_type.required' => 'انتخاب نوع حساب الزامی است.',
            'account_type.in' => 'نوع حساب انتخاب‌شده معتبر نیست.',

            'password.required' => 'وارد کردن رمز عبور الزامی است.',
            'password.string' => 'رمز عبور باید به‌صورت متن باشد.',
            'password.min' => 'رمز عبور باید حداقل ۴ کاراکتر باشد.',
            'password.confirmed' => 'تکرار رمز عبور با رمز عبور مطابقت ندارد.',
        ]);

        $code = $sms->generateCode();

        session([
            'register_data' => [
                'first_name' => $request->first_name,
                'last_name' => $request->last_name,
                'mobile' => $request->mobile,
                'national_code' => $request->national_code,
                'account_type' => $request->account_type,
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
                'national_code' => $data['national_code'],
                'password' => $data['password'],
                'is_active' => true,
            ]);

            $user->assignRole($data['account_type'] === 'mama' ? 'pending-mama' : 'user');

            if ($data['account_type'] === 'mama') {
                $province = Province::query()->first();
                $city = $province ? City::where('province_id', $province->id)->first() : null;
                if (! $province || ! $city) {
                    throw new Exception('Province and city data must be seeded before mama registration.');
                }
                $user->mamaInformation()->create([
                    'province_id' => $province->id,
                    'city_id' => $city->id,
                    'status' => MamaInformationStatus::CompletingInformation,
                ]);
            }

            session()->forget(['register_data', 'otp_code', 'otp_expires']);

            Auth::login($user);
            $request->session()->regenerate();

            DB::commit();

            return redirect()->route($data['account_type'] === 'mama' ? 'mama.information.edit' : 'user.index');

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

    /**
     * کاربر را بر اساس نقش‌های واقعی‌اش به پنل درست هدایت می‌کند تا کاربر
     * یا ماما هرگز به‌صورت اشتباه وارد پنل مدیریت نشود.
     */
    private function redirectFor(User $user)
    {
        $roleNames = $user->getRoleNames();

        $isAdmin = $user->hasRole('super-admin')
            || $roleNames->contains(fn ($role) => str_starts_with((string) $role, 'manage-'));
        $isUser = $user->hasRole('user');
        $isMama = $user->hasRole('mama');
        $isPendingMama = $user->hasRole('pending-mama');

        if ($isAdmin && $isUser) {
            return view('front.auth.select-panel');
        }

        if ($isAdmin) {
            return redirect()->route('admin.index');
        }

        if ($isPendingMama) {
            return redirect()->route('mama.information.edit');
        }

        if ($isMama) {
            return redirect()->route('mama.index');
        }

        if ($isUser) {
            return redirect()->route('user.index');
        }

        return redirect()->route('home')
            ->with('error', 'نقشی برای این حساب کاربری تعریف نشده است. با پشتیبانی تماس بگیرید.');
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
