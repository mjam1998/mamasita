@extends('panel.layout.master')

@section('content')
<div class="panel-page py-3">
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
    <div class="panel-page__header">
        <h4 class="panel-page__title"><i class="bi bi-card-list ms-2"></i>جزئیات {{ $title }}</h4>
        <a href="{{ route('mama.subscriptions.'.($type === 'online-visits' ? 'online-visits' : ($type === 'monthly' ? 'monthly' : 'doula'))) }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-right ms-1"></i>بازگشت به فهرست</a>
    </div>

    <div class="panel-card mb-4"><div class="panel-card__body">
        <div class="d-flex flex-wrap justify-content-between gap-3 mb-3">
            <div><div class="small text-muted">کد پیگیری</div><strong dir="ltr" class="text-primary">{{ $record->track_number }}</strong></div>
            <span class="badge bg-light text-dark border px-3 py-2">{{ $record->status->label() }}</span>
        </div>
        <div class="row g-3">
            <div class="col-12 col-md-6"><div class="small text-muted">کاربر</div><strong>{{ $record->user?->first_name }} {{ $record->user?->last_name }} <span class="text-muted" dir="ltr">{{ $record->user?->mobile }}</span></strong></div>
            <div class="col-12 col-md-6"><div class="small text-muted">پلن</div><strong>{{ $record->plan?->name ?? '—' }}</strong></div>
            <div class="col-12 col-md-6"><div class="small text-muted">تاریخ ثبت</div><strong>{{ \Morilog\Jalali\Jalalian::fromDateTime($record->created_at)->format('Y/m/d H:i') }}</strong></div>
            @if($type === 'monthly')
                <div class="col-12 col-md-6"><div class="small text-muted">مدت اشتراک</div><strong>{{ $record->month_period }} ماه</strong></div>
            @endif
            @if($type === 'doula')
                <div class="col-12 col-md-6"><div class="small text-muted">محدوده</div><strong>{{ $record->province?->name ?? '—' }}، {{ $record->city?->name ?? '—' }}</strong></div>
                @if($record->doula_date)<div class="col-12 col-md-6"><div class="small text-muted">تاریخ مورد نظر زایمان</div><strong>{{ \Morilog\Jalali\Jalalian::fromDateTime($record->doula_date)->format('Y/m/d') }}</strong></div>@endif
                @if($record->address)<div class="col-12"><div class="small text-muted">نشانی</div><strong>{{ $record->address }}</strong></div>@endif
                @if($record->user_description)<div class="col-12"><div class="small text-muted">توضیحات کاربر</div><p class="mb-0">{{ $record->user_description }}</p></div>@endif
                @if($record->mama_confirmed_at)<div class="col-12 col-md-6"><div class="small text-muted">تأیید شما</div><strong>{{ \Morilog\Jalali\Jalalian::fromDateTime($record->mama_confirmed_at)->format('Y/m/d H:i') }}</strong></div>@endif
                @if($record->ticket)
                    <div class="col-12"><div class="small text-muted">تیکت مرتبط</div><a href="{{ route('mama.tickets.show', $record->ticket) }}">{{ $record->ticket->title }} ({{ $record->ticket->track_number }})</a></div>
                @endif
                @if($record->status === \App\Enums\DoulaSubscriptionStatus::MamaWaiting)
                    @php($canConfirm = ! $record->doula_date || now()->gte($record->doula_date))
                    <div class="col-12">
                        @if($canConfirm)
                            <div class="alert alert-info mb-2">ایا زایمان انجام شده است؟</div>
                        @else
                            <div class="alert alert-warning mb-2">تأیید انجام زایمان فقط بعد از تاریخ زایمان ({{ \Morilog\Jalali\Jalalian::fromDateTime($record->doula_date)->format('Y/m/d') }}) امکان‌پذیر است.</div>
                        @endif
                        <form method="POST" action="{{ route('mama.subscriptions.doula.status', $record->id) }}" class="d-flex flex-wrap gap-2">
                            @csrf
                            <button class="btn btn-success" name="status" value="{{ \App\Enums\DoulaSubscriptionStatus::MomWaiting->value }}" @disabled(! $canConfirm)>تأیید </button>
                            <button class="btn btn-outline-danger" name="status" value="{{ \App\Enums\DoulaSubscriptionStatus::Canceled->value }}">رد </button>
                        </form>
                    </div>
                @endif
            @endif
            @if( $record->ticket)
                <div class="col-12"><div class="small text-muted">تیکت مرتبط</div><a href="{{ route('mama.tickets.show', $record->ticket) }}">{{ $record->ticket->title }} ({{ $record->ticket->track_number }})</a></div>
            @endif
        </div>
    </div></div>

    @if($type === 'doula')
        <div class="panel-card"><div class="panel-card__body">
            <h5 class="mb-3">توضیحات ماما</h5>
            <form method="POST" action="{{ route('mama.subscriptions.doula.description', $record->id) }}">
                @csrf @method('PUT')
                <textarea name="mama_description" rows="4" maxlength="4000" class="form-control custom-input" placeholder="یادداشت یا توضیح درباره این اشتراک">{{ old('mama_description', $record->mama_description) }}</textarea>
                <button class="btn btn-theme-primary mt-3">ذخیره توضیحات</button>
            </form>
        </div></div>
    @endif

    @if($type === 'monthly')
        <div class="panel-table-card">
            <div class="p-3"><h5 class="mb-0">تماس‌های اشتراک</h5></div>
            <div class="table-responsive"><table class="table table-custom align-middle mb-0">
                <thead><tr><th class="text-center">وضعیت</th><th class="text-center">تاریخ تماس</th><th class="text-center">مهلت تماس</th><th class="text-center">امتیاز کاربر</th><th class="text-center">جزئیات</th></tr></thead>
                <tbody>
                @forelse($record->calls as $call)
                    <tr>
                        <td class="text-center">{{ $call->status?->label() ?? '—' }}</td>
                        <td class="text-center">{{ $call->called_at ? \Morilog\Jalali\Jalalian::fromDateTime($call->called_at)->format('Y/m/d H:i') : 'ثبت نشده' }}</td>
                        <td class="text-center">{{ $call->expire_at ? \Morilog\Jalali\Jalalian::fromDateTime($call->expire_at)->format('Y/m/d H:i') : '—' }}</td>
                        <td class="text-center">{{ $call->rate?->label() ?? '—' }}</td>
                        <td class="text-center"><a class="btn btn-sm btn-action text-decoration-none" href="{{ route('mama.subscriptions.calls.show', [$record->id, $call->id]) }}"><i class="bi bi-eye ms-1"></i>مشاهده</a></td>
                    </tr>
                @empty <tr><td colspan="5" class="text-center text-muted py-3">تماسی برای این اشتراک ثبت نشده است.</td></tr> @endforelse
                </tbody>
            </table></div>
        </div>
    @endif
</div>
@endsection
