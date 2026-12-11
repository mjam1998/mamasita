<div>
    <div class="panel-card mb-4">
        <div class="panel-card__body">
            <div class="row g-3 align-items-end">
                <div class="col-12 col-md-4 col-lg-3">
                    <label class="form-label">کد پیگیری</label>
                    <input type="text" wire:model.defer="searchInput" class="form-control custom-input" placeholder="جستجو بر اساس کد">
                </div>
                @if($type === 'monthly')
                    <div class="col-6 col-md-2">
                        <label class="form-label">دوره اشتراک</label>
                        <select wire:model.defer="monthPeriodInput" class="form-select custom-select">
                            <option value="">همه دوره‌ها</option>
                            @for($month = 1; $month <= 12; $month++) <option value="{{ $month }}">{{ $month }} ماه</option> @endfor
                        </select>
                    </div>
                @endif
                @if($type === 'doula')
                    <div class="col-6 col-md-3" wire:ignore>
                        <label class="form-label">استان</label>
                        <select id="subscription-province-select" class="form-select custom-select">
                            <option value="">همه استان‌ها</option>
                            @foreach($provinces as $province) <option value="{{ $province->id }}">{{ $province->name }}</option> @endforeach
                        </select>
                    </div>
                    <div class="col-6 col-md-3" wire:ignore>
                        <label class="form-label">شهرستان</label>
                        <select id="subscription-city-select" class="form-select custom-select" disabled>
                            <option value="">ابتدا استان را انتخاب کنید</option>
                        </select>
                    </div>
                @endif
                <div class="col-6 col-md-3">
                    <label class="form-label">وضعیت</label>
                    <select wire:model.defer="statusInput" class="form-select custom-select">
                        <option value="">همه وضعیت‌ها</option>
                        @foreach($statuses as $status) <option value="{{ $status->value }}">{{ $status->label() }}</option> @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-3" wire:ignore>
                    <label class="form-label">تاریخ ثبت</label>
                    <div class="input-group">
                        <input type="text" id="user-subscription-date"
                               class="form-control custom-input"
                               placeholder="۱۴۰۳/۰۱/۰۱" autocomplete="off">

                    </div>
                </div>

                <div class="col-12 col-md-3 d-flex gap-2">
                    <button wire:click="applySearch" class="btn btn-theme-primary flex-grow-1"><i class="bi bi-search ms-1"></i>اعمال فیلتر</button>
                    <button wire:click="resetFilters" class="btn btn-outline-secondary" aria-label="پاک کردن فیلترها"><i class="bi bi-arrow-counterclockwise"></i></button>
                </div>
            </div>
        </div>
    </div>

    <div class="panel-table-card">
        <div class="table-responsive">
            <table class="table table-custom align-middle mb-0">
                <thead><tr>
                    <th class="text-center">کد پیگیری</th>

                    @if($type === 'doula') <th class="text-center">محدوده</th> @elseif($context === 'mama') <th class="text-center">کاربر</th> @else <th class="text-center">ماما</th> @endif
                    @if($type === 'monthly') <th class="text-center">دوره</th> @endif
                    <th class="text-center">وضعیت</th><th class="text-center">تاریخ ثبت</th><th class="text-center">جزئیات</th>
                </tr></thead>
                <tbody>
                @forelse($records as $record)
                    <tr>
                        <td class="text-center fw-bold text-primary" dir="ltr">{{ $record->track_number }}</td>
                        <td class="text-center">
                            @if($type === 'doula') {{ $record->province?->name ?? '—' }}، {{ $record->city?->name ?? '—' }}
                            @elseif($context === 'mama') {{ $record->user?->first_name }} {{ $record->user?->last_name }}
                            @elseif($record->mama) {{ $record->mama->first_name }} {{ $record->mama->last_name }}
                            @else <span class="text-muted">هنوز تعیین نشده</span> @endif
                        </td>
                        @if($type === 'monthly') <td class="text-center">{{ $record->month_period }} ماه</td> @endif
                        <td class="text-center"><span class="badge bg-light text-dark border">{{ $record->status->label() }}</span></td>
                        <td class="text-center text-muted">{{ \Morilog\Jalali\Jalalian::fromDateTime($record->created_at)->format('Y/m/d') }}</td>
                        <td class="text-center">
                            <a class="btn btn-sm btn-action text-decoration-none" href="{{ route($context === 'mama' ? 'mama.subscriptions.show' : 'user.subscriptions.show', [$type, $record->id]) }}"><i class="bi bi-eye ms-1"></i>مشاهده</a>
                            @if($context === 'user' && $type === 'online-visits' && $record->status === \App\Enums\SubscriptionStatus::PayWaiting)
                                <form method="POST" action="{{ route('user.subscriptions.online-visits.pay', $record->id) }}" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-success">
                                        <i class="bi bi-credit-card ms-1"></i>پرداخت
                                    </button>
                                </form>
                            @endif
                            @if($context === 'user' && $type === 'doula' && $record->status === \App\Enums\DoulaSubscriptionStatus::PayWaiting)
                                <form method="POST" action="{{ route('user.subscriptions.doula.pay', $record->id) }}" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-success">
                                        <i class="bi bi-credit-card ms-1"></i>پرداخت
                                    </button>
                                </form>
                            @endif
                            @if($context === 'user' && $type === 'monthly' && $record->status === \App\Enums\SubscriptionStatus::PayWaiting)
                                <form method="POST" action="{{ route('user.subscriptions.monthly.pay', $record->id) }}" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-success">
                                        <i class="bi bi-credit-card ms-1"></i>پرداخت
                                    </button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center py-4 text-muted">اشتراکی با این مشخصات پیدا نشد.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-3">{{ $records->links() }}</div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('livewire:init', () => {
    const provinceSelect = document.getElementById('subscription-province-select');
    const citySelect = document.getElementById('subscription-city-select');
    if (provinceSelect && citySelect) {
        const citiesUrl = @json(route('locations.cities', ['province' => 'PROVINCE_ID']));
        provinceSelect.addEventListener('change', async () => {
            const provinceId = provinceSelect.value;
            @this.set('provinceInput', provinceId);
            @this.set('cityInput', '');
            citySelect.innerHTML = '<option value="">در حال بارگذاری...</option>';
            citySelect.disabled = true;
            if (!provinceId) {
                citySelect.innerHTML = '<option value="">ابتدا استان را انتخاب کنید</option>';
                return;
            }
            try {
                const response = await fetch(citiesUrl.replace('PROVINCE_ID', provinceId), {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                });
                if (!response.ok) throw new Error('Could not load cities');
                const result = await response.json();
                citySelect.innerHTML = '<option value="">همه شهرها</option>';
                (result.data || []).forEach(city => {
                    const option = document.createElement('option');
                    option.value = city.id;
                    option.textContent = city.name;
                    citySelect.appendChild(option);
                });
            } catch (error) {
                citySelect.innerHTML = '<option value="">خطا در دریافت شهرها</option>';
            } finally {
                citySelect.disabled = false;
            }
        });
        citySelect.addEventListener('change', () => @this.set('cityInput', citySelect.value));
        window.addEventListener('subscription-filters-reset', () => {
            provinceSelect.value = '';
            citySelect.innerHTML = '<option value="">ابتدا استان را انتخاب کنید</option>';
            citySelect.disabled = true;
        });
    }

    const initializeSubscriptionDate = () => {
        const input = $('#user-subscription-date');
        if (!input.length || input.data('datepicker-ready')) return;
        input.data('datepicker-ready', true).persianDatepicker({
            format: 'YYYY/MM/DD', autoClose: true, initialValue: false,
            onSelect: () => @this.set('dateInput', input.val())
        });
        $('#subscription-calendar-icon').on('click', () => input.focus());
    };
    initializeSubscriptionDate();
    window.addEventListener('subscription-filters-reset', () => {
        const input = document.getElementById('user-subscription-date');
        if (input) input.value = '';
    });
});
</script>
@endpush
