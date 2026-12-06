<div class="panel-table-card">
    <div class="card mb-3 border-0 shadow-sm p-3">
        <div class="row g-2 align-items-end">
            <div class="col-12 col-md-5">
                <label class="form-label small text-muted">کد پیگیری یا عنوان تیکت</label>
                <input type="text" wire:model.defer="searchInput" wire:keydown.enter="applySearch"
                       class="form-control custom-input" placeholder="جست‌وجو در تیکت‌ها">
            </div>
            <div class="col-12 col-md-3">
                <label class="form-label small text-muted">وضعیت</label>
                <select wire:model.defer="statusInput" class="form-select custom-select">
                    <option value="">همه وضعیت‌ها</option>
                    <option value="open">باز</option>
                    <option value="closed">بسته</option>
                </select>
            </div>
            <div class="col-12 col-md-4 d-flex gap-2">
                <button wire:click="applySearch" class="btn btn-theme-primary flex-grow-1" title="اعمال فیلتر">
                    <i class="bi bi-search me-1"></i> جست‌وجو
                </button>
                <button wire:click="resetFilters" class="btn btn-outline-secondary" title="پاک‌کردن فیلترها">
                    <i class="bi bi-arrow-counterclockwise"></i>
                </button>
            </div>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table table-custom align-middle text-center mb-0">
            <thead><tr><th>کد پیگیری</th><th>نوع تیکت</th><th>عنوان</th><th>وضعیت</th><th>پیام‌ها</th><th>تاریخ</th><th>عملیات</th></tr></thead>
            <tbody>
            @forelse($tickets as $ticket)
                <tr>
                    <td class="font-monospace">{{ $ticket->track_number }}</td>
                    <td>@if($context === 'mama')<span class="badge {{ $ticket->mama_id ? 'bg-primary-subtle text-primary' : 'bg-warning-subtle text-dark' }}">{{ $ticket->mama_id ? 'اشتراک کاربر' : 'پشتیبانی ماما' }}</span>@else<span class="badge bg-light text-dark">{{ $ticket->mama_id ? 'اشتراک' : 'پشتیبانی' }}</span>@endif</td>
                    <td>{{ $ticket->title }}</td>
                    <td><span class="panel-status {{ $ticket->status === 'open' ? 'panel-status--open' : 'panel-status--closed' }}">{{ $ticket->status === 'open' ? 'باز' : 'بسته' }}</span></td>
                    <td>{{ $ticket->messages_count }}</td>
                    <td>{{ jdate($ticket->created_at)->format('Y/m/d') }}</td>
                    <td><a class="btn btn-sm btn-action" href="{{ route(($context === 'mama' ? 'mama' : 'user').'.tickets.show', $ticket) }}"><i class="bi bi-eye ms-1"></i>مشاهده</a></td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center py-4 text-muted">تیکتی ثبت نشده است.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination-wrap">{{ $tickets->links() }}</div>
</div>
