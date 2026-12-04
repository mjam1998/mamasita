@extends('panel.layout.master')
@section('content')
<div class="panel-page py-3">
    <div class="panel-page__header">
        <h4 class="panel-page__title"><i class="bi bi-chat-dots ms-2"></i>تیکت‌های پشتیبانی</h4>
        <a href="{{ route($prefix.'.tickets.create') }}" class="btn btn-theme-primary"><i class="bi bi-plus-lg ms-1"></i>ثبت تیکت جدید</a>
    </div>
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @livewire('panel.ticket-table', ['context' => $prefix])
</div>
@endsection
