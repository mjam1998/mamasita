@extends('panel.layout.master')
@section('content')
<div class="panel-page py-3">
    <div class="panel-page__header"><h4 class="panel-page__title"><i class="bi bi-receipt-cutoff ms-2"></i>پرداخت‌های من</h4></div>
    @livewire('user.user-pay-table')
</div>
@endsection
