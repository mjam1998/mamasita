<div>
    <form wire:submit.prevent="applyFilters" class="panel-card mb-4"><div class="panel-card__body"><div class="row g-3 align-items-end">
        <div class="col-12 col-md-4"><label for="payout-search" class="form-label">کد پیگیری</label><input id="payout-search" wire:model.defer="searchInput" class="form-control custom-input" placeholder="جست‌وجوی کد درخواست"></div>
        <div class="col-6 col-md-3"><label for="payout-status" class="form-label">وضعیت</label><select id="payout-status" wire:model.defer="statusInput" class="form-select custom-select"><option value="">همه وضعیت‌ها</option>@foreach($statuses as $item)<option value="{{ $item->value }}">{{ $item->label() }}</option>@endforeach</select></div>
        <div class="col-6 col-md-3" wire:ignore><label for="payout-date" class="form-label">تاریخ ثبت (شمسی)</label><div class="input-group"><input id="payout-date" class="form-control custom-input" placeholder="1405/01/01" dir="ltr" autocomplete="off"></div></div>
        <div class="col-12 col-md-2 d-flex gap-2"><button class="btn btn-theme-primary flex-grow-1" type="submit"><i class="bi bi-search"></i> فیلتر</button><button class="btn btn-outline-secondary" type="button" wire:click="resetFilters" aria-label="پاک‌کردن فیلترها"><i class="bi bi-arrow-counterclockwise"></i></button></div>
    </div></div></form>

    <div class="panel-table-card" wire:loading.class="opacity-50" wire:target="applyFilters,resetFilters,gotoPage,previousPage,nextPage"><div class="table-responsive">
        <table class="table table-custom align-middle mb-0">
            <thead><tr><th class="text-center">کد پیگیری</th><th class="text-center">مبلغ</th><th class="text-center">وضعیت</th><th class="text-center">بانک</th><th class="text-center">شماره شبا</th><th class="text-center">تاریخ ثبت</th><th class="text-center">تاریخ پرداخت</th></tr></thead>
            <tbody>
            @forelse($payments as $payment)
                <tr>
                    <td class="text-center fw-bold" dir="ltr">{{ $payment->track_number }}</td>
                    <td class="text-center">{{ number_format($payment->amount) }} تومان</td>
                    <td class="text-center"><span class="badge bg-light text-dark border">{{ $payment->status->label() }}</span></td>
                    <td class="text-center">{{ $payment->bank_name }}</td>
                    <td class="text-center" dir="ltr">IR••••{{ substr($payment->iban_number, -4) }}</td>
                    <td class="text-center">{{ \Morilog\Jalali\Jalalian::fromDateTime($payment->created_at)->format('Y/m/d') }}</td>
                    <td class="text-center">{{ $payment->paid_at ? \Morilog\Jalali\Jalalian::fromDateTime($payment->paid_at)->format('Y/m/d') : '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center py-4 text-muted">درخواستی با این مشخصات پیدا نشد.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div><div class="p-3">{{ $payments->links() }}</div></div>
</div>

@push('scripts')
    <script>
        $(function () {
            const dateInput = $('#payout-date');
            if (!dateInput.length) return;

            dateInput.persianDatepicker({
                format: 'YYYY/MM/DD',
                autoClose: true,
                initialValue: false,
                onSelect: function () {
                    @this.set('dateInput', dateInput.val());
                }
            });

            $('#payout-date-icon').on('click', function () {
                dateInput.focus();
            });

            window.addEventListener('wallet-payment-filters-reset', function () {
                dateInput.val('');
            });
        });
    </script>
@endpush
