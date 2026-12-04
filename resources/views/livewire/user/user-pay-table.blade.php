<div class="panel-table-card">
    <div class="card mb-3 border-0 shadow-sm p-3">
        <div class="row g-2 align-items-end">
            <div class="col-12 col-md-4">
                <label class="form-label small text-muted">کد پیگیری</label>
                <input type="text" wire:model.defer="searchInput" wire:keydown.enter="applySearch"
                       class="form-control custom-input" placeholder="کد پیگیری پرداخت">
            </div>
            <div class="col-12 col-md-4">
                <label class="form-label small text-muted">شماره پیگیری بانک</label>
                <input type="text" wire:model.defer="bankRefInput" wire:keydown.enter="applySearch"
                       class="form-control custom-input" placeholder="شماره پیگیری بانک">
            </div>
            <div class="col-12 col-md-2">
                <label class="form-label small text-muted">وضعیت</label>
                <select wire:model.defer="statusInput" class="form-select custom-select">
                    <option value="">همه وضعیت‌ها</option>
                    <option value="paid">پرداخت‌شده</option>
                    <option value="unpaid">در انتظار پرداخت</option>
                </select>
            </div>
            <div class="col-12 col-md-2 d-flex gap-2">
                <button wire:click="applySearch" class="btn btn-theme-primary flex-grow-1" title="اعمال فیلتر">
                    <i class="bi bi-search"></i>
                </button>
                <button wire:click="resetFilters" class="btn btn-outline-secondary" title="پاک‌کردن فیلترها">
                    <i class="bi bi-arrow-counterclockwise"></i>
                </button>
            </div>
        </div>
    </div>
    <div class="table-responsive"><table class="table table-custom align-middle text-center mb-0">
        <thead><tr><th>کد پیگیری</th><th>مبلغ</th><th>وضعیت</th><th>تاریخ پرداخت</th><th></th></tr></thead>
        <tbody>
        @forelse($payments as $payment)
            <tr>
                <td class="font-monospace">{{ $payment->track_number }}</td>
                <td>{{ number_format($payment->amount) }} تومان</td>
                <td><span class="panel-status {{ $payment->is_paid ? 'panel-status--open' : 'panel-status--closed' }}">{{ $payment->is_paid ? 'پرداخت‌شده' : 'در انتظار پرداخت' }}</span></td>
                <td>{{ $payment->paid_at ? jdate($payment->paid_at)->format('Y/m/d H:i') : '---' }}</td>
                <td><a class="btn btn-sm btn-action" href="{{ route('user.pays.show', $payment) }}"><i class="bi bi-eye ms-1"></i>جزئیات</a></td>
            </tr>
        @empty
            <tr><td colspan="5" class="text-center py-4 text-muted">پرداختی برای حساب شما ثبت نشده است.</td></tr>
        @endforelse
        </tbody>
    </table></div>
    <div class="pagination-wrap">{{ $payments->links() }}</div>
</div>
