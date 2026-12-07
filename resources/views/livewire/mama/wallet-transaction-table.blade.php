<div>
    <form wire:submit.prevent="applyFilters" class="panel-card mb-4">
        <div class="panel-card__body"><div class="row g-3 align-items-end">
            <div class="col-12 col-md-3"><label for="wallet-search" class="form-label">کد پیگیری</label><input id="wallet-search" wire:model.defer="searchInput" class="form-control custom-input" placeholder="جست‌وجوی کد تراکنش"></div>
            <div class="col-6 col-md-3"><label for="wallet-type" class="form-label">نوع تراکنش</label><select id="wallet-type" wire:model.defer="typeInput" class="form-select custom-select"><option value="">همه انواع</option>@foreach($types as $item)<option value="{{ $item->value }}">{{ $item->label() }}</option>@endforeach</select></div>
            <div class="col-6 col-md-2"><label for="wallet-direction" class="form-label">جهت</label><select id="wallet-direction" wire:model.defer="directionInput" class="form-select custom-select"><option value="">همه جهت‌ها</option>@foreach($directions as $item)<option value="{{ $item->value }}">{{ $item->label() }}</option>@endforeach</select></div>
            <div class="col-6 col-md-2" wire:ignore><label for="wallet-date" class="form-label">تاریخ شمسی</label><div class="input-group"><input id="wallet-date" class="form-control custom-input" placeholder="1405/01/01" dir="ltr" autocomplete="off"></div></div>
            <div class="col-6 col-md-2 d-flex gap-2"><button class="btn btn-theme-primary flex-grow-1" type="submit"><i class="bi bi-search"></i> فیلتر</button><button class="btn btn-outline-secondary" type="button" wire:click="resetFilters" aria-label="پاک‌کردن فیلترها"><i class="bi bi-arrow-counterclockwise"></i></button></div>
        </div></div>
    </form>

    <div class="panel-table-card" wire:loading.class="opacity-50" wire:target="applyFilters,resetFilters,gotoPage,previousPage,nextPage">
        <div class="table-responsive"><table class="table table-custom align-middle mb-0">
            <thead><tr><th class="text-center">کد پیگیری</th><th class="text-center">مبلغ</th><th class="text-center">جهت</th><th class="text-center">نوع</th><th class="text-center">موجودی آزاد پس از تراکنش</th><th class="text-center">تاریخ</th><th>توضیحات</th></tr></thead>
            <tbody>
            @forelse($transactions as $transaction)
                <tr>
                    <td class="text-center" dir="ltr">{{ $transaction->track_number }}</td>
                    <td class="text-center fw-bold {{ $transaction->direction === \App\Enums\TransactionDirection::Credit ? 'text-success' : ($transaction->direction === \App\Enums\TransactionDirection::Debit ? 'text-danger' : 'text-primary') }}">{{ $transaction->direction === \App\Enums\TransactionDirection::Credit ? '+' : ($transaction->direction === \App\Enums\TransactionDirection::Debit ? '−' : '') }}{{ number_format($transaction->amount) }} تومان</td>
                    <td class="text-center">{{ $transaction->direction?->label() ?? '—' }}</td>
                    <td class="text-center">{{ $transaction->type?->label() ?? '—' }}</td>
                    <td class="text-center">{{ number_format($transaction->available_balance_after) }} تومان</td>
                    <td class="text-center">{{ \Morilog\Jalali\Jalalian::fromDateTime($transaction->created_at)->format('Y/m/d H:i') }}</td>
                    <td class="text-center fw-medium" title="{{ $transaction->description }}">
                        {{ \Illuminate\Support\Str::limit($transaction->description, 25) }}
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center py-4 text-muted">تراکنشی با این مشخصات پیدا نشد.</td></tr>
            @endforelse
            </tbody>
        </table></div>
        <div class="p-3">{{ $transactions->links() }}</div>
    </div>
</div>

@push('scripts')
    <script>
        $(function () {
            const dateInput = $('#wallet-date');
            if (!dateInput.length) return;

            dateInput.persianDatepicker({
                format: 'YYYY/MM/DD',
                autoClose: true,
                initialValue: false,
                onSelect: function () {
                    @this.set('dateInput', dateInput.val());
                }
            });

            $('#wallet-date-icon').on('click', function () {
                dateInput.focus();
            });

            window.addEventListener('wallet-transaction-filters-reset', function () {
                dateInput.val('');
            });
        });
    </script>
@endpush
