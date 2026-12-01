@extends('front.layout.master')

@section('content')
    <style>
        :root {
            --primary: #c0396e; --primary-light: #e8557f;
            --text-dark: #1a1a2e; --text-light: #888;
            --card-radius: 16px; --btn-radius: 50px; --transition: 0.25s ease;
        }

        .login-wrap {
            margin-top: 40px;
            min-height: calc(100vh - 200px);
            display: flex; align-items: center; justify-content: center; padding: 24px;
        }

        .login-card {
            width: 100%; max-width: 420px; background: #fff;
            border-radius: var(--card-radius); padding: 40px 32px 32px;
            box-shadow: 0 18px 45px rgba(26,26,46,.08);
            border: 1px solid rgba(192,57,110,.08);
            text-align: center;
        }

        .login-logo {
            width: 68px; height: 68px; margin: 0 auto 18px;
            display: flex; align-items: center; justify-content: center;
            border-radius: 20px; font-size: 30px; color: #fff;
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 100%);
            box-shadow: 0 10px 22px rgba(192,57,110,.28);
        }

        .login-title { font-weight: 800; font-size: 1.25rem; margin-bottom: 6px; }
        .login-sub   { color: var(--text-light); font-size: .85rem; margin-bottom: 28px; }

        .otp-inputs { display: flex; gap: 10px; justify-content: center; direction: ltr; }
        .otp-inputs input {
            width: 54px; height: 60px; text-align: center;
            font-size: 1.5rem; font-weight: 800;
            border: 1.5px solid #e8e8ee; border-radius: 12px;
            background: #fbfbfd; transition: var(--transition);
            outline: none;
        }
        .otp-inputs input:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 4px rgba(192,57,110,.09);
            background: #fff;
        }
        .otp-inputs input.is-invalid { border-color: #e5484d; background: #fff5f5; }

        .btn-login {
            width: 100%; height: 50px; border: 0;
            border-radius: var(--btn-radius);
            font-weight: 800; font-size: .95rem; color: #fff;
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 100%);
            box-shadow: 0 10px 24px rgba(192,57,110,.26);
            transition: var(--transition); margin-top: 20px;
        }
        .btn-login:hover { transform: translateY(-1px); }

        .alert-soft {
            border-radius: 12px; background: #fff5f5;
            border: 1px solid #ffd9d9; color: #c0272d;
            font-size: .82rem; padding: 11px 14px; margin-bottom: 18px;
            display: flex; gap: 8px; align-items: flex-start; text-align: right;
        }

        .alert-success-soft {
            border-radius: 12px; background: #f0fdf4;
            border: 1px solid #bbf7d0; color: #15803d;
            font-size: .82rem; padding: 11px 14px; margin-bottom: 18px;
            display: flex; gap: 8px; align-items: flex-start; text-align: right;
        }

        .timer-wrap { font-size: .82rem; color: var(--text-light); margin-top: 18px; }
        .timer-wrap b { color: var(--primary); font-weight: 700; }

        .btn-resend {
            background: none; border: none; color: var(--primary);
            font-weight: 700; font-size: .82rem; cursor: pointer; padding: 0;
            text-decoration: underline;
        }
        .btn-resend:disabled { color: var(--text-light); text-decoration: none; cursor: default; }

        .card-footer-note { text-align: center; font-size: .75rem; color: var(--text-light); margin-top: 22px; }
        .card-footer-note a { color: #9b5fe4; text-decoration: none; font-weight: 700; }
    </style>

    <div class="login-wrap">
        <div class="login-card">

            <div class="login-logo"><i class="bi bi-shield-check"></i></div>
            <div class="login-title">تأیید شماره موبایل</div>
            <div class="login-sub">کد ۵ رقمی ارسال‌شده را وارد کنید</div>

            @if ($errors->any())
                <div class="alert-soft">
                    <i class="bi bi-exclamation-triangle-fill"></i>
                    <span>{{ $errors->first() }}</span>
                </div>
            @endif

            @if (session('resent'))
                <div class="alert-success-soft">
                    <i class="bi bi-check-circle-fill"></i>
                    <span>{{ session('resent') }}</span>
                </div>
            @endif

            <form id="otpForm" method="POST" action="{{ route('my.password.otp.verify') }}">
                @csrf
                <input type="hidden" name="otp" id="otpHidden">

                <div class="otp-inputs mb-4">
                    @for ($i = 0; $i < 5; $i++)
                        <input type="text" inputmode="numeric" maxlength="1"
                               class="otp-digit @error('otp') is-invalid @enderror"
                               autocomplete="off">
                    @endfor
                </div>

                {{-- تایمر —  خارج از فرم اصلی تا نستینگ فرم نداشته باشیم --}}
            </form>

            <div class="timer-wrap" id="timerWrap">
                ارسال مجدد تا <b id="countdown">۲:۰۰</b>
            </div>

            <form id="resendForm" method="POST" action="{{ route('my.password.otp.resend') }}" style="display:none; margin-top:14px;">
                @csrf
                <button type="submit" class="btn-resend">ارسال مجدد کد</button>
            </form>

            {{-- دکمه تأیید —  submit فرم اصلی --}}
            <button type="submit" form="otpForm" class="btn-login">
                <i class="bi bi-check2-circle ms-1"></i> تأیید
            </button>

        </div>
    </div>

    <script>
        (function () {
            // ─── OTP navigation ───────────────────────────────────────────────
            const digits  = document.querySelectorAll('.otp-digit');
            const hidden  = document.getElementById('otpHidden');
            const form    = document.getElementById('otpForm');

            digits.forEach((box, i) => {
                box.addEventListener('input', () => {
                    box.value = box.value.replace(/\D/g, '').slice(-1);
                    if (box.value && i < digits.length - 1) digits[i + 1].focus();
                    syncHidden();
                });
                box.addEventListener('keydown', e => {
                    if (e.key === 'Backspace' && !box.value && i > 0) {
                        digits[i - 1].focus();
                        digits[i - 1].value = '';
                        syncHidden();
                    }
                });
                box.addEventListener('paste', e => {
                    e.preventDefault();
                    const pasted = (e.clipboardData || window.clipboardData)
                        .getData('text').replace(/\D/g, '').slice(0, 5);
                    [...pasted].forEach((ch, j) => { if (digits[j]) digits[j].value = ch; });
                    syncHidden();
                    digits[Math.min(pasted.length, digits.length - 1)].focus();
                });
            });

            function syncHidden() {
                hidden.value = [...digits].map(d => d.value).join('');
            }

            form.addEventListener('submit', e => {
                syncHidden();
                if (hidden.value.length !== 5) {
                    e.preventDefault();
                    digits[0].focus();
                }
            });

            // ─── Countdown ────────────────────────────────────────────────────
            const expiresAt   = {{ session('forgot_expires', now()->addMinutes(2)->timestamp) }};
            const countdownEl = document.getElementById('countdown');
            const timerWrap   = document.getElementById('timerWrap');
            const resendForm  = document.getElementById('resendForm');

            function toPersian(n) {
                return String(n).replace(/\d/g, d => '۰۱۲۳۴۵۶۷۸۹'[d]);
            }

            function tick() {
                const left = expiresAt - Math.floor(Date.now() / 1000);
                if (left <= 0) {
                    timerWrap.style.display = 'none';
                    resendForm.style.display = 'block';
                    return;
                }
                const m = Math.floor(left / 60);
                const s = left % 60;
                countdownEl.textContent = toPersian(m) + ':' + toPersian(String(s).padStart(2, '0'));
                setTimeout(tick, 1000);
            }

            tick();
        })();
    </script>

@endsection
