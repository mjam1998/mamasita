@extends('front.layout.master')

@section('content')
    <style>
        :root {
            --primary:       #c0396e;
            --primary-light: #e8557f;
            --text-dark:     #1a1a2e;
            --text-mid:      #555;
            --text-light:    #888;
            --card-radius:   16px;
            --btn-radius:    50px;
            --transition:    0.25s ease;
        }

        .login-wrap {
            margin-top: 40px;
            min-height: calc(100vh - 200px);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
        }

        .login-card {
            width: 100%;
            max-width: 460px;
            background: #fff;
            border-radius: var(--card-radius);
            padding: 40px 32px 32px;
            box-shadow: 0 18px 45px rgba(26,26,46,.08);
            border: 1px solid rgba(192,57,110,.08);
        }

        .login-logo {
            width: 68px; height: 68px;
            margin: 0 auto 18px;
            display: flex; align-items: center; justify-content: center;
            border-radius: 20px; font-size: 30px; color: #fff;
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 100%);
            box-shadow: 0 10px 22px rgba(192,57,110,.28);
        }

        .login-title { text-align:center; font-weight:800; font-size:1.25rem; margin-bottom:6px; }
        .login-sub   { text-align:center; color:var(--text-light); font-size:.85rem; margin-bottom:28px; }

        .form-label  { font-size:.85rem; font-weight:700; color:var(--text-mid); margin-bottom:6px; }

        .field-wrap { position:relative; }
        .field-wrap > i {
            position:absolute; top:50%; right:14px;
            transform:translateY(-50%);
            color:var(--text-light); font-size:1.05rem; pointer-events:none;
        }
        .field-wrap .form-control {
            height:50px; padding-right:42px; padding-left:14px;
            border-radius:12px; border:1.5px solid #e8e8ee;
            background:#fbfbfd; font-size:.92rem;
            transition:var(--transition); text-align:right;
        }
        .field-wrap .form-control:focus {
            border-color:var(--primary); background:#fff;
            box-shadow:0 0 0 4px rgba(192,57,110,.09);
        }
        .field-wrap .form-control.is-invalid { border-color:#e5484d; background:#fff5f5; }

        .toggle-pass {
            position:absolute; top:50%; left:10px;
            transform:translateY(-50%);
            border:0; background:transparent; color:var(--text-light);
            font-size:1.05rem; cursor:pointer; padding:4px 6px;
            border-radius:8px; transition:var(--transition);
        }
        .toggle-pass:hover { color:var(--primary); }

        .btn-login {
            width:100%; height:50px; border:0;
            border-radius:var(--btn-radius);
            font-weight:800; font-size:.95rem; color:#fff;
            background:linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 100%);
            box-shadow:0 10px 24px rgba(192,57,110,.26);
            transition:var(--transition);
        }
        .btn-login:hover { transform:translateY(-1px); box-shadow:0 14px 28px rgba(192,57,110,.32); }

        .alert-soft {
            border-radius:12px; background:#fff5f5;
            border:1px solid #ffd9d9; color:#c0272d;
            font-size:.82rem; padding:11px 14px; margin-bottom:18px;
            display:flex; gap:8px; align-items:flex-start;
        }

        .card-footer-note { text-align:center; font-size:.75rem; color:var(--text-light); margin-top:22px; }
        .card-footer-note a { color:#9b5fe4; text-decoration:none; font-weight:700; }
    </style>

    <div class="login-wrap">
        <div class="login-card">

            <div class="login-logo"><i class="bi bi-person-plus-fill"></i></div>
            <div class="login-title">ایجاد حساب کاربری</div>
            <div class="login-sub">اطلاعات زیر را وارد کنید</div>

            @if ($errors->any())
                <div class="alert-soft">
                    <i class="bi bi-exclamation-triangle-fill"></i>
                    <span>{{ $errors->first() }}</span>
                </div>
            @endif

            <form action="{{ route('register.store') }}" method="POST" novalidate>
                @csrf

                <div class="mb-3">
                    <label class="form-label" for="account_type">نوع حساب</label>
                    <select id="account_type" name="account_type" class="form-control" required>
                        <option value="user" @selected(old('account_type', 'user') === 'user')>کاربر / مادر</option>
                        <option value="mama" @selected(old('account_type') === 'mama')>ماما</option>
                    </select>
                </div>

                {{-- نام و نام خانوادگی کنار هم --}}
                <div class="row g-3 mb-3">
                    <div class="col-6">
                        <label class="form-label" for="first_name">نام</label>
                        <div class="field-wrap">
                            <i class="bi bi-person"></i>
                            <input type="text" id="first_name" name="first_name"
                                   value="{{ old('first_name') }}"
                                   class="form-control @error('first_name') is-invalid @enderror"
                                   placeholder="آیناز" autocomplete="given-name" autofocus>
                        </div>
                    </div>
                    <div class="col-6">
                        <label class="form-label" for="last_name">نام خانوادگی</label>
                        <div class="field-wrap">
                            <i class="bi bi-person"></i>
                            <input type="text" id="last_name" name="last_name"
                                   value="{{ old('last_name') }}"
                                   class="form-control @error('last_name') is-invalid @enderror"
                                   placeholder="بابایی" autocomplete="family-name">
                        </div>
                    </div>
                </div>

                <div class="mb-3" id="national_code_wrap" style="{{ old('account_type', 'user') === 'mama' ? '' : 'display:none;' }}">
                    <label class="form-label" for="national_code">
                        کد ملی <span class="text-danger mama-required" style="{{ old('account_type', 'user') === 'mama' ? '' : 'display:none;' }}">*</span>
                    </label>
                    <div class="field-wrap">
                        <i class="bi bi-card-text"></i>
                        <input type="text" id="national_code" name="national_code"
                               value="{{ old('national_code') }}"
                               class="form-control @error('national_code') is-invalid @enderror"
                               inputmode="numeric" maxlength="10"
                            {{ old('account_type', 'user') === 'mama' ? 'required' : '' }}>
                    </div>
                </div>


                {{-- موبایل --}}
                <div class="mb-3">
                    <label class="form-label" for="mobile">شماره موبایل</label>
                    <div class="field-wrap">
                        <i class="bi bi-phone"></i>
                        <input type="tel" id="mobile" name="mobile"
                               value="{{ old('mobile') }}"
                               class="form-control @error('mobile') is-invalid @enderror"
                               placeholder="۰۹۱۲۳۴۵۶۷۸۹"
                               inputmode="numeric" maxlength="11" autocomplete="username">
                    </div>
                </div>

                {{-- رمز عبور --}}
                <div class="mb-3">
                    <label class="form-label" for="password">رمز عبور</label>
                    <div class="field-wrap">
                        <i class="bi bi-lock"></i>
                        <input type="password" id="password" name="password"
                               class="form-control @error('password') is-invalid @enderror"
                               placeholder="••••••••" autocomplete="new-password">
                        <button type="button" class="toggle-pass" data-target="password">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                </div>

                {{-- تکرار رمز --}}
                <div class="mb-2">
                    <label class="form-label" for="password_confirmation">تکرار رمز عبور</label>
                    <div class="field-wrap">
                        <i class="bi bi-lock-fill"></i>
                        <input type="password" id="password_confirmation" name="password_confirmation"
                               class="form-control"
                               placeholder="••••••••" autocomplete="new-password">
                        <button type="button" class="toggle-pass" data-target="password_confirmation">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn-login mt-3">
                    <i class="bi bi-arrow-left-circle ms-1"></i> ارسال کد تأیید
                </button>
            </form>

            <div class="card-footer-note">
                قبلاً ثبت‌نام کرده‌اید؟ <a href="{{ route('login') }}">وارد شوید</a>
                &nbsp;|&nbsp;
                <a href="{{ route('home') }}">بازگشت به سایت</a>
            </div>

        </div>
    </div>

    <script>
        document.getElementById('mobile').addEventListener('input', function () {
            this.value = this.value.replace(/[^0-9۰-۹٠-٩]/g, '');
        });

        document.querySelectorAll('.toggle-pass').forEach(btn => {
            btn.addEventListener('click', function () {
                const input = document.getElementById(this.dataset.target);
                const icon  = this.querySelector('i');
                const show  = input.type === 'password';
                input.type  = show ? 'text' : 'password';
                icon.className = show ? 'bi bi-eye-slash' : 'bi bi-eye';
            });
        });


        const accountType = document.getElementById('account_type');
        const ncWrap = document.getElementById('national_code_wrap');
        const ncInput = document.getElementById('national_code');
        const ncStar = ncWrap.querySelector('.mama-required');

        function toggleNationalCode() {
            const isMama = accountType.value === 'mama';
            ncWrap.style.display = isMama ? '' : 'none';
            ncStar.style.display = isMama ? '' : 'none';
            ncInput.required = isMama;
            if (!isMama) ncInput.value = '';
        }

        accountType.addEventListener('change', toggleNationalCode);
        toggleNationalCode();

    </script>
@endsection
