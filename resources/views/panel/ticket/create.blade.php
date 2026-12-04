@extends('panel.layout.master')
@section('content')
<div class="panel-page py-3 panel-page--narrow">
    <div class="panel-page__header"><h4 class="panel-page__title"><i class="bi bi-chat-left-text ms-2"></i>ثبت تیکت جدید</h4></div>
    @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
    <form method="POST" enctype="multipart/form-data" action="{{ route($prefix.'.tickets.store') }}" class="panel-card panel-card__body">
        @csrf
        <div class="mb-3"><label class="form-label">موضوع</label><input name="title" class="form-control custom-input" value="{{ old('title') }}" required maxlength="255"></div>
        <div class="mb-3"><label class="form-label">شرح درخواست</label><textarea name="message" class="form-control custom-input" rows="7" required>{{ old('message') }}</textarea></div>
        <div class="mb-3"><label class="form-label">پیوست (اختیاری، حداکثر ۵ مگابایت)</label><input type="file" name="attachment" class="form-control custom-input"></div>
        <div class="panel-form-actions"><button class="btn btn-theme-primary">ثبت تیکت</button><a class="btn btn-theme-cancel" href="{{ route($prefix.'.tickets.index') }}">بازگشت</a></div>
    </form>
</div>
@endsection
