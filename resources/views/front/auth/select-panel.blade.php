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
            --transition:    0.25s ease;
        }

        .select-wrap {
            margin-top: 40px;
            min-height: calc(100vh - 200px);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
        }

        .select-card {
            width: 100%;
            max-width: 480px;
            background: #fff;
            border-radius: var(--card-radius);
            padding: 40px 32px 32px;
            box-shadow: 0 18px 45px rgba(26, 26, 46, .08);
            border: 1px solid rgba(192, 57, 110, .08);
            text-align: center;
        }

        .select-logo {
            width: 68px;
            height: 68px;
            margin: 0 auto 18px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 20px;
            font-size: 30px;
            color: #fff;
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 100%);
            box-shadow: 0 10px 22px rgba(192, 57, 110, .28);
        }

        .select-title {
            font-weight: 800;
            font-size: 1.2rem;
            margin-bottom: 6px;
            color: var(--text-dark);
        }

        .select-sub {
            color: var(--text-light);
            font-size: .85rem;
            margin-bottom: 32px;
        }

        .panel-options {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
        }

        .panel-option {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 10px;
            padding: 28px 16px;
            border-radius: 14px;
            border: 2px solid #eee;
            background: #fbfbfd;
            text-decoration: none;
            color: var(--text-dark);
            font-weight: 700;
            font-size: .9rem;
            transition: var(--transition);
        }

        .panel-option i {
            font-size: 2rem;
            color: var(--primary);
            transition: var(--transition);
        }

        .panel-option:hover {
            border-color: var(--primary);
            background: #fdf0f5;
            color: var(--primary);
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(192, 57, 110, .12);
        }

        .panel-option:hover i {
            transform: scale(1.1);
        }

        .card-footer-note {
            text-align: center;
            font-size: .75rem;
            color: var(--text-light);
            margin-top: 24px;
        }

        .card-footer-note a {
            color: #9b5fe4;
            text-decoration: none;
            font-weight: 700;
        }
    </style>

    <div class="select-wrap">
        <div class="select-card">

            <div class="select-logo">
                <i class="bi bi-grid-fill"></i>
            </div>

            <div class="select-title">انتخاب پنل</div>
            <div class="select-sub">
                سلام {{ auth()->user()->first_name . auth()->user()->last_name ?? 'کاربر' }}،<br>
                می‌خواهید وارد کدام پنل شوید؟
            </div>

            <div class="panel-options">
                <a href="{{ route('admin.index') }}" class="panel-option">
                    <i class="bi bi-shield-shaded"></i>
                    <span>پنل مدیریت</span>
                </a>
                <a href="{{ route('user.index') }}" class="panel-option">
                    <i class="bi bi-person-circle"></i>
                    <span>پنل کاربری</span>
                </a>
            </div>

            <div class="card-footer-note">
                <a href="{{ route('home') }}">بازگشت به سایت</a>
            </div>

        </div>
    </div>
@endsection
