@extends('panel.layout.master')

@section('content')
<div class="panel-page py-3">
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
    <div class="panel-page__header">
        <h4 class="panel-page__title"><i class="bi bi-telephone ms-2"></i>جزئیات تماس</h4>
        <a href="{{ route('mama.subscriptions.show', ['type' => 'monthly', 'subscription' => $monthly->id]) }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-right ms-1"></i>بازگشت به اشتراک</a>
    </div>

    <div class="panel-card mb-4"><div class="panel-card__body">
        <div class="d-flex flex-wrap justify-content-between gap-3 mb-4">
            <div><div class="small text-muted">کاربر</div><strong>{{ $monthly->user?->first_name }} {{ $monthly->user?->last_name }} <span dir="ltr">{{ $monthly->user?->mobile }}</span></strong></div>
            <div><div class="small text-muted">کد اشتراک</div><strong dir="ltr">{{ $monthly->track_number }}</strong></div>
            <span class="badge bg-light text-dark border px-3 py-2">{{ $call->status?->label() ?? '—' }}</span>
        </div>
        <div class="row g-3 mb-4">
            <div class="col-12 col-md-4"><div class="small text-muted">زمان برنامه‌ریزی‌شده تماس</div><strong>{{ $call->start_at ? \Morilog\Jalali\Jalalian::fromDateTime($call->start_at)->format('Y/m/d H:i') : '—' }}</strong></div>
            <div class="col-12 col-md-4"><div class="small text-muted">زمان ثبت تماس انجام‌شده</div><strong>{{ $call->called_at ? \Morilog\Jalali\Jalalian::fromDateTime($call->called_at)->format('Y/m/d H:i') : 'ثبت نشده' }}</strong></div>
            <div class="col-12 col-md-4"><div class="small text-muted">مهلت تماس ماما</div><strong>{{ $call->expire_at ? \Morilog\Jalali\Jalalian::fromDateTime($call->expire_at)->format('Y/m/d H:i') : '—' }}</strong></div>
        </div>

        @if($call->status === \App\Enums\CallStatus::MamaWaiting)
            <div class="border rounded-3 p-3 mb-4">
                <div class="fw-bold mb-2">تعیین وضعیت تماس</div>
                <p class="text-muted">پس از تماس با کاربر، وضعیت را به «در انتظار تأیید مادر» تغییر دهید. در صورت انجام‌نشدن تماس، آن را رد کنید.</p>
                <form method="POST" action="{{ route('mama.subscriptions.calls.update', [$monthly->id, $call->id]) }}" class="d-flex flex-wrap gap-2">
                    @csrf @method('PUT')
                    <button class="btn btn-success" name="status" value="{{ \App\Enums\CallStatus::MomWaiting->value }}">تماس گرفته شد؛ در انتظار تأیید کاربر</button>
                    <button class="btn btn-outline-danger" name="status" value="{{ \App\Enums\CallStatus::Rejected->value }}">رد تماس</button>
                </form>
            </div>
        @endif

            <form method="POST" action="{{ route('mama.subscriptions.calls.update', [$monthly->id, $call->id]) }}" wire:ignore>
                @csrf @method('PUT')
                <label class="form-label">تاریخ و ساعت تماس انجامشده</label>
                <div class="d-flex flex-wrap gap-2 align-items-end">
                    <div style="max-width: 220px">
                        <div class="input-group">
                            <input type="text" id="called-at-date" name="called_at_date"
                                   class="form-control custom-input" placeholder="۱۴۰۳/۰۱/۰۱" autocomplete="off"
                                   value="{{ $call->called_at ? \Morilog\Jalali\Jalalian::fromDateTime($call->called_at)->format('Y/m/d') : '' }}">

                        </div>
                    </div>
                    <div style="max-width: 130px">
                        <input type="time" id="called-at-time" name="called_at_time"
                               class="form-control custom-input"
                               value="{{ $call->called_at?->format('H:i') }}">
                    </div>
                    <button class="btn btn-theme-primary">ثبت تاریخ تماس</button>
                </div>
            </form>

        <hr>
        <h5 class="mb-2">بازخورد کاربر</h5>
        <div class="rounded bg-light p-3">
            <div class="mb-2"><span class="text-muted">امتیاز:</span> {{ $call->rate?->label() ?? 'ثبت نشده' }}</div>
            <div><span class="text-muted">نظر:</span> {{ filled($call->user_comment) ? $call->user_comment : 'نظری ثبت نشده است.' }}</div>
        </div>
    </div></div>
</div>


@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const input = $('#called-at-date');
            if (!input.length) return;

            input.persianDatepicker({
                format: 'YYYY/MM/DD',
                autoClose: true,
                initialValue: false
            });

            $('#called-at-calendar-icon').on('click', function () {
                input.focus();
            });
        });
    </script>
@endpush
