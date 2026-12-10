@extends('panel.layout.master')

@push('styles')
    <style>
        .mp-desc {
            --mp-primary: #c0396e;
            --mp-primary-soft: rgba(192, 57, 110, .09);
            --mp-border: #e8e8ee;
            --mp-radius: 16px;
            --mp-shadow: 0 10px 30px rgba(26, 26, 46, .06);
            --mp-canvas: #fbfbfd;
            --mp-text-dark: #1a1a2e;
            --mp-text-mid: #555;
        }

        .mp-desc .mp-card {
            background: #fff;
            border: 1px solid var(--mp-border) !important;
            border-radius: var(--mp-radius);
            box-shadow: var(--mp-shadow);
        }

        .mp-desc .form-label {
            font-size: .85rem;
            font-weight: 700;
            color: var(--mp-text-mid);
            margin-bottom: 6px;
        }

        .mp-desc .custom-input {
            min-height: 46px;
            border-radius: 12px;
            border: 1.5px solid var(--mp-border);
            background: var(--mp-canvas);
        }

        .mp-desc .custom-input:focus {
            border-color: var(--mp-primary);
            box-shadow: 0 0 0 4px var(--mp-primary-soft);
            background: #fff;
        }

        .mp-desc .mp-info-box {
            background: #fafafa;
            border: 1px dashed var(--mp-border);
            border-radius: 12px;
            font-size: .8rem;
            color: var(--mp-text-mid);
        }

        .mp-desc .mp-published {
            background: #fafafa;
            border: 1px dashed var(--mp-border);
            border-radius: 12px;
            font-size: .85rem;
            color: var(--mp-text-mid);
            white-space: pre-line;
        }
    </style>
@endpush

@section('content')
    <div class="container panel-page py-4 mp-desc">

        <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 pb-2 border-bottom gap-2">
            <div>
                <h5 class="fw-bold m-0" style="color: var(--mp-primary);">
                    <i class="bi bi-file-earmark-text ms-1"></i> متن حوزه‌های فعالیت
                </h5>
                <small class="text-muted">برای هر حوزه فعالیت خود یک متن معرفی بنویسید. متن پس از تایید ادمین در صفحه شخصی شما نمایش داده می‌شود.</small>
            </div>
        </div>

        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm" role="alert">
                <i class="bi bi-check-circle-fill me-1"></i> {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        <div class="mp-info-box p-3 mb-4">
            <i class="bi bi-shield-check me-1" style="color: var(--mp-primary);"></i>
            هر بار که متن را ویرایش می‌کنید، نسخه جدید برای بررسی به ادمین ارسال می‌شود. تا زمان تایید، نسخه قبلی در صفحه شما نمایش داده می‌شود.
        </div>

        @if($types->isEmpty())
            <div class="mp-card p-5 text-center text-muted">
                <i class="bi bi-inbox fs-1 d-block mb-2"></i>
                هنوز هیچ حوزه فعالیتی برای شما ثبت نشده است.
            </div>
        @else
            <div class="row g-4">
                @foreach($types as $type)
                    @php
                        $field = $type->type;
                        $icon = match($field) {
                            \App\Enums\MamaFiled::OnlineVisit => 'bi-camera-video-fill',
                            \App\Enums\MamaFiled::MonthlySubscription => 'bi-calendar2-check-fill',
                            \App\Enums\MamaFiled::DoulaSubscription => 'bi-heart-pulse-fill',
                            default => 'bi-grid-fill',
                        };
                        $descStatus = $type->description_status;
                        $isPending = $descStatus === \App\Enums\Status::Pending;
                    @endphp

                    <div class="col-12">
                        <div class="mp-card p-4">
                            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                                <div class="d-flex align-items-center gap-2">
                                    <div class="d-flex align-items-center justify-content-center rounded-3"
                                         style="width: 44px; height: 44px; background: var(--mp-primary-soft); color: var(--mp-primary);">
                                        <i class="bi {{ $icon }} fs-5"></i>
                                    </div>
                                    <div>
                                        <h6 class="fw-bold mb-0" style="color: var(--mp-text-dark);">{{ $field->label() }}</h6>
                                        @if($type->status !== \App\Enums\Status::Active)
                                            <small class="text-muted">وضعیت این حوزه: {{ $type->status->label() }}</small>
                                        @endif
                                    </div>
                                </div>

                                <div class="d-flex flex-wrap align-items-center gap-2">
                                    @if($descStatus === null)
                                        <span class="badge bg-secondary-subtle text-secondary px-2 py-1">بدون متن</span>
                                    @elseif($descStatus === \App\Enums\Status::Active)
                                        <span class="badge bg-success-subtle text-success px-2 py-1">تایید شده</span>
                                    @elseif($descStatus === \App\Enums\Status::Inactive)
                                        <span class="badge bg-danger-subtle text-danger px-2 py-1">رد شده</span>
                                    @else
                                        <span class="badge bg-warning-subtle text-warning px-2 py-1">در انتظار بررسی</span>
                                    @endif
                                </div>
                            </div>

                            @if($type->description)
                                <div class="mb-3">
                                    <div class="form-label">متن فعلی (منتشرشده)</div>
                                    <div class="mp-published p-3">{{ $type->description }}</div>
                                </div>
                            @endif

                            @if($descStatus === \App\Enums\Status::Inactive && $type->description_admin_review)
                                <div class="alert alert-danger py-2 small mb-3">
                                    <i class="bi bi-exclamation-triangle me-1"></i>
                                    نظر ادمین: {{ $type->description_admin_review }}
                                </div>
                            @endif

                            @if($isPending)
                                <div class="alert alert-warning py-2 small mb-3">
                                    <i class="bi bi-hourglass-split me-1"></i>
                                    متن جدید شما در انتظار بررسی ادمین است. تا تایید، متن فعلی نمایش داده می‌شود.
                                </div>
                            @endif

                            <form action="{{ route('mama.activity-descriptions.update', $type) }}" method="POST">
                                @csrf
                                @method('PUT')

                                <label class="form-label" for="description-{{ $type->id }}">
                                    متن {{ $field->label() }}
                                </label>
                                <textarea name="description"
                                          id="description-{{ $type->id }}"
                                          rows="5"
                                          maxlength="5000"
                                          class="form-control custom-input @error('description') is-invalid @enderror"
                                          placeholder="توضیح دهید در این حوزه چه خدماتی ارائه می‌دهید...">{{ old('description', $type->pending_description ?? $type->description) }}</textarea>
                                @error('description') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror

                                <div class="d-flex justify-content-end mt-3">
                                    <button type="submit" class="btn btn-theme-primary px-4">
                                        <i class="bi bi-send ms-1"></i> ارسال برای بررسی
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
@endsection
