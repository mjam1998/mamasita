@extends('panel.layout.master')

@section('content')
<div class="panel-page py-3">
    <div class="panel-page__header">
        <h4 class="panel-page__title"><i class="bi bi-cash-coin ms-2"></i>درخواست‌های پرداخت من</h4>
        <a href="{{ route('mama.wallet.index') }}" class="btn btn-outline-secondary"><i class="bi bi-wallet2 ms-1"></i>مشاهده کیف پول</a>
    </div>

    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif

    <div class="panel-card mb-4"><div class="panel-card__body">
        <h5 class="mb-3">ثبت درخواست تسویه</h5>
        <p class="text-muted small">پس از ثبت، مبلغ از موجودی آزاد به موجودی بلوکه منتقل می‌شود و تا تعیین وضعیت درخواست قابل برداشت نیست.</p>
        <form method="POST" action="{{ route('mama.wallet.payments.store') }}">
            @csrf
            <div class="row g-3">
                <div class="col-12 col-md-3"><label class="form-label" for="payout-amount">مبلغ (تومان)</label><input id="payout-amount" name="amount" type="number" min="1000" step="1" value="{{ old('amount') }}" class="form-control custom-input" required></div>
                <div class="col-12 col-md-3"><label class="form-label" for="payout-bank">نام بانک</label><input id="payout-bank" name="bank_name" value="{{ old('bank_name') }}" class="form-control custom-input" maxlength="100" required></div>
                <div class="col-12 col-md-3"><label class="form-label" for="payout-iban">شماره شبا</label><input id="payout-iban" name="iban_number" value="{{ old('iban_number') }}" class="form-control custom-input" dir="ltr" placeholder="IR000000000000000000000000" required></div>
                <div class="col-12 col-md-3"><label class="form-label" for="payout-card">شماره کارت</label><input id="payout-card" name="card_number" value="{{ old('card_number') }}" class="form-control custom-input" inputmode="numeric" dir="ltr" maxlength="16" required></div>
                <div class="col-12"><button type="submit" class="btn btn-theme-primary"><i class="bi bi-send ms-1"></i>ثبت درخواست پرداخت</button></div>
            </div>
        </form>
    </div></div>

    @livewire('mama.wallet-payment-table')
</div>
@endsection
