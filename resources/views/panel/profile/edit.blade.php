@extends('panel.layout.master')
@section('content')
<div class="panel-page panel-page--narrow py-3">
    <div class="panel-page__header"><h4 class="panel-page__title"><i class="bi bi-person-vcard ms-2"></i>پروفایل کاربری</h4></div>
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
    <form method="POST" action="{{ route(auth()->user()->hasAnyRole(['mama','pending-mama']) ? 'mama.profile.update' : 'user.profile.update') }}" class="panel-card panel-card__body">
        @csrf @method('PUT')
        <div class="row g-3">
            <div class="col-md-6"><label class="form-label">نام</label><input name="first_name" class="form-control custom-input" value="{{ old('first_name', $user->first_name) }}" required></div>
            <div class="col-md-6"><label class="form-label">نام خانوادگی</label><input name="last_name" class="form-control custom-input" value="{{ old('last_name', $user->last_name) }}" required></div>
            <div class="col-md-6"><label class="form-label">موبایل</label><input class="form-control custom-input panel-readonly" value="{{ $user->mobile }}" dir="ltr" readonly disabled aria-readonly="true"></div>
            <div class="col-md-6"><label class="form-label">رمز عبور جدید</label><input type="password" name="password" class="form-control custom-input" autocomplete="new-password"><small class="text-muted">برای حفظ رمز فعلی، خالی بگذارید.</small></div>
            <div class="col-md-6"><label class="form-label">تکرار رمز عبور جدید</label><input type="password" name="password_confirmation" class="form-control custom-input" autocomplete="new-password"></div>
        </div>
        <div class="panel-form-actions"><button class="btn btn-theme-primary"><i class="bi bi-check-lg ms-1"></i>ذخیره تغییرات</button></div>
    </form>
</div>
@endsection
