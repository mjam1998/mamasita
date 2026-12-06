@extends('panel.layout.master')

@section('content')
<div class="panel-page py-3">
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
    <div class="panel-page__header">
        <h4 class="panel-page__title"><i class="bi bi-telephone ms-2"></i>جزئیات تماس اشتراک ماهانه</h4>
        <a href="{{ route('user.subscriptions.show', ['type' => 'monthly', 'subscription' => $monthly->id]) }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-right ms-1"></i>بازگشت به اشتراک</a>
    </div>

    <div class="panel-card"><div class="panel-card__body">
        <div class="d-flex flex-wrap justify-content-between gap-3 mb-4">
            <div><div class="small text-muted">اشتراک</div><strong dir="ltr">{{ $monthly->track_number }}</strong></div>
            <span class="badge bg-light text-dark border px-3 py-2">{{ $call->status?->label() ?? '—' }}</span>
        </div>
        <div class="row g-3 mb-4">
            <div class="col-12 col-md-4"><div class="small text-muted">تاریخ تماس</div><strong>{{ $call->called_at ? \Morilog\Jalali\Jalalian::fromDateTime($call->called_at)->format('Y/m/d H:i') : 'ثبت نشده' }}</strong></div>
            <div class="col-12 col-md-4"><div class="small text-muted">شروع بازه تماس</div><strong>{{ $call->start_at ? \Morilog\Jalali\Jalalian::fromDateTime($call->start_at)->format('Y/m/d H:i') : 'ثبت نشده' }}</strong></div>
            <div class="col-12 col-md-4"><div class="small text-muted">مهلت تماس ماما</div><strong>{{ $call->expire_at ? \Morilog\Jalali\Jalalian::fromDateTime($call->expire_at)->format('Y/m/d H:i') : 'ثبت نشده' }}</strong></div>
        </div>

        @if($call->status === \App\Enums\CallStatus::MomWaiting)
            <div class="border rounded-3 p-3 mb-4">
                <p class="mb-2">لطفاً وضعیت تماس را تعیین کنید.</p>
                <form method="POST" action="{{ route('user.subscriptions.calls.feedback', $call) }}" class="d-flex flex-wrap gap-2">
                    @csrf
                    <button class="btn btn-success" name="status" value="{{ \App\Enums\CallStatus::Approved->value }}">تأیید تماس</button>
                    <button class="btn btn-outline-danger" name="status" value="{{ \App\Enums\CallStatus::Rejected->value }}">رد تماس</button>
                </form>
            </div>
        @endif

        <h5 class="mb-3">امتیاز و نظر شما</h5>
        @if($call->rate !== null || filled($call->user_comment))
            <div class="rounded bg-light p-3">
                <div class="mb-2"><span class="text-muted">امتیاز:</span> {{ $call->rate?->label() ?? 'ثبت نشده' }} از ۵</div>
                <div><span class="text-muted">نظر:</span> {{ filled($call->user_comment) ? $call->user_comment : 'نظری ثبت نشده است.' }}</div>
                <small class="text-muted d-block mt-2">بازخورد ثبت‌شده قابل ویرایش نیست.</small>
            </div>
        @else
            <form method="POST" action="{{ route('user.subscriptions.calls.feedback', $call) }}">
                @csrf
                <div class="row g-3 align-items-end">
                    <div class="col-12 col-md-4"><label class="form-label">امتیاز تماس <span class="text-danger">*</span></label><select required name="rate" class="form-select custom-select"><option value="">انتخاب امتیاز</option>@for($rating = 1; $rating <= 5; $rating++)<option value="{{ $rating }}">{{ $rating }} از ۵</option>@endfor</select></div>
                    <div class="col-12 col-md-6"><label class="form-label">نظر شما</label><textarea name="user_comment" class="form-control custom-input" rows="2" maxlength="2000" placeholder="نظر درباره تماس"></textarea></div>
                    <div class="col-12 col-md-2"><button class="btn btn-theme-primary w-100">ثبت نهایی</button></div>
                </div>
            </form>
        @endif
    </div></div>
</div>
@endsection
