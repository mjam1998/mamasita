@extends('panel.layout.master')

@section('content')
<div class="panel-page py-3">
    <div class="panel-page__header">
        <h4 class="panel-page__title"><i class="bi bi-wallet2 ms-2"></i>کیف پول من</h4>
        <a href="{{ route('mama.wallet.payments') }}" class="btn btn-theme-primary"><i class="bi bi-cash-coin ms-1"></i>درخواست تسویه</a>
    </div>

    <div class="row g-3 mb-4">
        @foreach([
            ['title' => 'کل موجودی', 'value' => $wallet->total_balance, 'icon' => 'bi-cash-stack', 'tone' => 'primary'],
            ['title' => 'موجودی آزاد', 'value' => $wallet->available_balance, 'icon' => 'bi-check-circle', 'tone' => 'success'],
            ['title' => 'موجودی بلوکه', 'value' => $wallet->blocked_balance, 'icon' => 'bi-lock', 'tone' => 'warning'],
        ] as $balance)
            <div class="col-12 col-md-4">
                <div class="panel-card h-100"><div class="panel-card__body d-flex align-items-center justify-content-between gap-3">
                    <div><div class="small text-muted mb-1">{{ $balance['title'] }}</div><strong class="fs-5 text-{{ $balance['tone'] }}">{{ number_format($balance['value']) }} <small class="fs-6">تومان</small></strong></div>
                    <i class="bi {{ $balance['icon'] }} fs-3 text-{{ $balance['tone'] }}"></i>
                </div></div>
            </div>
        @endforeach
    </div>

    <div class="panel-page__header"><h5 class="panel-page__title"><i class="bi bi-clock-history ms-2"></i>تراکنش‌های کیف پول</h5></div>
    @livewire('mama.wallet-transaction-table')
</div>
@endsection
