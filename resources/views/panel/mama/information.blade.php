@extends('panel.layout.master')

@push('styles')
    <style>
        .mp-form {
            --mp-primary: #c0396e;
            --mp-primary-soft: rgba(192, 57, 110, .09);
            --mp-border: #e8e8ee;
            --mp-radius: 16px;
            --mp-shadow: 0 10px 30px rgba(26, 26, 46, .06);
            --mp-canvas: #fbfbfd;
            --mp-text-dark: #1a1a2e;
            --mp-text-mid: #555;
        }

        .mp-form .mp-card {
            background: #fff;
            border: 1px solid var(--mp-border) !important;
            border-radius: var(--mp-radius);
            box-shadow: var(--mp-shadow);
        }

        .mp-form .mp-section-title {
            font-size: .95rem;
            font-weight: 800;
            color: var(--mp-text-dark);
        }

        .mp-form .form-label {
            font-size: .85rem;
            font-weight: 700;
            color: var(--mp-text-mid);
            margin-bottom: 6px;
        }

        .mp-form .custom-input,
        .mp-form .custom-select {
            min-height: 46px;
            border-radius: 12px;
            border: 1.5px solid var(--mp-border);
            background: var(--mp-canvas);
        }

        .mp-form .custom-input:focus,
        .mp-form .custom-select:focus {
            border-color: var(--mp-primary);
            box-shadow: 0 0 0 4px var(--mp-primary-soft);
            background: #fff;
        }

        .mp-form .mp-doc-box {
            border: 1px dashed var(--mp-border);
            border-radius: 14px;
            padding: 14px;
            background: #fafafa;
            height: 100%;
        }

        .mp-form .mp-info-box {
            background: #fafafa;
            border: 1px dashed var(--mp-border);
            border-radius: 12px;
            font-size: .8rem;
            color: var(--mp-text-mid);
        }

        .mp-form .mp-summary dt {
            font-size: .78rem;
            color: #888;
            font-weight: 600;
        }

        .mp-form .mp-summary dd {
            font-size: .9rem;
            font-weight: 700;
            color: var(--mp-text-dark);
            margin-bottom: 0;
        }
    </style>
@endpush

@section('content')
    <div class="container panel-page py-4 mp-form">

        {{-- هدر --}}
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 pb-2 border-bottom gap-2">
            <div>
                <h5 class="fw-bold m-0" style="color: var(--mp-primary);">
                    <i class="bi bi-person-vcard ms-1"></i> تکمیل اطلاعات ماما
                </h5>
                <small class="text-muted">اطلاعات فردی، موقعیت، تعرفه، مدارک و حوزههای فعالیت خود را وارد کنید.</small>
            </div>

            <div class="d-flex flex-wrap align-items-center gap-3 bg-light px-3 py-2 rounded-3 border text-muted" style="font-size:.8rem;">
                <div>
                    <i class="bi bi-calendar-plus text-primary me-1"></i>
                    <span>ثبت:</span>
                    <strong class="text-dark">{{ $information->created_at ? jdate($information->created_at)->format('Y/m/d - H:i') : '---' }}</strong>
                </div>
                <div class="vr d-none d-sm-block"></div>
                <div>
                    <i class="bi bi-clock-history text-secondary me-1"></i>
                    <span>آخرین ویرایش:</span>
                    <strong class="text-dark">{{ $information->updated_at ? jdate($information->updated_at)->format('Y/m/d - H:i') : '---' }}</strong>
                </div>
                <div class="vr d-none d-sm-block"></div>
                <span class="badge {{ $isEditable ? 'bg-warning-subtle text-warning' : 'bg-info-subtle text-info' }} px-2 py-1">
                    {{ $statusEnum->label() }}
                </span>
            </div>
        </div>

        {{-- پیامها --}}
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm" role="alert">
                <i class="bi bi-check-circle-fill me-1"></i> {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        @if($errors->any())
            <div class="alert alert-danger border-0 shadow-sm">
                <i class="bi bi-exclamation-triangle-fill me-1"></i> {{ $errors->first() }}
            </div>
        @endif

        @if($information->admin_review && ! $isEditable)
            <div class="alert alert-info border-0 shadow-sm">
                <i class="bi bi-chat-left-text me-1"></i>
                <strong>یادداشت بررسی:</strong> {{ $information->admin_review }}
            </div>
        @elseif($information->admin_review)
            <div class="alert alert-warning border-0 shadow-sm">
                <i class="bi bi-chat-left-text me-1"></i>
                <strong>توضیح بررسی  کننده:</strong> {{ $information->admin_review }}
            </div>
        @endif

        @unless($isEditable)
            {{-- ================= قفل بعد از ارسال ================= --}}
            <div class="alert alert-info border-0 shadow-sm">
                <i class="bi bi-lock-fill me-1"></i>
                مدارک شما ارسال شده است و تا پایان بررسی، امکان ویرایش یا حذف اطلاعات و فایلها وجود ندارد.
            </div>

            <div class="row g-3">
                <div class="col-12 col-lg-6">
                    <div class="mp-card p-4 h-100">
                        <h6 class="mp-section-title mb-3">
                            <i class="bi bi-person me-1" style="color: var(--mp-primary);"></i> مشخصات فردی
                        </h6>
                        <dl class="row g-2 mp-summary mb-0">
                            <div class="col-6"><dt>نام</dt><dd>{{ $user->first_name }}</dd></div>
                            <div class="col-6"><dt>نام خانوادگی</dt><dd>{{ $user->last_name }}</dd></div>
                            <div class="col-6"><dt>کد ملی</dt><dd>{{ $user->national_code ?: '---' }}</dd></div>
                            <div class="col-6"><dt>موبایل</dt><dd>{{ $user->mobile }}</dd></div>
                        </dl>
                    </div>
                </div>

                <div class="col-12 col-lg-6">
                    <div class="mp-card p-4 h-100">
                        <h6 class="mp-section-title mb-3">
                            <i class="bi bi-geo-alt me-1" style="color: var(--mp-primary);"></i> موقعیت و تعرفه
                        </h6>
                        <dl class="row g-2 mp-summary mb-0">
                            <div class="col-6"><dt>استان</dt><dd>{{ $information->province?->name ?? '---' }}</dd></div>
                            <div class="col-6"><dt>شهر</dt><dd>{{ $information->city?->name ?? '---' }}</dd></div>
                            <div class="col-12"><dt>قیمت پیشنهادی ماما همراه</dt>
                                <dd>{{ $information->doula_price ? number_format($information->doula_price) . ' تومان' : '---' }}</dd>
                            </div>
                        </dl>
                    </div>
                </div>

                <div class="col-12 col-lg-6">
                    <div class="mp-card p-4 h-100">
                        <h6 class="mp-section-title mb-3">
                            <i class="bi bi-credit-card me-1" style="color: var(--mp-primary);"></i> حساب بانکی
                        </h6>
                        <dl class="row g-2 mp-summary mb-0">
                            <div class="col-6"><dt>بانک</dt><dd>{{ $information->bank_name }}</dd></div>
                            <div class="col-6"><dt>شماره کارت</dt><dd dir="ltr">{{ $information->card_number }}</dd></div>
                            <div class="col-12"><dt>شبا</dt><dd dir="ltr">IR{{ $information->iban_number }}</dd></div>
                        </dl>
                    </div>
                </div>

                <div class="col-12 col-lg-6">
                    <div class="mp-card p-4 h-100">
                        <h6 class="mp-section-title mb-3">
                            <i class="bi bi-file-earmark-arrow-up me-1" style="color: var(--mp-primary);"></i> مدارک و حوزهها
                        </h6>

                        <div class="d-flex flex-wrap gap-2 mb-3">
                            @if($information->image)
                                <a href="{{ asset('mamas/images/' . $information->image) }}" target="_blank"
                                   class="btn btn-sm btn-outline-secondary">
                                    <i class="bi bi-person-badge"></i> تصویر پروفایل
                                </a>
                            @endif
                                @if($information->national_card_file)
                                    <a href="{{ route('mamas.documents.view', ['mamaInformation' => $information, 'type' => 'national_card_file']) }}" target="_blank"
                                       class="btn btn-sm btn-outline-secondary">
                                        <i class="bi bi-card-text"></i> کارت ملی
                                    </a>
                                @endif

                                @if($information->education_file)
                                    <a href="{{ route('mamas.documents.view', ['mamaInformation' => $information, 'type' => 'education_file']) }}" target="_blank"
                                       class="btn btn-sm btn-outline-secondary">
                                        <i class="bi bi-file-earmark-text"></i> مدرک تحصیلی
                                    </a>
                                @endif

                        </div>

                        <div class="d-flex flex-wrap gap-2">
                            @forelse($existingTypes as $type)
                                <span class="badge bg-light text-dark border px-2 py-1">
                                    {{ $type->type->label() }}
                                    @if($type->price)
                                        — {{ number_format($type->price) }} تومان
                                    @endif
                                </span>
                            @empty
                                <span class="text-muted small">حوزهای ثبت نشده است.</span>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>
        @else
            {{-- ================= فرم قابل ویرایش ================= --}}
            <div class="alert alert-warning border-0 shadow-sm">
                <i class="bi bi-exclamation-triangle-fill me-1"></i>
                پس از ارسال، اطلاعات و مدارک تا پایان بررسی قابل ویرایش یا حذف نیستند.
            </div>

            <form method="POST" action="{{ route('mama.information.update') }}" enctype="multipart/form-data">
                @csrf
                @method('PUT')

                {{-- ۱. مشخصات فردی --}}
                <div class="mp-card p-4 mb-4">
                    <h6 class="mp-section-title mb-3">
                        <i class="bi bi-person me-1" style="color: var(--mp-primary);"></i> مشخصات فردی
                    </h6>

                    <div class="row g-3">
                        <div class="col-12 col-md-3">
                            <label class="form-label">نام <span class="text-danger">*</span></label>
                            <input type="text" name="first_name" value="{{ old('first_name', $user->first_name) }}"
                                   class="form-control custom-input @error('first_name') is-invalid @enderror">
                            @error('first_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-12 col-md-3">
                            <label class="form-label">نام خانوادگی <span class="text-danger">*</span></label>
                            <input type="text" name="last_name" value="{{ old('last_name', $user->last_name) }}"
                                   class="form-control custom-input @error('last_name') is-invalid @enderror">
                            @error('last_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-12 col-md-3">
                            <label class="form-label">کد ملی <span class="text-danger">*</span></label>
                            <input type="text" name="national_code" value="{{ old('national_code', $user->national_code) }}"
                                   inputmode="numeric" maxlength="10"
                                   class="form-control custom-input text-center @error('national_code') is-invalid @enderror" dir="ltr">
                            @error('national_code') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-12 col-md-3">
                            <label class="form-label">موبایل</label>
                            <input type="text" value="{{ $user->mobile }}" dir="ltr" readonly disabled aria-readonly="true"
                                   class="form-control custom-input panel-readonly">
                        </div>
                    </div>
                </div>

                {{-- ۲. موقعیت فعالیت و تعرفه --}}
                <div class="mp-card p-4 mb-4">
                    <h6 class="mp-section-title mb-3">
                        <i class="bi bi-geo-alt me-1" style="color: var(--mp-primary);"></i> موقعیت فعالیت و تعرفه
                    </h6>

                    <div class="row g-3">
                        <div class="col-12 col-md-4">
                            <label class="form-label">استان <span class="text-danger">*</span></label>
                            <select name="province_id" id="province-select"
                                    class="form-select custom-select @error('province_id') is-invalid @enderror">
                                <option value="">انتخاب استان...</option>
                                @foreach($provinces as $province)
                                    <option value="{{ $province->id }}" @selected(old('province_id', $information->province_id) == $province->id)>
                                        {{ $province->name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('province_id') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-12 col-md-4">
                            <label class="form-label">شهر <span class="text-danger">*</span></label>
                            <select name="city_id" id="city-select"
                                    class="form-select custom-select @error('city_id') is-invalid @enderror">
                                <option value="">انتخاب شهر...</option>
                                @foreach($cities as $city)
                                    <option value="{{ $city->id }}" @selected(old('city_id', $information->city_id) == $city->id)>
                                        {{ $city->name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('city_id') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-12 col-md-4">
                            <label class="form-label">قیمت پیشنهادی ماما همراه (تومان)</label>
                            <input type="number" name="doula_price" min="0"
                                   value="{{ old('doula_price', $information->doula_price) }}"
                                   class="form-control custom-input @error('doula_price') is-invalid @enderror"
                                   placeholder="مثال: 5000000">
                            <small class="text-muted">مبلغ پلن همراهی در زایمان.</small>
                            @error('doula_price') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>
                </div>

                {{-- ۳. حساب بانکی --}}
                <div class="mp-card p-4 mb-4">
                    <h6 class="mp-section-title mb-3">
                        <i class="bi bi-credit-card me-1" style="color: var(--mp-primary);"></i> اطلاعات حساب بانکی
                    </h6>

                    <div class="row g-3">
                        <div class="col-12 col-md-4">
                            <label class="form-label">نام بانک <span class="text-danger">*</span></label>
                            <input type="text" name="bank_name" value="{{ old('bank_name', $information->bank_name) }}"
                                   class="form-control custom-input @error('bank_name') is-invalid @enderror"
                                   placeholder="مثال: ملی، ملت">
                            @error('bank_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-12 col-md-4">
                            <label class="form-label">شماره کارت (۱۶ رقم) <span class="text-danger">*</span></label>
                            <input type="text" name="card_number" value="{{ old('card_number', $information->card_number) }}"
                                   maxlength="16" inputmode="numeric" dir="ltr" data-only-digits
                                   class="form-control custom-input text-center @error('card_number') is-invalid @enderror"
                                   placeholder="6037xxxxxxxxxxxx">
                            @error('card_number') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-12 col-md-4">
                            <label class="form-label">شماره شبا (۲۴ رقم بدون IR) <span class="text-danger">*</span></label>
                            <div class="input-group" dir="ltr">
                                <span class="input-group-text bg-light text-muted fw-bold">IR -</span>
                                <input type="text" name="iban_number" value="{{ old('iban_number', $information->iban_number) }}"
                                       maxlength="24" inputmode="numeric" data-only-digits
                                       class="form-control custom-input text-start @error('iban_number') is-invalid @enderror"
                                       placeholder="012345678901234567890124">
                            </div>
                            @error('iban_number') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                        </div>
                    </div>
                </div>

                {{-- ۴. مدارک و تصاویر --}}
                <div class="mp-card p-4 mb-4">
                    <h6 class="mp-section-title mb-3">
                        <i class="bi bi-file-earmark-arrow-up me-1" style="color: var(--mp-primary);"></i> مدارک و تصاویر
                    </h6>

                    <div class="row g-3">
                        {{-- تصویر پروفایل --}}
                        <div class="col-12 col-md-4">
                            <div class="mp-doc-box">
                                <label class="form-label fw-bold">تصویر پروفایل <span class="text-danger">*</span></label>

                                @if($information->image)
                                    <div class="mb-3 text-center">
                                        <img src="{{ asset('mamas/images/' . $information->image) }}"
                                             alt="{{ $information->image_alt }}"
                                             class="img-thumbnail rounded-circle object-fit-cover"
                                             style="width: 100px; height: 100px;">
                                        <div class="mt-1"><small class="text-success"><i class="bi bi-check2-circle"></i> ثبت شده</small></div>
                                    </div>
                                @endif

                                <input type="file" name="image" accept="image/jpeg,image/png,image/webp"
                                       class="form-control custom-input @error('image') is-invalid @enderror"
                                    {{ $information->image ? '' : 'required' }}>
                                <small class="text-muted d-block mt-1">JPG, PNG, WEBP — حداکثر ۴ مگابایت</small>
                                @error('image') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror

                                <div class="mt-3">
                                    <label class="form-label small text-muted">Alt تصویر:</label>
                                    <input type="text" name="image_alt" value="{{ old('image_alt', $information->image_alt) }}"
                                           class="form-control form-control-sm">
                                </div>
                                <div class="mt-2">
                                    <label class="form-label small text-muted">Title تصویر:</label>
                                    <input type="text" name="image_title" value="{{ old('image_title', $information->image_title) }}"
                                           class="form-control form-control-sm">
                                </div>
                            </div>
                        </div>

                        {{-- کارت ملی --}}
                        <div class="col-12 col-md-4">
                            <div class="mp-doc-box">
                                <label class="form-label fw-bold">تصویر کارت ملی <span class="text-danger">*</span></label>

                                @if($information->national_card_file)
                                    <div class="mb-3 text-center">
                                        <img src="{{ route('mamas.documents.view',['mamaInformation' => $information, 'type' => 'national_card_file']) }}"
                                             class="img-fluid rounded border" style="max-height: 100px; object-fit: contain;">
                                        <div class="mt-1">
                                            <a href="{{ route('mamas.documents.view',['mamaInformation' => $information, 'type' => 'national_card_file']) }}" target="_blank"
                                               class="small text-decoration-none" style="color: var(--mp-primary);">
                                                <i class="bi bi-eye"></i> مشاهده فایل
                                            </a>
                                        </div>
                                    </div>
                                @endif

                                <input type="file" name="national_card_file" accept="image/jpeg,image/png,image/webp"
                                       class="form-control custom-input @error('national_card_file') is-invalid @enderror"
                                    {{ $information->national_card_file ? '' : 'required' }}>
                                <small class="text-muted d-block mt-1">JPG, PNG, WEBP — حداکثر ۴ مگابایت</small>
                                @error('national_card_file') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                            </div>
                        </div>

                        {{-- مدرک تحصیلی --}}
                        <div class="col-12 col-md-4">
                            <div class="mp-doc-box">
                                <label class="form-label fw-bold">مدرک تحصیلی یا گواهی مامایی <span class="text-danger">*</span></label>

                                @if($information->education_file)
                                    @php $isPdf = str_ends_with(strtolower($information->education_file), '.pdf'); @endphp
                                    <div class="mb-3 text-center">
                                        @if($isPdf)
                                            <div class="py-3">
                                                <i class="bi bi-file-earmark-pdf-fill text-danger" style="font-size: 2.4rem;"></i>
                                                <div class="small text-muted mt-1">فایل PDF ثبت شده است</div>
                                            </div>
                                            <div class="mb-2">
                                                <a href="{{ route('mamas.documents.view',['mamaInformation' => $information, 'type' => 'education_file']) }}" target="_blank"
                                                   class="btn btn-sm btn-outline-secondary">
                                                    <i class="bi bi-eye"></i> مشاهده فایل
                                                </a>
                                            </div>
                                        @else
                                            <img src="{{ route('mamas.documents.view', ['mamaInformation' => $information, 'type' => 'education_file']) }}"
                                                 class="img-fluid rounded border" style="max-height: 100px; object-fit: contain;">
                                            <div class="mt-1">
                                                <a href="{{ route('mamas.documents.view', ['mamaInformation' => $information, 'type' => 'education_file']) }}" target="_blank"
                                                   class="small text-decoration-none" style="color: var(--mp-primary);">
                                                    <i class="bi bi-eye"></i> مشاهده فایل
                                                </a>
                                            </div>
                                        @endif
                                    </div>
                                @endif

                                <input type="file" name="education_file" accept="image/jpeg,image/png,image/webp,application/pdf"
                                       class="form-control custom-input @error('education_file') is-invalid @enderror"
                                    {{ $information->education_file ? '' : 'required' }}>
                                <small class="text-muted d-block mt-1">JPG, PNG, WEBP, PDF — حداکثر ۴ مگابایت</small>
                                @error('education_file') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                            </div>
                        </div>
                    </div>{{-- /row --}}
                </div>{{-- /mp-card مدارک --}}




                <div class="mp-info-box p-3 mt-3">
                    <i class="bi bi-shield-lock me-1" style="color: var(--mp-primary);"></i>
                    تصویر پروفایل پس از آپلود به فرمت WebP تبدیل و در بخش عمومی ذخیره میشود. تصویر کارت ملی و مدرک تحصیلی بهصورت رمزنگاریشده در فضای خصوصی نگهداری میشوند و تنها از طریق این پنل و پنل مدیریت قابل مشاهدهاند.
                </div>



                    {{-- ۵. حوزه‌های فعالیت --}}
                    <div class="mp-card p-4 mb-4">
                        <h6 class="mp-section-title mb-3">
                            <i class="bi bi-grid-3x3-gap me-1" style="color: var(--mp-primary);"></i> حوزه‌های فعالیت
                        </h6>

                        @error('types')
                        <div class="alert alert-danger py-2 small">{{ $message }}</div>
                        @enderror

                        <div class="row g-3">
                            @php
                                $selectedTypes = old('types', $existingTypes->pluck('type')->map(fn($t) => $t->value)->toArray());
                            @endphp

                            @foreach($activityTypes as $type)
                                @php $isChecked = in_array($type->value, (array) $selectedTypes, true); @endphp

                                <div class="col-12 col-md-6 col-lg-4">
                                    <div class="mp-doc-box h-100 {{ $isChecked ? 'border-2' : '' }}"
                                         style="{{ $isChecked ? 'border-color: var(--mp-primary) !important; background: rgba(192,57,110,.04);' : '' }}">
                                        <div class="form-check mb-0">
                                            <input class="form-check-input" type="checkbox"
                                                   name="types[]" value="{{ $type->value }}"
                                                   id="type-{{ $type->value }}"
                                                @checked($isChecked)>
                                            <label class="form-check-label fw-bold" for="type-{{ $type->value }}">
                                                {{ $type->label() }}
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>


                {{-- دکمه ثبت --}}
                <div class="mb-4">
                    @if($isEditable)
                        <button type="submit" class="btn btn-theme-add px-4 py-2 fw-bold shadow-sm">
                            <i class="bi bi-send-check me-1"></i> ثبت و ارسال برای بررسی
                        </button>
                    @endif

                    <span class="text-muted small ms-2">پس از ارسال، امکان ویرایش وجود ندارد.</span>
                </div>
            </form>
        @endunless
    </div>
@endsection


@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            /* ---- فقط رقم برای کارت و شبا ---- */
            document.querySelectorAll('[data-only-digits]').forEach(function (el) {
                el.addEventListener('input', function () {
                    this.value = this.value.replace(/\D/g, '');
                });
            });

            /* ---- بارگذاری شهرها بر اساس استان ---- */
            const provinceSelect = document.getElementById('province-select');
            const citySelect = document.getElementById('city-select');
            const citiesUrlTemplate = @json(route('locations.cities', ['province' => 'PROVINCE_ID']));
            if (provinceSelect && citySelect) {
                provinceSelect.addEventListener('change', function () {
                    const provinceId = this.value;
                    const url = citiesUrlTemplate.replace('PROVINCE_ID', provinceId);
                    citySelect.innerHTML = '<option value="">در حال بارگذاری...</option>';
                    citySelect.disabled = true;

                    if (!provinceId) {
                        citySelect.innerHTML = '<option value="">انتخاب شهر...</option>';
                        citySelect.disabled = false;
                        return;
                    }

                    fetch(url, {
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                    })
                        .then(res => res.json())
                        .then(response => {
                            citySelect.innerHTML = '<option value="">انتخاب شهر...</option>';
                            const cities = response.data || [];
                            cities.forEach(function (city) {
                                const opt = document.createElement('option');
                                opt.value = city.id;
                                opt.textContent = city.name;
                                citySelect.appendChild(opt);
                            });
                        })

                        .catch(() => {
                            citySelect.innerHTML = '<option value="">خطا در دریافت شهرها</option>';
                        })
                        .finally(() => { citySelect.disabled = false; });
                });
            }

            /* ---- فعال/غیرفعال کردن فیلد تعرفه هر حوزه ---- */
            document.querySelectorAll('.activity-type').forEach(function (checkbox) {
                checkbox.addEventListener('change', function () {
                    const box = this.closest('.mp-doc-box');
                    const priceInput = document.getElementById(this.dataset.priceTarget);

                    if (this.checked) {
                        box.style.borderColor = 'var(--mp-primary)';
                        box.style.background = 'rgba(192,57,110,.04)';
                        if (priceInput) { priceInput.disabled = false; priceInput.focus(); }
                    } else {
                        box.style.borderColor = '';
                        box.style.background = '';
                        if (priceInput) { priceInput.disabled = true; priceInput.value = ''; }
                    }
                });
            });
        });
    </script>
@endpush

