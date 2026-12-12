@extends('panel.layout.master')

@section('content')
<div class="panel-page py-3">
    <div class="panel-page__header">
        <h4 class="panel-page__title"><i class="bi bi-mortarboard ms-2"></i>سفارش‌های دوره من</h4>
    </div>

    <form method="GET" action="{{ route('user.course-orders.index') }}" class="panel-card mb-4">
        <div class="panel-card__body">
            <div class="row g-3 align-items-end">
                <div class="col-12 col-md-6">
                    <label for="course-order-search" class="form-label">جست‌وجو</label>
                    <input id="course-order-search" name="q" value="{{ $search }}" type="search" class="form-control custom-input" placeholder="کد پیگیری، عنوان یا اسلاگ دوره">
                </div>
                <div class="col-12 col-md-3">
                    <label for="course-order-status" class="form-label">وضعیت سفارش</label>
                    <select id="course-order-status" name="status" class="form-select custom-select">
                        <option value="">همه وضعیت‌ها</option>
                        @foreach($statuses as $status)
                            <option value="{{ $status->value }}" @selected((string) $selectedStatus === (string) $status->value)>{{ $status->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-theme-primary flex-grow-1"><i class="bi bi-search ms-1"></i>جست‌وجو</button>
                    @if($search !== '' || $selectedStatus !== '')
                        <a href="{{ route('user.course-orders.index') }}" class="btn btn-outline-secondary" aria-label="پاک کردن فیلترها"><i class="bi bi-arrow-counterclockwise"></i></a>
                    @endif
                </div>
            </div>
        </div>
    </form>

    <div class="panel-table-card">
        <div class="table-responsive">
            <table class="table table-custom align-middle mb-0">
                <thead>
                    <tr>
                        <th class="text-center">کد پیگیری</th>
                        <th>دوره</th>
                        <th class="text-center">مبلغ پرداختی</th>
                        <th class="text-center">وضعیت</th>
                        <th class="text-center">تاریخ سفارش</th>
                        <th class="text-center">جزئیات</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($orders as $order)
                    <tr>
                        <td class="text-center fw-bold text-primary" dir="ltr">{{ $order->track_number }}</td>
                        <td>
                            <div class="d-flex align-items-center gap-3">
                                @if($order->course?->image)
                                    <img src="{{ asset('courses/'.$order->course->image) }}" alt="{{ $order->course->image_alt ?: $order->course->name }}" style="width:64px;height:44px;object-fit:cover;border-radius:8px">
                                @else
                                    <span class="d-inline-flex align-items-center justify-content-center bg-light text-muted" style="width:64px;height:44px;border-radius:8px"><i class="bi bi-mortarboard"></i></span>
                                @endif
                                <div>
                                    <div class="fw-bold">{{ $order->course?->name ?? 'دوره در دسترس نیست' }}</div>
                                    @if($order->course?->slug)<small class="text-muted" dir="ltr">{{ $order->course->slug }}</small>@endif
                                </div>
                            </div>
                        </td>
                        <td class="text-center">{{ number_format($order->pay_amount) }} تومان</td>
                        <td class="text-center"><span class="badge bg-light text-dark border">{{ $order->status->label() }}</span></td>
                        <td class="text-center text-muted">{{ \Morilog\Jalali\Jalalian::fromDateTime($order->created_at)->format('Y/m/d') }}</td>
                        <td class="text-center">
                            <div class="d-flex justify-content-center gap-2 flex-wrap">
                                <a class="btn btn-sm btn-action text-decoration-none" href="{{ route('user.course-orders.show', $order) }}"><i class="bi bi-eye ms-1"></i>مشاهده</a>
                                @if($order->status === \App\Enums\CourseOrderStatus::PayWaiting)
                                    <form method="POST" action="{{ route('user.course-orders.pay', $order) }}">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-theme-primary"><i class="bi bi-credit-card ms-1"></i>پرداخت</button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center py-4 text-muted">سفارشی با این مشخصات پیدا نشد.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-3">{{ $orders->links() }}</div>
    </div>
</div>
@endsection
