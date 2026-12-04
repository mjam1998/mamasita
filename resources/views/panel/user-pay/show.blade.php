@extends('panel.layout.master')
@section('content')
<div class="panel-page panel-page--narrow py-3">
    <div class="panel-page__header"><h4 class="panel-page__title"><i class="bi bi-receipt ms-2"></i>جزئیات پرداخت</h4></div>
    <div class="panel-card"><div class="panel-card__body">
        <dl class="row mb-0">
            <dt class="col-sm-4 py-2">کد پیگیری پرداخت</dt><dd class="col-sm-8 py-2 font-monospace">{{ $userPay->track_number }}</dd>
            <dt class="col-sm-4 py-2">مبلغ</dt><dd class="col-sm-8 py-2">{{ number_format($userPay->amount) }} تومان</dd>
            <dt class="col-sm-4 py-2">وضعیت</dt><dd class="col-sm-8 py-2">{{ $userPay->is_paid ? 'پرداخت‌شده' : 'در انتظار پرداخت' }}</dd>
            <dt class="col-sm-4 py-2">شماره مرجع بانک</dt><dd class="col-sm-8 py-2">{{ $userPay->bank_ref_number ?? '---' }}</dd>
            <dt class="col-sm-4 py-2">تاریخ ثبت</dt><dd class="col-sm-8 py-2">{{ jdate($userPay->created_at)->format('Y/m/d H:i') }}</dd>
            <dt class="col-sm-4 py-2">تاریخ پرداخت</dt><dd class="col-sm-8 py-2">{{ $userPay->paid_at ? jdate($userPay->paid_at)->format('Y/m/d H:i') : '---' }}</dd>
            <dt class="col-sm-4 py-2">نوع خرید</dt><dd class="col-sm-8 py-2">{{ $userPay->referenceable ? class_basename($userPay->referenceable_type) : '---' }}</dd>
        </dl>
        <a href="{{ route('user.pays.index') }}" class="btn btn-theme-cancel mt-3">بازگشت به پرداخت‌ها</a>
    </div></div>
</div>
@endsection
