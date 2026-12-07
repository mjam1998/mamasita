<?php

namespace App\Livewire\Mama;

use App\Enums\AdminPayStatus;
use App\Enums\AdminPayType;
use App\Models\AdminPay;
use Livewire\Component;
use Livewire\WithPagination;
use Morilog\Jalali\Jalalian;

class WalletPaymentTable extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    public string $searchInput = '';

    public string $statusInput = '';

    public string $dateInput = '';

    public string $search = '';

    public string $status = '';

    public string $date = '';

    public function mount(): void
    {
        abort_unless(auth()->check() && auth()->user()->hasRole('mama'), 403);
    }

    public function applyFilters(): void
    {
        $this->search = trim($this->searchInput);
        $this->status = $this->statusInput !== ''
            && in_array((int) $this->statusInput, array_column(AdminPayStatus::cases(), 'value'), true)
            ? $this->statusInput
            : '';
        $this->date = '';

        if ($this->dateInput !== '') {
            try {
                $this->date = Jalalian::fromFormat('Y/n/j', $this->dateInput)->toCarbon()->format('Y-m-d');
            } catch (\Throwable) {
                $this->dateInput = '';
            }
        }

        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset(['searchInput', 'statusInput', 'dateInput', 'search', 'status', 'date']);
        $this->resetPage();
        $this->dispatch('wallet-payment-filters-reset');
    }

    public function render()
    {
        abort_unless(auth()->check() && auth()->user()->hasRole('mama'), 403);

        $payments = AdminPay::query()
            ->where('user_id', auth()->user()->id)
            ->where('type', AdminPayType::MamaShare->value)
            ->when($this->search !== '', fn ($query) => $query->where('track_number', 'like', '%'.$this->search.'%'))
            ->when($this->status !== '', fn ($query) => $query->where('status', $this->status))
            ->when($this->date !== '', fn ($query) => $query->whereDate('created_at', $this->date))
            ->latest('id')
            ->paginate(10);

        return view('livewire.mama.wallet-payment-table', [
            'payments' => $payments,
            'statuses' => AdminPayStatus::cases(),
        ]);
    }
}
