<?php

namespace App\Livewire\Mama;

use App\Enums\TransactionDirection;
use App\Enums\TransactionType;
use App\Models\Transaction;
use Livewire\Component;
use Livewire\WithPagination;
use Morilog\Jalali\Jalalian;

class WalletTransactionTable extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    public string $searchInput = '';

    public string $typeInput = '';

    public string $directionInput = '';

    public string $dateInput = '';

    public string $search = '';

    public string $type = '';

    public string $direction = '';

    public string $date = '';

    public function mount(): void
    {
        abort_unless(auth()->check() && auth()->user()->hasRole('mama'), 403);
    }

    public function applyFilters(): void
    {
        $this->search = trim($this->searchInput);
        $this->type = in_array((int) $this->typeInput, array_column(TransactionType::cases(), 'value'), true)
            ? $this->typeInput
            : '';
        $this->direction = in_array((int) $this->directionInput, array_column(TransactionDirection::cases(), 'value'), true)
            ? $this->directionInput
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
        $this->reset([
            'searchInput', 'typeInput', 'directionInput', 'dateInput',
            'search', 'type', 'direction', 'date',
        ]);
        $this->resetPage();
        $this->dispatch('wallet-transaction-filters-reset');
    }

    public function render()
    {
        abort_unless(auth()->check() && auth()->user()->hasRole('mama'), 403);

        $transactions = Transaction::query()
            ->whereHas('wallet', fn ($query) => $query->where('user_id', auth()->user()->id))
            ->when($this->search !== '', fn ($query) => $query->where('track_number', 'like', '%'.$this->search.'%'))
            ->when($this->type !== '', fn ($query) => $query->where('type', $this->type))
            ->when($this->direction !== '', fn ($query) => $query->where('direction', $this->direction))
            ->when($this->date !== '', fn ($query) => $query->whereDate('created_at', $this->date))
            ->latest('id')
            ->paginate(10);

        return view('livewire.mama.wallet-transaction-table', [
            'transactions' => $transactions,
            'types' => TransactionType::cases(),
            'directions' => TransactionDirection::cases(),
        ]);
    }
}
